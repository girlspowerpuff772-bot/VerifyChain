<?php
/**
 * Complete Configuration Setup
 * Centralized configuration for all APIs and endpoints
 */

// Include all configuration files
require_once __DIR__ . '/api-keys.php';
require_once __DIR__ . '/blockchain.php';
require_once __DIR__ . '/ipfs.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/paths.php';

/**
 * Configuration Status Check
 * Returns the status of all configured services
 */
function getConfigurationStatus() {
    $status = [
        'blockchain' => [
            'name' => 'Blockchain Services',
            'services' => [
                'contract_address' => [
                    'name' => 'Smart Contract',
                    'value' => CONTRACT_ADDRESS,
                    'status' => CONTRACT_ADDRESS !== '0x3956f5A7C2884101813480E275A410B2421Ffd1c' ? 'configured' : 'default'
                ],
                'rpc_url' => [
                    'name' => 'RPC URL',
                    'value' => getRpcUrl(),
                    'status' => strpos(getRpcUrl(), 'YOUR_') === false ? 'configured' : 'needs_setup'
                ],
                'etherscan_api' => [
                    'name' => 'Etherscan API',
                    'value' => ETHERSCAN_API_KEY,
                    'status' => ETHERSCAN_API_KEY !== 'YourApiKeyToken' ? 'configured' : 'default'
                ]
            ]
        ],
        'ipfs' => [
            'name' => 'IPFS Services',
            'services' => [
                'gateway' => [
                    'name' => 'IPFS Gateway',
                    'value' => DEFAULT_IPFS_GATEWAY,
                    'status' => 'working'
                ],
                'infura' => [
                    'name' => 'Infura IPFS',
                    'value' => hasApiKey('infura_ipfs_project_id') ? 'configured' : 'not_configured',
                    'status' => hasApiKey('infura_ipfs_project_id') ? 'configured' : 'optional'
                ],
                'pinata' => [
                    'name' => 'Pinata',
                    'value' => hasApiKey('pinata_api_key') ? 'configured' : 'not_configured',
                    'status' => hasApiKey('pinata_api_key') ? 'configured' : 'optional'
                ]
            ]
        ],
        'email' => [
            'name' => 'Email Services',
            'services' => [
                'gmail' => [
                    'name' => 'Gmail SMTP',
                    'value' => hasApiKey('gmail_user') ? 'configured' : 'not_configured',
                    'status' => hasApiKey('gmail_user') ? 'configured' : 'optional'
                ]
            ]
        ],
        'enhanced' => [
            'name' => 'Enhanced Services',
            'services' => [
                'alchemy' => [
                    'name' => 'Alchemy RPC',
                    'value' => hasApiKey('alchemy_api_key') ? 'configured' : 'not_configured',
                    'status' => hasApiKey('alchemy_api_key') ? 'configured' : 'optional'
                ],
                'moralis' => [
                    'name' => 'Moralis API',
                    'value' => hasApiKey('moralis_api_key') ? 'configured' : 'not_configured',
                    'status' => hasApiKey('moralis_api_key') ? 'configured' : 'optional'
                ]
            ]
        ]
    ];
    
    return $status;
}

/**
 * Get Setup Priority List
 * Returns services in order of setup priority
 */
function getSetupPriority() {
    return [
        'critical' => [
            'name' => 'Critical (Required for Full Functionality)',
            'services' => [
                'sepolia_rpc_url' => 'Sepolia RPC URL for blockchain connection',
                'infura_ipfs_project_id' => 'Infura IPFS Project ID for file uploads',
                'infura_ipfs_project_secret' => 'Infura IPFS Project Secret for authentication'
            ]
        ],
        'recommended' => [
            'name' => 'Recommended (Better Performance)',
            'services' => [
                'etherscan_api_key' => 'Etherscan API Key for transaction verification',
                'pinata_api_key' => 'Pinata API Key for IPFS pinning',
                'alchemy_api_key' => 'Alchemy RPC for faster blockchain access'
            ]
        ],
        'optional' => [
            'name' => 'Optional (Enhanced Features)',
            'services' => [
                'gmail_user' => 'Gmail for email notifications',
                'moralis_api_key' => 'Moralis for advanced blockchain features',
                'quicknode_rpc_url' => 'QuickNode as backup RPC'
            ]
        ]
    ];
}

/**
 * Generate .env file content
 * Creates a ready-to-use .env configuration
 */
function generateEnvFile() {
    $envContent = "# ===========================================\n";
    define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'CICS Document Verification');
    $envContent .= "# CICS Document Verification System\n";
    $envContent .= "# Real API Configuration\n";
    $envContent .= "# ===========================================\n\n";
    
    $envContent .= "# Blockchain Configuration\n";
    $envContent .= "CONTRACT_ADDRESS=" . CONTRACT_ADDRESS . "\n";
    $envContent .= "SEPOLIA_RPC_URL=" . getRpcUrl() . "\n";
    $envContent .= "ETHERSCAN_API_KEY=" . ETHERSCAN_API_KEY . "\n\n";
    
    $envContent .= "# IPFS Configuration\n";
    $envContent .= "INFURA_IPFS_PROJECT_ID=" . getApiKey('infura_ipfs_project_id') . "\n";
    $envContent .= "INFURA_IPFS_PROJECT_SECRET=" . getApiKey('infura_ipfs_project_secret') . "\n";
    $envContent .= "PINATA_API_KEY=" . getApiKey('pinata_api_key') . "\n";
    $envContent .= "PINATA_SECRET_KEY=" . getApiKey('pinata_secret_key') . "\n";
    $envContent .= "PINATA_JWT=" . getApiKey('pinata_jwt') . "\n\n";
    
    $envContent .= "# Enhanced Services\n";
    $envContent .= "ALCHEMY_API_KEY=" . getApiKey('alchemy_api_key') . "\n";
    $envContent .= "MORALIS_API_KEY=" . getApiKey('moralis_api_key') . "\n";
    $envContent .= "QUICKNODE_RPC_URL=" . getApiKey('quicknode_rpc_url') . "\n\n";
    
    $envContent .= "# Email Services\n";
    $envContent .= "GMAIL_USER=" . getApiKey('gmail_user') . "\n";
    $envContent .= "GMAIL_APP_PASSWORD=" . getApiKey('gmail_app_password') . "\n\n";
    
    $envContent .= "# Backend Configuration\n";
    $envContent .= "PRIVATE_KEY=YOUR_DEDICATED_WALLET_PRIVATE_KEY\n";
    $envContent .= "NODE_ENV=development\n";
    $envContent .= "PORT=3000\n";
    
    return $envContent;
}

/**
 * Test All Configurations
 * Tests connectivity to all configured services
 */
function testAllConfigurations() {
    $results = [];
    
    // Test RPC URL
    $rpcUrl = getRpcUrl();
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $rpcUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'jsonrpc' => '2.0',
        'method' => 'eth_blockNumber',
        'params' => [],
        'id' => 1
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $results['rpc'] = [
        'name' => 'RPC Connection',
        'url' => $rpcUrl,
        'status' => $httpCode === 200 ? 'success' : 'failed',
        'response' => $httpCode
    ];
    
    // Test IPFS Gateway
    $ipfsUrl = getApiEndpoint('ipfs_gateway') . 'QmaQywYW8chozTjzH4UTn5pDQYsGeCEYJwGh5gBjZbGJzR';
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $ipfsUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $results['ipfs'] = [
        'name' => 'IPFS Gateway',
        'url' => $ipfsUrl,
        'status' => $httpCode === 200 ? 'success' : 'failed',
        'response' => $httpCode
    ];
    
    // Test Etherscan
    $etherscanUrl = ETHERSCAN_URL . '/api?module=proxy&action=eth_blockNumber&apikey=' . ETHERSCAN_API_KEY;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $etherscanUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $results['etherscan'] = [
        'name' => 'Etherscan API',
        'url' => $etherscanUrl,
        'status' => $httpCode === 200 ? 'success' : 'failed',
        'response' => $httpCode
    ];
    
    return $results;
}
?>
