// ==================== PINATA IPFS SERVICE ====================
const axios = require('axios');
const FormData = require('form-data');
const fs = require('fs');

/**
 * Upload file to Pinata IPFS
 * @param {Buffer} fileBuffer - File buffer
 * @param {string} fileName - File name
 * @param {object} metadata - Optional metadata
 * @returns {Promise<object>} Pinata response with IPFS hash
 */
async function uploadToPinata(fileBuffer, fileName, metadata = {}) {
  try {
    const pinataApiKey = process.env.PINATA_API_KEY;
    const pinataSecretKey = process.env.PINATA_SECRET_KEY;

    if (!pinataApiKey || !pinataSecretKey) {
      throw new Error('Pinata API keys not configured. Please set PINATA_API_KEY and PINATA_SECRET_KEY in .env');
    }

    const formData = new FormData();
    formData.append('file', fileBuffer, {
      filename: fileName,
      contentType: metadata.contentType || 'application/octet-stream'
    });

    // Add metadata if provided
    if (Object.keys(metadata).length > 0) {
      formData.append('pinataMetadata', JSON.stringify({
        name: fileName,
        ...metadata
      }));
    }

    const response = await axios.post(
      'https://api.pinata.cloud/pinning/pinFileToIPFS',
      formData,
      {
        maxBodyLength: Infinity,
        headers: {
          'pinata_api_key': pinataApiKey,
          'pinata_secret_api_key': pinataSecretKey,
          ...formData.getHeaders()
        }
      }
    );

    if (response.data && response.data.IpfsHash) {
      return {
        success: true,
        ipfsHash: response.data.IpfsHash,
        pinSize: response.data.PinSize,
        timestamp: response.data.Timestamp,
        ipfsUrl: `https://w5whu9pEsNC6UnUnezxDND2K6dNw_Z6EA3a4bq69_dv3UuHJapIp5M9aocLxjrOj.mypinata.cloud/ipfs/${response.data.IpfsHash}`,
        publicIpfsUrl: `https://ipfs.io/ipfs/${response.data.IpfsHash}`
      };
    }

    throw new Error('Invalid response from Pinata');
  } catch (error) {
    console.error('Pinata upload error:', error.response?.data || error.message);
    throw error;
  }
}

/**
 * Upload JSON to Pinata IPFS
 * @param {object} jsonData - JSON data to upload
 * @param {string} fileName - File name
 * @returns {Promise<object>} Pinata response with IPFS hash
 */
async function uploadJSONToPinata(jsonData, fileName = 'data.json') {
  try {
    const pinataApiKey = process.env.PINATA_API_KEY;
    const pinataSecretKey = process.env.PINATA_SECRET_KEY;

    if (!pinataApiKey || !pinataSecretKey) {
      throw new Error('Pinata API keys not configured');
    }

    const data = JSON.stringify({
      pinataContent: jsonData,
      pinataMetadata: {
        name: fileName
      }
    });

    const response = await axios.post(
      'https://api.pinata.cloud/pinning/pinJSONToIPFS',
      data,
      {
        headers: {
          'Content-Type': 'application/json',
          'pinata_api_key': pinataApiKey,
          'pinata_secret_api_key': pinataSecretKey
        }
      }
    );

    if (response.data && response.data.IpfsHash) {
      return {
        success: true,
        ipfsHash: response.data.IpfsHash,
        ipfsUrl: `https://w5whu9pEsNC6UnUnezxDND2K6dNw_Z6EA3a4bq69_dv3UuHJapIp5M9aocLxjrOj.mypinata.cloud/ipfs/${response.data.IpfsHash}`
      };
    }

    throw new Error('Invalid response from Pinata');
  } catch (error) {
    console.error('Pinata JSON upload error:', error.response?.data || error.message);
    throw error;
  }
}

/**
 * Unpin file from Pinata
 * @param {string} ipfsHash - IPFS hash to unpin
 * @returns {Promise<boolean>} Success status
 */
async function unpinFromPinata(ipfsHash) {
  try {
    const pinataApiKey = process.env.PINATA_API_KEY;
    const pinataSecretKey = process.env.PINATA_SECRET_KEY;

    if (!pinataApiKey || !pinataSecretKey) {
      throw new Error('Pinata API keys not configured');
    }

    const response = await axios.delete(
      `https://api.pinata.cloud/pinning/unpin/${ipfsHash}`,
      {
        headers: {
          'pinata_api_key': pinataApiKey,
          'pinata_secret_api_key': pinataSecretKey
        }
      }
    );

    return response.status === 200;
  } catch (error) {
    console.error('Pinata unpin error:', error.response?.data || error.message);
    throw error;
  }
}

module.exports = {
  uploadToPinata,
  uploadJSONToPinata,
  unpinFromPinata
};

