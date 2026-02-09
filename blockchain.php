<?php
/**
 * Blockchain Configuration
 * Sepolia Testnet Configuration
 */

// Sepolia Testnet RPC URL (Infura)
define('SEPOLIA_RPC_URL', getenv('SEPOLIA_RPC_URL') ?: 'https://sepolia.infura.io/v3/e0be21c88f00489386f613553d3833a0');

// Contract Address (update after deployment)
define('CONTRACT_ADDRESS', getenv('CONTRACT_ADDRESS') ?: '0x1776BF858f527e9275e1ce5405a61C55D96e9aB8');

// Private Key (for backend Node.js service, not stored in PHP)
// This is handled by the Node.js backend service

// Etherscan API (Free tier - works without API key for basic requests)
define('ETHERSCAN_API_KEY', getenv('ETHERSCAN_API_KEY') ?: 'HWVM34VEV21BNYUPW8Y3Q7AXY9ZSWYJNVZ');
define('ETHERSCAN_URL', 'https://sepolia.etherscan.io');

/**
 * Get Etherscan Transaction URL
 * @param string $txHash Transaction hash
 * @return string Etherscan URL
 */
function getEtherscanTxUrl($txHash) {
    return ETHERSCAN_URL . '/tx/' . $txHash;
}

/**
 * Get Etherscan Address URL
 * @param string $address Contract or wallet address
 * @return string Etherscan URL
 */
function getEtherscanAddressUrl($address) {
    return ETHERSCAN_URL . '/address/' . $address;
}

/**
 * Contract ABI (Application Binary Interface)
 * This will be loaded from the compiled contract JSON
 */
function getContractABI() {
    // Path to compiled contract ABI
    $abiPath = __DIR__ . '/../blockchain/artifacts/contracts/DocumentManagement.sol/DocumentManagement.json';
    
    if (file_exists($abiPath)) {
        $contractData = json_decode(file_get_contents($abiPath), true);
        return $contractData['abi'] ?? [];
    }
    
    // Fallback: Return minimal ABI if file doesn't exist
    return [
        [
            "type" => "function",
            "name" => "uploadDocument",
            "inputs" => [
                ["name" => "documentId", "type" => "bytes32"],
                ["name" => "ipfsHash", "type" => "string"],
                ["name" => "sha256Hash", "type" => "string"]
            ],
            "outputs" => [],
            "stateMutability" => "nonpayable"
        ],
        [
            "type" => "function",
            "name" => "verifyDocument",
            "inputs" => [
                ["name" => "documentId", "type" => "bytes32"],
                ["name" => "verified", "type" => "bool"]
            ],
            "outputs" => [],
            "stateMutability" => "nonpayable"
        ],
        [
            "type" => "function",
            "name" => "getDocument",
            "inputs" => [
                ["name" => "documentId", "type" => "bytes32"]
            ],
            "outputs" => [
                ["name" => "ipfsHash", "type" => "string"],
                ["name" => "sha256Hash", "type" => "string"],
                ["name" => "uploader", "type" => "address"],
                ["name" => "timestamp", "type" => "uint256"],
                ["name" => "verified", "type" => "bool"]
            ],
            "stateMutability" => "view"
        ],
        [
            "type" => "function",
            "name" => "getDocumentHash",
            "inputs" => [
                ["name" => "documentId", "type" => "bytes32"]
            ],
            "outputs" => [
                ["name" => "sha256Hash", "type" => "string"]
            ],
            "stateMutability" => "view"
        ]
    ];
}

