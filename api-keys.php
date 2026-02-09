<?php
/**
 * API Keys Configuration
 * Store sensitive API keys here (or use environment variables)
 * 
 * IMPORTANT: Add this file to .gitignore to prevent committing secrets
 */

// Load from environment variables if available
$apiKeys = [
    // IPFS Services
    'pinata_api_key' => getenv('PINATA_API_KEY') ?: '7ea0adcd637093be132f',
    'pinata_secret_key' => getenv('PINATA_SECRET_KEY') ?: '171d97ca8efb221ca7c4ffa7b9a206ccca201038021038cb9b024c16968beaed',
    'pinata_jwt' => getenv('PINATA_JWT') ?: 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJ1c2VySW5mb3JtYXRpb24iOnsiaWQiOiIwZTA1OTQ1OS0wNGQ0LTQxZDYtYjg0YS1iNjk5NjRhYTdjY2EiLCJlbWFpbCI6InZhbGVuY2lham9obmFhcmswMEBnbWFpbC5jb20iLCJlbWFpbF92ZXJpZmllZCI6dHJ1ZSwicGluX3BvbGljeSI6eyJyZWdpb25zIjpbeyJkZXNpcmVkUmVwbGljYXRpb25Db3VudCI6MSwiaWQiOiJGUkExIn0seyJkZXNpcmVkUmVwbGljYXRpb25Db3VudCI6MSwiaWQiOiJOWUMxIn1dLCJ2ZXJzaW9uIjoxfSwibWZhX2VuYWJsZWQiOmZhbHNlLCJzdGF0dXMiOiJBQ1RJVkUifSwiYXV0aGVudGljYXRpb25UeXBlIjoic2NvcGVkS2V5Iiwic2NvcGVkS2V5S2V5IjoiN2VhMGFkY2Q2MzcwOTNiZTEzMmYiLCJzY29wZWRLZXlTZWNyZXQiOiIxNzFkOTdjYThlZmIyMjFjYTdjNGZmYTdiOWEyMDZjY2NhMjAxMDM4MDIxMDM4Y2I5YjAyNGMxNjk2OGJlYWVkIiwiZXhwIjoxODAwNTU2NDE1fQ.oqJd5Ur3jkcObkBD6SIgu-xDoT3H7MS_kw-jIDcXU1A',
    'infura_ipfs_project_id' => getenv('INFURA_IPFS_PROJECT_ID') ?: 'e0be21c88f00489386f613553d3833a0',
    'infura_ipfs_project_secret' => getenv('INFURA_IPFS_PROJECT_SECRET') ?: '9VEs4R7SaLDgqJkNHE3PJyuz1w6r6SIeNieyHlld9fnLYIHvBxNTcw',
    
    // Blockchain Services
    'infura_project_id' => getenv('INFURA_PROJECT_ID') ?: 'e0be21c88f00489386f613553d3833a0',
    'infura_project_secret' => getenv('INFURA_PROJECT_SECRET') ?: '9VEs4R7SaLDgqJkNHE3PJyuz1w6r6SIeNieyHlld9fnLYIHvBxNTcw',
    'sepolia_rpc_url' => getenv('SEPOLIA_RPC_URL') ?: 'https://sepolia.infura.io/v3/e0be21c88f00489386f613553d3833a0',
    'etherscan_api_key' => getenv('ETHERSCAN_API_KEY') ?: 'HWVM34VEV21BNYUPW8Y3Q7AXY9ZSWYJNVZ',
    'contract_address' => getenv('CONTRACT_ADDRESS') ?: '0x1776BF858f527e9275e1ce5405a61C55D96e9aB8',
    
    // Email Services
    'gmail_user' => getenv('GMAIL_USER') ?: '',
    'gmail_app_password' => getenv('GMAIL_APP_PASSWORD') ?: '',
    
    // Optional: Enhanced Services
    'alchemy_api_key' => getenv('ALCHEMY_API_KEY') ?: '',
    'moralis_api_key' => getenv('MORALIS_API_KEY') ?: '',
    'quicknode_rpc_url' => getenv('QUICKNODE_RPC_URL') ?: '',
];

// API Endpoints (public URLs that don't require API keys)
$apiEndpoints = [
    'ipfs_gateway' => 'https://ipfs.io/ipfs/',
    'cloudflare_ipfs' => 'https://cloudflare-ipfs.com/ipfs/',
    'ipfs_http_api' => 'https://ipfs.io/api/v0/',
    'etherscan_url' => 'https://sepolia.etherscan.io',
    'sepolia_faucet' => 'https://sepoliafaucet.com/',
];

/**
 * Get API Key
 * @param string $key Key name
 * @return string API key value
 */
function getApiKey($key) {
    global $apiKeys;
    return $apiKeys[$key] ?? '';
}

/**
 * Get API Endpoint
 * @param string $endpoint Endpoint name
 * @return string Endpoint URL
 */
function getApiEndpoint($endpoint) {
    global $apiEndpoints;
    return $apiEndpoints[$endpoint] ?? '';
}

/**
 * Check if API key is configured
 * @param string $key Key name
 * @return bool True if key exists and is not empty
 */
function hasApiKey($key) {
    return !empty(getApiKey($key));
}

/**
 * Get RPC URL (tries multiple providers)
 * @return string Best available RPC URL
 */
function getRpcUrl() {
    // Try private endpoints first
    $privateRpc = getApiKey('sepolia_rpc_url');
    if ($privateRpc && $privateRpc !== 'https://sepolia.blockpi.network/v1/rpc/public') {
        return $privateRpc;
    }
    
    // Try Alchemy
    $alchemyKey = getApiKey('alchemy_api_key');
    if ($alchemyKey) {
        return "https://eth-sepolia.g.alchemy.com/v2/$alchemyKey";
    }
    
    // Try QuickNode
    $quicknodeUrl = getApiKey('quicknode_rpc_url');
    if ($quicknodeUrl) {
        return $quicknodeUrl;
    }
    
    // Fallback to public endpoint
    return getApiKey('sepolia_rpc_url');
}


