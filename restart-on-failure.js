#!/usr/bin/env node

/**
 * Auto-Restart Script for Backend Service
 * Monitors the backend service and restarts it if it crashes or becomes unresponsive
 * Designed to be run as a separate process from the main service
 */

const { exec, spawn } = require('child_process');
const fs = require('fs');
const path = require('path');

// Configuration
const SERVICE_NAME = 'cics-backend';
const LOG_FILE = path.join(__dirname, 'logs', 'auto-restart.log');
const HEALTH_CHECK_URL = process.env.HEALTH_CHECK_URL || 'http://localhost:3001/api/health';
const CHECK_INTERVAL = parseInt(process.env.CHECK_INTERVAL) || 60000; // 1 minute
const MAX_RESTART_ATTEMPTS = parseInt(process.env.MAX_RESTART_ATTEMPTS) || 5;
const RESTART_DELAY = parseInt(process.env.RESTART_DELAY) || 5000; // 5 seconds

// Ensure logs directory exists
const logsDir = path.dirname(LOG_FILE);
if (!fs.existsSync(logsDir)) {
    fs.mkdirSync(logsDir, { recursive: true });
}

let restartAttempts = 0;

/**
 * Log message with timestamp
 */
function log(message, level = 'INFO') {
    const timestamp = new Date().toISOString();
    const logMessage = `[${timestamp}] [${level}] ${message}\n`;
    
    console.log(logMessage.trim());
    fs.appendFileSync(LOG_FILE, logMessage);
}

/**
 * Check if PM2 is installed
 */
function checkPM2() {
    return new Promise((resolve) => {
        exec('pm2 --version', (error) => {
            resolve(!error);
        });
    });
}

/**
 * Check if service is running in PM2
 */
function isServiceRunning() {
    return new Promise((resolve) => {
        exec(`pm2 jlist | grep -o '"name":"${SERVICE_NAME}"'`, (error, stdout) => {
            resolve(!error && stdout.includes(SERVICE_NAME));
        });
    });
}

/**
 * Get service status from PM2
 */
function getServiceStatus() {
    return new Promise((resolve) => {
        exec(`pm2 show ${SERVICE_NAME}`, (error, stdout, stderr) => {
            if (error) {
                resolve({ running: false, error: error.message });
                return;
            }
            
            const status = stdout.includes('online') ? 'online' : 
                         stdout.includes('stopped') ? 'stopped' : 
                         stdout.includes('errored') ? 'errored' : 'unknown';
            
            resolve({ 
                running: status === 'online', 
                status,
                output: stdout 
            });
        });
    });
}

/**
 * Perform health check on the service
 */
async function healthCheck() {
    return new Promise((resolve) => {
        const http = require('http');
        
        const req = http.get(HEALTH_CHECK_URL, (res) => {
            let data = '';
            
            res.on('data', (chunk) => {
                data += chunk;
            });
            
            res.on('end', () => {
                try {
                    const healthData = JSON.parse(data);
                    resolve({
                        success: res.statusCode === 200 && healthData.status === 'healthy',
                        statusCode: res.statusCode,
                        data: healthData
                    });
                } catch (parseError) {
                    resolve({
                        success: false,
                        error: `Parse error: ${parseError.message}`
                    });
                }
            });
        });
        
        req.on('error', (error) => {
            resolve({
                success: false,
                error: error.message
            });
        });
        
        req.setTimeout(10000, () => {
            req.destroy();
            resolve({
                success: false,
                error: 'Timeout'
            });
        });
    });
}

/**
 * Restart the service using PM2
 */
function restartService() {
    return new Promise((resolve) => {
        log(`Restarting service ${SERVICE_NAME}...`, 'WARN');
        
        exec(`pm2 restart ${SERVICE_NAME}`, (error, stdout, stderr) => {
            if (error) {
                log(`PM2 restart failed: ${error.message}`, 'ERROR');
                resolve(false);
            } else {
                log(`Service restart initiated. Output: ${stdout.trim()}`, 'INFO');
                if (stderr) {
                    log(`PM2 stderr: ${stderr.trim()}`, 'WARN');
                }
                resolve(true);
            }
        });
    });
}

/**
 * Start the service if not running
 */
function startService() {
    return new Promise((resolve) => {
        log(`Starting service ${SERVICE_NAME}...`, 'INFO');
        
        exec(`pm2 start ecosystem.config.js`, (error, stdout, stderr) => {
            if (error) {
                log(`PM2 start failed: ${error.message}`, 'ERROR');
                resolve(false);
            } else {
                log(`Service started. Output: ${stdout.trim()}`, 'INFO');
                if (stderr) {
                    log(`PM2 stderr: ${stderr.trim()}`, 'WARN');
                }
                resolve(true);
            }
        });
    });
}

/**
 * Main monitoring loop
 */
async function monitor() {
    log('Starting auto-restart monitor');
    log(`Health check URL: ${HEALTH_CHECK_URL}`);
    log(`Check interval: ${CHECK_INTERVAL/1000}s`);
    log(`Max restart attempts: ${MAX_RESTART_ATTEMPTS}`);
    
    // Check if PM2 is available
    const pm2Available = await checkPM2();
    if (!pm2Available) {
        log('PM2 is not available. Please install PM2: npm install -g pm2', 'ERROR');
        process.exit(1);
    }
    
    while (true) {
        try {
            // Check PM2 service status
            const serviceStatus = await getServiceStatus();
            
            if (!serviceStatus.running) {
                log(`Service ${SERVICE_NAME} is not running (status: ${serviceStatus.status})`, 'ERROR');
                
                if (restartAttempts >= MAX_RESTART_ATTEMPTS) {
                    log(`Maximum restart attempts (${MAX_RESTART_ATTEMPTS}) reached. Giving up.`, 'ERROR');
                    process.exit(1);
                }
                
                restartAttempts++;
                log(`Restart attempt ${restartAttempts}/${MAX_RESTART_ATTEMPTS}`, 'WARN');
                
                // Try to start/restart the service
                const restartSuccess = await restartService();
                
                if (!restartSuccess) {
                    // If restart failed, try to start from ecosystem config
                    log('Restart failed, attempting to start from ecosystem config...', 'WARN');
                    await startService();
                }
                
                // Wait after restart attempt
                log(`Waiting ${RESTART_DELAY/1000}s after restart attempt...`, 'INFO');
                await new Promise(resolve => setTimeout(resolve, RESTART_DELAY));
                
                continue;
            }
            
            // Service is running, perform health check
            const healthResult = await healthCheck();
            
            if (!healthResult.success) {
                log(`Health check failed: ${healthResult.error || 'Unknown error'}`, 'ERROR');
                
                if (restartAttempts >= MAX_RESTART_ATTEMPTS) {
                    log(`Maximum restart attempts (${MAX_RESTART_ATTEMPTS}) reached. Giving up.`, 'ERROR');
                    process.exit(1);
                }
                
                restartAttempts++;
                log(`Restart attempt ${restartAttempts}/${MAX_RESTART_ATTEMPTS} due to health check failure`, 'WARN');
                
                const restartSuccess = await restartService();
                
                if (restartSuccess) {
                    // Wait for service to stabilize after restart
                    log('Waiting 30 seconds for service to stabilize...', 'INFO');
                    await new Promise(resolve => setTimeout(resolve, 30000));
                }
                
                continue;
            }
            
            // Service is healthy
            if (restartAttempts > 0) {
                log(`Service recovered after ${restartAttempts} restart attempts`, 'INFO');
                restartAttempts = 0;
            }
            
            log('Service is healthy and running', 'INFO');
            
        } catch (error) {
            log(`Monitor error: ${error.message}`, 'ERROR');
        }
        
        // Wait for next check
        await new Promise(resolve => setTimeout(resolve, CHECK_INTERVAL));
    }
}

/**
 * Graceful shutdown
 */
process.on('SIGINT', () => {
    log('Received SIGINT. Shutting down gracefully...', 'INFO');
    process.exit(0);
});

process.on('SIGTERM', () => {
    log('Received SIGTERM. Shutting down gracefully...', 'INFO');
    process.exit(0);
});

// Handle uncaught exceptions
process.on('uncaughtException', (error) => {
    log(`Uncaught exception: ${error.message}`, 'ERROR');
    log(error.stack, 'ERROR');
    process.exit(1);
});

// Start monitoring
if (require.main === module) {
    monitor().catch((error) => {
        log(`Fatal monitor error: ${error.message}`, 'ERROR');
        process.exit(1);
    });
}

module.exports = { restartService, startService, getServiceStatus };
