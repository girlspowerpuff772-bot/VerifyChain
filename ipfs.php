<?php
/**
 * IPFS Configuration
 * Public IPFS endpoints (no API key required for basic operations)
 */

// Public IPFS Gateway URLs (no API key needed)
define('IPFS_IO_GATEWAY', 'https://ipfs.io/ipfs/');
define('IPFS_HTTP_IO_GATEWAY', 'https://ipfs.io/api/v0/');
define('CLOUDFLARE_IPFS_GATEWAY', 'https://cloudflare-ipfs.com/ipfs/');

// Default gateway to use (IPFS.io is working perfectly)
define('DEFAULT_IPFS_GATEWAY', IPFS_IO_GATEWAY);

// Infura IPFS (optional - requires API keys for write operations)
define('INFURA_IPFS_PROJECT_ID', getenv('INFURA_IPFS_PROJECT_ID') ?: 'e0be21c88f00489386f613553d3833a0');
define('INFURA_IPFS_PROJECT_SECRET', getenv('INFURA_IPFS_PROJECT_SECRET') ?: '9VEs4R7SaLDgqJkNHE3PJyuz1w6r6SIeNieyHlld9fnLYIHvBxNTcw');
define('INFURA_IPFS_GATEWAY', 'https://ipfs.infura.io:5001');

// Pinata IPFS (optional - requires API keys for pinning)
define('PINATA_API_KEY', getenv('PINATA_API_KEY') ?: '7ea0adcd637093be132f');
define('PINATA_SECRET_KEY', getenv('PINATA_SECRET_KEY') ?: '171d97ca8efb221ca7c4ffa7b9a206ccca201038021038cb9b024c16968beaed');
define('PINATA_JWT', getenv('PINATA_JWT') ?: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJ1c2VySW5mb3JtYXRpb24iOnsiaWQiOiIwZTA1OTQ1OS0wNGQ0LTQxZDYtYjg0YS1iNjk5NjRhYTdjY2EiLCJlbWFpbCI6InZhbGVuY2lham9obmFhcmswMEBnbWFpbC5jb20iLCJlbWFpbF92ZXJpZmllZCI6dHJ1ZSwicGluX3BvbGljeSI6eyJyZWdpb25zIjpbeyJkZXNpcmVkUmVwbGljYXRpb25Db3VudCI6MSwiaWQiOiJGUkExIn0seyJkZXNpcmVkUmVwbGljYXRpb25Db3VudCI6MSwiaWQiOiJOWUMxIn1dLCJ2ZXJzaW9uIjoxfSwibWZhX2VuYWJsZWQiOmZhbHNlLCJzdGF0dXMiOiJBQ1RJVkUifSwiYXV0aGVudGljYXRpb25UeXBlIjoic2NvcGVkS2V5Iiwic2NvcGVkS2V5S2V5IjoiN2VhMGFkY2Q2MzcwOTNiZTEzMmYiLCJzY29wZWRLZXlTZWNyZXQiOiIxNzFkOTdjYThlZmIyMjFjYTdjNGZmYTdiOWEyMDZjY2NhMjAxMDM4MDIxMDM4Y2I5YjAyNGMxNjk2OGJlYWVkIiwiZXhwIjoxODAwNTU2NDE1fQ.oqJd5Ur3jkcObkBD6SIgu-xDoT3H7MS_kw-jIDcXU1A');
define('PINATA_GATEWAY', 'https://gateway.pinata.cloud/ipfs/');

/**
 * Get IPFS URL
 * @param string $ipfsHash IPFS hash
 * @param string $gateway Gateway to use (optional)
 * @return string Full IPFS URL
 */
function getIpfsUrl($ipfsHash, $gateway = null) {
    $gateway = $gateway ?: DEFAULT_IPFS_GATEWAY;
    return $gateway . $ipfsHash;
}

/**
 * Get the best available IPFS gateway for uploads
 * @return string Gateway URL
 */
function getIpfsUploadGateway() {
    // Try Infura first if credentials are available
    if (INFURA_IPFS_PROJECT_ID && INFURA_IPFS_PROJECT_SECRET) {
        return INFURA_IPFS_GATEWAY;
    }
    
    // Fallback to public gateway (read-only)
    return IPFS_HTTP_IO_GATEWAY;
}

/**
 * Pinata API Endpoints (if API keys are configured)
 */
define('PINATA_PIN_FILE_URL', 'https://api.pinata.cloud/pinning/pinFileToIPFS');
define('PINATA_PIN_JSON_URL', 'https://api.pinata.cloud/pinning/pinJSONToIPFS');
define('PINATA_UNPIN_URL', 'https://api.pinata.cloud/pinning/unpin/');

/**
 * IPFS Fast Mode Configuration
 * 
 * Fast mode skips thorough IPFS verification for better performance.
 * When enabled, only basic availability checks are performed.
 * When disabled (default), full file integrity verification is performed.
 * 
 * Recommended: Keep disabled for public verification to ensure document integrity.
 * Enable only for internal/admin operations where performance is critical.
 */
define('IPFS_FAST_MODE', false); // Set to true for fast verification, false for full verification

/**
 * Get IPFS fast mode setting
 * @return bool True if fast mode is enabled
 */
function getIpfsFastMode() {
    return IPFS_FAST_MODE;
}

/**
 * IPFS Verification timeout in seconds
 * Adjust based on network conditions and performance requirements
 */
define('IPFS_VERIFICATION_TIMEOUT', getenv('IPFS_VERIFICATION_TIMEOUT') ?: 30);

/**
 * Number of IPFS gateways to try before giving up
 */
define('IPFS_GATEWAY_RETRIES', getenv('IPFS_GATEWAY_RETRIES') ?: 3);
