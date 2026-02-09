/**
 * CICS System Configuration
 * Handles dynamic API URL detection for mobile and desktop access
 */

(function() {
    'use strict';
    
    // Get the current hostname and protocol
    const getBaseURL = function() {
        // Backend API always runs on port 3001
        const API_PORT = '3001';
        
        // If we're accessing via file:// protocol, use localhost
        if (window.location.protocol === 'file:') {
            return 'http://localhost:3001';
        }
        
        // Check if there's a stored API URL preference (manual override)
        const storedAPI = localStorage.getItem('cics_api_url');
        if (storedAPI) {
            return storedAPI;
        }
        
        // Get current hostname (but always use port 3001 for backend)
        const hostname = window.location.hostname;
        
        // If accessing via localhost or 127.0.0.1, use localhost:3001
        if (hostname === 'localhost' || hostname === '127.0.0.1') {
            return `http://localhost:${API_PORT}`;
        }
        
        // For network access (mobile), use the current hostname but backend port 3001
        // This allows mobile devices to connect to the backend on the same network
        return `http://${hostname}:${API_PORT}`;
    };
    
    // API Configuration Object
    const API_CONFIG = {
        // Get the base API URL
        getBaseURL: getBaseURL,
        
        // Get full API URL for endpoints
        getAPIURL: function(endpoint) {
            const base = this.getBaseURL();
            // Remove leading slash from endpoint if present
            const cleanEndpoint = endpoint.startsWith('/') ? endpoint.substring(1) : endpoint;
            return `${base}/${cleanEndpoint}`;
        },
        
        // Set custom API URL (for mobile access configuration)
        setAPIURL: function(url) {
            // Validate URL format
            try {
                new URL(url);
                localStorage.setItem('cics_api_url', url);
                return true;
            } catch (e) {
                console.error('Invalid API URL:', e);
                return false;
            }
        },
        
        // Get stored API URL
        getStoredAPIURL: function() {
            return localStorage.getItem('cics_api_url');
        },
        
        // Reset to default (auto-detect)
        resetAPIURL: function() {
            localStorage.removeItem('cics_api_url');
        },
        
        // Test API connection
        testConnection: async function() {
            try {
                const response = await fetch(this.getAPIURL('api/history'), {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json'
                    }
                });
                return response.ok || response.status === 401 || response.status === 403; // 401/403 means server is reachable
            } catch (error) {
                console.error('API connection test failed:', error);
                return false;
            }
        },
        
        // Get current network IP (for mobile access instructions)
        getNetworkInfo: function() {
            return {
                currentURL: window.location.href,
                hostname: window.location.hostname,
                protocol: window.location.protocol,
                frontendPort: window.location.port || 'N/A',
                backendPort: '3001',
                apiURL: this.getBaseURL()
            };
        }
    };
    
    // Make API_CONFIG globally available
    window.API_CONFIG = API_CONFIG;
    
    // Auto-detect and log current configuration
    console.log('CICS API Configuration:', API_CONFIG.getNetworkInfo());
})();

