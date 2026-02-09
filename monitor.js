#!/usr/bin/env node

/**
 * Backend Service Health Monitor
 * Pings the health endpoint every 30 seconds and c:\xampp\htdocs\app-cics1\backend>npm start

> backend@1.0.0 start
> node server.js

✅ Blockchain connection initialized (Sepolia Testnet)
   Contract Address: 0x1776BF858f527e9275e1ce5405a61C55D96e9aB8
   Wallet Address: 0x9d1917b33B9184D47946B5ab4C9618c0F0c432Ab
🚀 Server running on port 3001
📁 Frontend: http://localhost:3001/home.html
📱 Mobile Access: http://YOUR_IP:3001/home.html (replace YOUR_IP with your computer's IP address)
   Find your IP: Windows (ipconfig) | Mac/Linux (ifconfig or ip addr)
✅ MySQL database connected to FINALS
Terminate batch job (Y/N)? y

c:\xampp\htdocs\app-cics1\backend>node --version
v22.11.0
logs results
 * Can trigger auto-restart if health check fails
 */

const http = require('http');
const fs = require('fs');
const path = require('path');

// Configuration
const HEALTH_CHECK_URL = process.env.HEALTH_CHECK_URL || 'http://localhost:3001/api/health';
const CHECK_INTERVAL = parseInt(process.env.HEALTH_CHECK_INTERVAL) || 30000; // 30 seconds
const LOG_FILE = path.join(__dirname, 'logs', 'health-monitor.log');
const MAX_FAILURES = parseInt(process.env.MAX_FAILURES) || 3;
const AUTO_RESTART = process.env.AUTO_RESTART === 'true';

// Ensure logs directory exists
const logsDir = path.dirname(LOG_FILE);
if (!fs.existsSync(logsDir)) {
    fs.mkdirSync(logsDir, { recursive: true });
}

let consecutiveFailures = 0;
let isHealthy = true;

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
 * Perform health check
 */
async function checkHealth() {
    return new Promise((resolve) => {
        const startTime = Date.now();
        
        const req = http.get(HEALTH_CHECK_URL, (res) => {
            let data = '';
            
            res.on('data', (chunk) => {
                data += chunk;
            });
            
            res.on('end', () => {
                const responseTime = Date.now() - startTime;
                
                try {
                    const healthData = JSON.parse(data);
                    
                    if (res.statusCode === 200 && healthData.status === 'healthy') {
                        resolve({
                            success: true,
                            statusCode: res.statusCode,
                            responseTime,
                            data: healthData
                        });
                    } else {
                        resolve({
                            success: false,
                            statusCode: res.statusCode,
                            responseTime,
                            data: healthData,
                            error: `Status: ${healthData.status || 'unknown'}`
                        });
                    }
                } catch (parseError) {
                    resolve({
                        success: false,
                        statusCode: res.statusCode,
                        responseTime,
                        error: `JSON parse error: ${parseError.message}`
                    });
                }
            });
        });
        
        req.on('error', (error) => {
            resolve({
                success: false,
                responseTime: Date.now() - startTime,
                error: error.message
            });
        });
        
        req.setTimeout(10000, () => {
            req.destroy();
            resolve({
                success: false,
                responseTime: Date.now() - startTime,
                error: 'Request timeout'
            });
        });
    });
}

/**
 * Restart the backend service using PM2
 */
async function restartService() {
    if (!AUTO_RESTART) {
        log('Auto-restart disabled. Manual restart required.', 'WARN');
        return false;
    }
    
    return new Promise((resolve) => {
        log('Attempting to restart backend service...', 'WARN');
        
        const { exec } = require('child_process');
        exec('pm2 restart cics-backend', (error, stdout, stderr) => {
            if (error) {
                log(`PM2 restart failed: ${error.message}`, 'ERROR');
                resolve(false);
            } else {
                log(`Service restarted successfully. PM2 output: ${stdout.trim()}`, 'INFO');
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
    log(`Starting health monitoring for ${HEALTH_CHECK_URL}`);
    log(`Check interval: ${CHECK_INTERVAL/1000}s, Max failures: ${MAX_FAILURES}, Auto-restart: ${AUTO_RESTART}`);
    
    while (true) {
        try {
            const result = await checkHealth();
            
            if (result.success) {
                if (!isHealthy) {
                    log(`Service recovered! Response time: ${result.responseTime}ms`, 'INFO');
                    isHealthy = true;
                } else {
                    log(`Health check passed. Response time: ${result.responseTime}ms, Status: ${result.data.status}`);
                }
                
                consecutiveFailures = 0;
            } else {
                consecutiveFailures++;
                isHealthy = false;
                
                log(`Health check failed (${consecutiveFailures}/${MAX_FAILURES}): ${result.error || 'Unknown error'}`, 'ERROR');
                
                if (result.statusCode) {
                    log(`HTTP Status: ${result.statusCode}, Response time: ${result.responseTime}ms`);
                }
                
                if (result.data) {
                    log(`Service response: ${JSON.stringify(result.data)}`);
                }
                
                // Auto-restart if threshold reached
                if (consecutiveFailures >= MAX_FAILURES) {
                    log(`Maximum failures reached. Triggering auto-restart...`, 'ERROR');
                    
                    const restartSuccess = await restartService();
                    
                    if (restartSuccess) {
                        // Wait a bit after restart before continuing
                        log('Waiting 60 seconds for service to stabilize...', 'INFO');
                        await new Promise(resolve => setTimeout(resolve, 60000));
                        consecutiveFailures = 0; // Reset counter after restart
                    } else {
                        log('Auto-restart failed. Continuing monitoring...', 'ERROR');
                    }
                }
            }
            
        } catch (error) {
            log(`Monitor error: ${error.message}`, 'ERROR');
            consecutiveFailures++;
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

module.exports = { checkHealth, restartService };
