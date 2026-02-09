// SPDX-License-Identifier: MIT
pragma solidity ^0.8.19;

/**
 * @title DocumentManagement
 * @dev Smart contract for managing document integrity on Sepolia Testnet
 * @notice Stores document control IDs and IPFS hashes on blockchain
 */
contract DocumentManagement {
    struct Document {
        bytes32 documentId;
        string ipfsHash;
        string sha256Hash;
        address uploader;
        uint256 timestamp;
        bool verified;
    }

    mapping(bytes32 => Document) public documents;
    bytes32[] public documentIds;

    event DocumentUploaded(
        bytes32 indexed documentId,
        string ipfsHash,
        string sha256Hash,
        address indexed uploader,
        uint256 timestamp
    );

    event DocumentVerified(
        bytes32 indexed documentId,
        bool verified
    );

    /**
     * @dev Upload a document to the blockchain
     * @param documentId The document control ID (bytes32 format)
     * @param ipfsHash The IPFS hash of the document
     * @param sha256Hash The SHA-256 hash of the document
     */
    function uploadDocument(bytes32 documentId, string memory ipfsHash, string memory sha256Hash) public {
        require(documents[documentId].timestamp == 0, "Document already exists");
        require(bytes(sha256Hash).length == 64, "SHA-256 hash must be 64 characters");
        
        // Validate SHA-256 hash format (hexadecimal characters only)
        for (uint i = 0; i < 64; i++) {
            bytes1 char = bytes(sha256Hash)[i];
            require(
                (char >= 0x30 && char <= 0x39) || // 0-9
                (char >= 0x61 && char <= 0x66) || // a-f
                (char >= 0x41 && char <= 0x46),    // A-F
                "SHA-256 hash must contain only hexadecimal characters"
            );
        }
        
        documents[documentId] = Document({
            documentId: documentId,
            ipfsHash: ipfsHash,
            sha256Hash: sha256Hash,
            uploader: msg.sender,
            timestamp: block.timestamp,
            verified: false
        });
        
        documentIds.push(documentId);
        
        emit DocumentUploaded(documentId, ipfsHash, sha256Hash, msg.sender, block.timestamp);
    }

    /**
     * @dev Verify or unverify a document
     * @param documentId The document control ID
     * @param verified True to verify, false to unverify
     */
    function verifyDocument(bytes32 documentId, bool verified) public {
        require(documents[documentId].timestamp != 0, "Document not found");
        
        documents[documentId].verified = verified;
        
        emit DocumentVerified(documentId, verified);
    }

    /**
     * @dev Get document information
     * @param documentId The document control ID
     * @return ipfsHash The IPFS hash
     * @return sha256Hash The SHA-256 hash
     * @return uploader The address that uploaded the document
     * @return timestamp The upload timestamp
     * @return verified Whether the document is verified
     */
    function getDocument(bytes32 documentId) 
        public 
        view 
        returns (
            string memory ipfsHash,
            string memory sha256Hash,
            address uploader,
            uint256 timestamp,
            bool verified
        ) 
    {
        require(documents[documentId].timestamp != 0, "Document not found");
        
        Document memory doc = documents[documentId];
        return (doc.ipfsHash, doc.sha256Hash, doc.uploader, doc.timestamp, doc.verified);
    }

    /**
     * @dev Get total number of documents
     * @return count The total number of uploaded documents
     */
    function getDocumentCount() public view returns (uint256) {
        return documentIds.length;
    }

    /**
     * @dev Check if a document exists
     * @param documentId The document control ID
     * @return exists True if document exists
     */
    function documentExists(bytes32 documentId) public view returns (bool) {
        return documents[documentId].timestamp != 0;
    }

    /**
     * @dev Get only the SHA-256 hash of a document
     * @param documentId The document control ID
     * @return sha256Hash The SHA-256 hash of the document
     */
    function getDocumentHash(bytes32 documentId) public view returns (string memory sha256Hash) {
        require(documents[documentId].timestamp != 0, "Document not found");
        return documents[documentId].sha256Hash;
    }
}

