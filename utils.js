/**
 * Utility Functions for CICS System
 * Centralized helper functions for consistent behavior
 */

// ==================== VERIFICATION STATUS UTILITIES ====================

/**
 * Normalize verification status from database
 * Handles MySQL boolean values (1/0) and null values
 * @param {*} isValid - The isValid value from database
 * @returns {Object} - Normalized status object
 */
function normalizeVerificationStatus(isValid) {
    // MySQL returns BOOLEAN as 1/0, so check for both true and 1
    const isTrue = isValid === true || isValid === 1;
    const isFalse = isValid === false || isValid === 0;
    const isNull = isValid === null || isValid === undefined;
    
    if (isTrue) {
        return {
            isValid: true,
            status: 'valid',
            statusText: 'Valid',
            statusClass: 'status-valid',
            displayText: 'Valid'
        };
    } else if (isFalse) {
        return {
            isValid: false,
            status: 'tampered',
            statusText: 'Tampered',
            statusClass: 'status-tampered',
            displayText: 'Tampered'
        };
    } else {
        // isNull - file was stored in IPFS but not found on blockchain
        return {
            isValid: null,
            status: 'not-uploaded',
            statusText: 'Not Uploaded',
            statusClass: 'status-not-uploaded',
            displayText: 'Not Uploaded'
        };
    }
}

/**
 * Get status badge HTML for verification status
 * @param {*} isValid - The isValid value from database
 * @returns {string} - HTML string for status badge
 */
function getStatusBadge(isValid) {
    const status = normalizeVerificationStatus(isValid);
    return `<span class="status ${status.statusClass}">${status.statusText}</span>`;
}

/**
 * Filter verifications by status
 * @param {Array} verifications - Array of verification objects
 * @param {string} filter - Filter type: 'all', 'valid', 'tampered', 'not-uploaded'
 * @returns {Array} - Filtered array
 */
function filterVerifications(verifications, filter) {
    if (filter === 'all') {
        return verifications;
    }
    
    return verifications.filter(ver => {
        const status = normalizeVerificationStatus(ver.isValid);
        return status.status === filter;
    });
}

// ==================== ERROR HANDLING UTILITIES ====================

/**
 * Get user-friendly error message from error object
 * @param {Error|Object} error - Error object or response
 * @returns {string} - User-friendly error message
 */
function getUserFriendlyError(error) {
    if (!error) {
        return 'An unexpected error occurred. Please try again.';
    }
    
    // If it's a response object
    if (error.status) {
        switch (error.status) {
            case 400:
                return error.error || 'Invalid request. Please check your input.';
            case 401:
                return 'Authentication failed. Please check your credentials.';
            case 403:
                return 'Access denied. You do not have permission to perform this action.';
            case 404:
                return 'Resource not found. Please check the URL.';
            case 409:
                return error.error || 'This resource already exists.';
            case 500:
                return 'Server error. The system encountered an issue. Please try again in a moment or contact support if the problem persists.';
            case 503:
                return 'Service temporarily unavailable. Please check if IPFS or blockchain services are running and try again.';
            default:
                return error.error || `Request failed with status ${error.status}.`;
        }
    }
    
    // If it's an Error object
    if (error.message) {
        // Network errors
        if (error.message.includes('Failed to fetch') || error.message.includes('NetworkError')) {
            return 'Cannot connect to server. Please check your internet connection and ensure the backend server is running.';
        }
        
        // IPFS errors
        if (error.message.includes('IPFS') || error.message.includes('ipfs') || error.message.includes('ECONNREFUSED') || error.message.includes('fetch')) {
            return 'Cannot connect to IPFS service. Please ensure IPFS daemon is running on port 5001.';
        }
        
        // Blockchain errors
        if (error.message.includes('blockchain') || error.message.includes('ethereum') || error.message.includes('contract') || error.message.includes('network') || error.message.includes('RPC')) {
            return 'Cannot connect to blockchain. Please ensure Hardhat node is running on port 8545.';
        }
        
        // Database errors
        if (error.message.includes('database') || error.message.includes('MySQL') || error.message.includes('connection') || error.message.includes('ECONNREFUSED')) {
            return 'Cannot connect to database. Please ensure MySQL/XAMPP is running.';
        }
        
        return error.message;
    }
    
    // Fallback
    return String(error);
}

/**
 * Handle API error response
 * @param {Response} response - Fetch response object
 * @returns {Promise<Object>} - Error object with user-friendly message
 */
async function handleAPIError(response) {
    let errorData = {};
    try {
        errorData = await response.json();
    } catch (e) {
        // Response is not JSON
    }
    
    return {
        status: response.status,
        error: errorData.error || getUserFriendlyError({ status: response.status }),
        data: errorData
    };
}

// ==================== FILE UTILITIES ====================

/**
 * Format file size in human-readable format
 * @param {number} bytes - File size in bytes
 * @returns {string} - Formatted file size
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    if (!bytes || isNaN(bytes)) return 'Unknown';
    
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Validate file before upload
 * @param {File} file - File object
 * @returns {Object} - Validation result {valid: boolean, error: string}
 */
function validateFile(file) {
    if (!file) {
        return { valid: false, error: 'No file selected.' };
    }
    
    // Check if file is too large (optional - system handles large files)
    // We don't enforce limits, but we can warn about very large files
    const maxRecommendedSize = 100 * 1024 * 1024; // 100MB warning threshold
    if (file.size > maxRecommendedSize) {
        // Just a warning, not an error
        console.warn(`Large file detected: ${formatFileSize(file.size)}. Upload may take longer.`);
    }
    
    return { valid: true, error: null };
}

/**
 * Get file type category
 * @param {string} mimeType - MIME type
 * @returns {string} - File category
 */
function getFileCategory(mimeType) {
    if (!mimeType) return 'Unknown';
    
    if (mimeType.startsWith('image/')) return 'Image';
    if (mimeType.startsWith('video/')) return 'Video';
    if (mimeType.startsWith('audio/')) return 'Audio';
    if (mimeType.includes('pdf')) return 'PDF';
    if (mimeType.includes('word') || mimeType.includes('document')) return 'Document';
    if (mimeType.includes('spreadsheet') || mimeType.includes('excel')) return 'Spreadsheet';
    if (mimeType.includes('text')) return 'Text';
    if (mimeType.includes('zip') || mimeType.includes('archive')) return 'Archive';
    
    return 'Other';
}

// ==================== DATE UTILITIES ====================

/**
 * Format timestamp to readable date string
 * @param {number|string|Date} timestamp - Timestamp or date
 * @returns {string} - Formatted date string
 */
function formatDate(timestamp) {
    if (!timestamp) return '-';
    
    try {
        const date = new Date(timestamp);
        if (isNaN(date.getTime())) return '-';
        return date.toLocaleString();
    } catch (e) {
        return '-';
    }
}

// ==================== API UTILITIES ====================

/**
 * Make API request with error handling
 * @param {string} endpoint - API endpoint
 * @param {Object} options - Fetch options
 * @returns {Promise<Object>} - Response data or error
 */
async function apiRequest(endpoint, options = {}) {
    const API_URL = window.API_CONFIG ? window.API_CONFIG.getBaseURL() : 'http://localhost:3001';
    const url = endpoint.startsWith('http') ? endpoint : `${API_URL}/${endpoint}`;
    
    try {
        const response = await fetch(url, {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            }
        });
        
        if (!response.ok) {
            const error = await handleAPIError(response);
            throw error;
        }
        
        // Handle empty responses
        const contentType = response.headers.get('content-type');
        if (contentType && contentType.includes('application/json')) {
            return await response.json();
        }
        
        return { success: true };
    } catch (error) {
        // Re-throw with user-friendly message
        throw {
            ...error,
            message: getUserFriendlyError(error)
        };
    }
}

// ==================== EXPORT ====================

// Make utilities globally available
window.CICSUtils = {
    // Verification
    normalizeVerificationStatus,
    getStatusBadge,
    filterVerifications,
    
    // Error handling
    getUserFriendlyError,
    handleAPIError,
    
    // File utilities
    formatFileSize,
    validateFile,
    getFileCategory,
    
    // Date utilities
    formatDate,
    
    // API utilities
    apiRequest
};

