// ==================== MODULE IMPORTS ====================
const express = require('express');
const multer = require('multer');
const crypto = require('crypto');
const { ethers } = require('ethers');
const mysql = require('mysql2/promise');
const bcrypt = require('bcrypt');
const fs = require('fs');
const dotenv = require('dotenv');
const path = require('path');
const https = require('https');
const { sendVerificationEmail, generateVerificationToken } = require('./emailService');
const { uploadToPinata } = require('./pinataService');

// ==================== CONFIGURATION ====================
dotenv.config();

const app = express();

// Configure multer to store uploaded files in memory
const upload = multer({ storage: multer.memoryStorage() });

// ==================== MYSQL CONNECTION ====================
const dbConfig = {
  host: process.env.DB_HOST || 'localhost',
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASSWORD || '',
  database: process.env.DB_NAME || 'FINALS',
  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0
};

const pool = mysql.createPool(dbConfig);

// Test database connection
pool.getConnection()
  .then(connection => {
    console.log('✅ MySQL database connected to FINALS');
    connection.release();
  })
  .catch(err => {
    console.error('❌ MySQL connection error:', err.message);
    console.error('Please ensure MySQL/XAMPP is running and database "FINALS" exists');
  });

// Debug wrapper: log SQL and params when a query fails to help locate 'users' UPDATEs
(() => {
  const origExecute = pool.execute.bind(pool);
  pool.execute = async (sql, params) => {
    try {
      return await origExecute(sql, params);
    } catch (err) {
      try {
        console.error('\n--- SQL EXECUTE ERROR ---');
        console.error('Query:', sql);
        console.error('Params:', params);
        console.error('Error:', err && err.message ? err.message : err);
        console.error('Full error object:', err);
        console.error('--- END SQL ERROR ---\n');
      } catch (e) {
        console.error('Error while logging SQL error:', e);
      }
      throw err;
    }
  };
})();

// ==================== MIDDLEWARE ====================
// CORS Configuration - Allow specific origins or all (for development)
const allowedOrigins = process.env.ALLOWED_ORIGINS ?
  process.env.ALLOWED_ORIGINS.split(',').map(origin => origin.trim()) :
  ['*']; // Default to all for development

app.use((req, res, next) => {
  const origin = req.headers.origin;

  // Allow all origins if configured, otherwise check specific origins
  if (allowedOrigins.includes('*') || (origin && allowedOrigins.includes(origin))) {
    res.header('Access-Control-Allow-Origin', origin || '*');
  }

  res.header('Access-Control-Allow-Methods', 'GET,POST,OPTIONS');
  res.header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
  res.header('Access-Control-Allow-Credentials', 'true');

  // Security headers
  res.header('X-Content-Type-Options', 'nosniff');
  res.header('X-Frame-Options', 'DENY');
  res.header('X-XSS-Protection', '1; mode=block');

  if (req.method === 'OPTIONS') return res.sendStatus(204);
  next();
});

app.use(express.json());

// Note: Static file middleware is placed AFTER API routes (see end of file)
// This ensures API routes are matched before static file serving

// ==================== ENVIRONMENT VALIDATION ====================
const missingEnvs = [];
if (!process.env.PRIVATE_KEY) missingEnvs.push('PRIVATE_KEY');
if (!process.env.CONTRACT_ADDRESS) missingEnvs.push('CONTRACT_ADDRESS');
if (!process.env.SEPOLIA_RPC_URL) missingEnvs.push('SEPOLIA_RPC_URL');
if (!process.env.PINATA_API_KEY) console.warn('⚠️  PINATA_API_KEY not set - IPFS uploads will fail');
if (!process.env.PINATA_SECRET_KEY) console.warn('⚠️  PINATA_SECRET_KEY not set - IPFS uploads will fail');

if (missingEnvs.length > 0) {
  console.warn('⚠️  Warning: Missing environment variables:', missingEnvs.join(', '));
  console.warn('Some features may not work properly');
}

// ==================== BLOCKCHAIN SETUP (SEPOLIA TESTNET) ====================
let provider, wallet, contract;
try {
  // Use Sepolia RPC URL
  const rpcUrl = process.env.SEPOLIA_RPC_URL || process.env.RPC_URL;
  if (!rpcUrl) {
    throw new Error('SEPOLIA_RPC_URL or RPC_URL not configured');
  }

  provider = new ethers.JsonRpcProvider(rpcUrl);

  if (!process.env.PRIVATE_KEY) {
    throw new Error('PRIVATE_KEY not configured');
  }

  wallet = new ethers.Wallet(process.env.PRIVATE_KEY, provider);
  const contractAddress = process.env.CONTRACT_ADDRESS;

  if (!contractAddress) {
    throw new Error('CONTRACT_ADDRESS not configured');
  }

  // Updated ABI for DocumentManagement contract
  const contractABI = [
    "function uploadDocument(bytes32 documentId, string memory ipfsHash, string memory sha256Hash) public",
    "function verifyDocument(bytes32 documentId, bool verified) public",
    "function getDocument(bytes32 documentId) public view returns (string memory ipfsHash, string memory sha256Hash, address uploader, uint256 timestamp, bool verified)",
    "function getDocumentHash(bytes32 documentId) public view returns (string memory sha256Hash)",
    "function documentExists(bytes32 documentId) public view returns (bool)",
    "event DocumentUploaded(bytes32 indexed documentId, string ipfsHash, string sha256Hash, address indexed uploader, uint256 timestamp)",
    "event DocumentVerified(bytes32 indexed documentId, bool verified)"
  ];

  contract = new ethers.Contract(contractAddress, contractABI, wallet);
  console.log('✅ Blockchain connection initialized (Sepolia Testnet)');
  console.log('   Contract Address:', contractAddress);
  console.log('   Wallet Address:', wallet.address);
} catch (error) {
  console.warn('⚠️  Blockchain connection error:', error.message);
  console.warn('   Blockchain features will be disabled');
}

// ==================== HELPER FUNCTIONS ====================

/**
 * Generate Document Control ID
 * Format: CICS{SEQUENTIAL_NUMBER}
 * Example: CICS1, CICS2, CICS3, etc.
 */
async function generateDocumentControlId() {
  const connection = await pool.getConnection();
  try {
    await connection.beginTransaction();

    // Get and increment counter atomically
    const [rows] = await connection.execute(
      'SELECT counter_value FROM document_control_counter LIMIT 1 FOR UPDATE'
    );
    const currentValue = rows.length > 0 ? parseInt(rows[0].counter_value) : 0;
    const newValue = currentValue + 1;

    await connection.execute(
      'UPDATE document_control_counter SET counter_value = ?',
      [newValue]
    );

    await connection.commit();
    return `CICS${newValue}`;
  } catch (error) {
    await connection.rollback();
    console.error('Error generating document control ID:', error);
    // Fallback: use timestamp-based if counter fails
    return `CICS${Date.now()}`;
  } finally {
    connection.release();
  }
}

/**
 * Convert string to bytes32 (for Solidity)
 * @param {string} str - String to convert
 * @returns {string} bytes32 hex string
 */
function stringToBytes32(str) {
  // Remove 'DOC-' prefix if present for cleaner bytes32
  const cleanStr = str.replace(/^DOC-/, '');
  // Pad or truncate to 32 bytes
  const hex = ethers.toUtf8Bytes(cleanStr);
  if (hex.length > 32) {
    return ethers.hexlify(hex.slice(0, 32));
  }
  return ethers.hexlify(ethers.zeroPadValue(hex, 32));
}

/**
 * Convert document control ID to bytes32 hash (keccak256)
 * This is more reliable than direct conversion
 */
function documentIdToBytes32(documentControlId) {
  return ethers.id(documentControlId);
}

async function logAudit(userId, userType, action, description, ipAddress = null) {
  try {
    await pool.execute(
      'INSERT INTO audit_logs (user_id, user_type, action, description, ip_address) VALUES (?, ?, ?, ?, ?)',
      [userId, userType, action, description, ipAddress]
    );
  } catch (error) {
    console.error('Audit log error:', error);
  }
}

async function createNotification(userId, userType, type, title, message, relatedId = null) {
  try {
    await pool.execute(
      'INSERT INTO notifications (user_id, user_type, type, title, message, related_id) VALUES (?, ?, ?, ?, ?, ?)',
      [userId, userType, type, title, message, relatedId]
    );
  } catch (error) {
    console.error('Notification creation error:', error);
  }
}

function getCidVariations(cidString, cidObject = null) {
  const variations = [cidString];

  if (cidObject && typeof cidObject.toString === 'function') {
    try {
      const originalFormat = cidObject.toString();
      if (originalFormat !== cidString) {
        variations.push(originalFormat);
      }

      if (cidObject.version === 0 && typeof cidObject.toV1 === 'function') {
        try {
          const v1Format = cidObject.toV1().toString();
          if (v1Format !== cidString && v1Format !== originalFormat) {
            variations.push(v1Format);
          }
        } catch (e) { }
      } else if (cidObject.version === 1 && typeof cidObject.toV0 === 'function') {
        try {
          const v0Format = cidObject.toV0().toString();
          if (v0Format !== cidString && v0Format !== originalFormat) {
            variations.push(v0Format);
          }
        } catch (e) { }
      }
    } catch (e) { }
  }

  try {
    const { CID } = require('multiformats/cid');
    const parsedCid = CID.parse(cidString);

    if (parsedCid.version === 1) {
      try {
        const v0Format = parsedCid.toV0().toString();
        if (!variations.includes(v0Format)) {
          variations.push(v0Format);
        }
      } catch (e) { }
    }

    if (parsedCid.version === 0) {
      try {
        const v1Format = parsedCid.toV1().toString();
        if (!variations.includes(v1Format)) {
          variations.push(v1Format);
        }
      } catch (e) { }
    }
  } catch (e) { }

  return [...new Set(variations)];
}

/**
 * Verify file exists on IPFS and matches computed hash
 * @param {string} ipfsHash IPFS CID
 * @param {string} expectedHash Expected SHA-256 hash
 * @returns {Promise<{exists: boolean, matches: boolean, error: string|null}>}
 */
async function verifyIPFSFile(ipfsHash, expectedHash) {
  const gateways = [
    'https://ipfs.io/ipfs/',
    'https://gateway.pinata.cloud/ipfs/',
    'https://cloudflare-ipfs.com/ipfs/'
  ];

  for (const gateway of gateways) {
    try {
      const url = gateway + ipfsHash;
      const fileContent = await new Promise((resolve, reject) => {
        const req = https.get(url, { timeout: 30000 }, (res) => {
          if (res.statusCode !== 200) {
            req.destroy();
            reject(new Error(`HTTP ${res.statusCode}`));
            return;
          }

          const chunks = [];
          res.on('data', (chunk) => chunks.push(chunk));
          res.on('end', () => resolve(Buffer.concat(chunks)));
          res.on('error', (err) => {
            req.destroy();
            reject(err);
          });
        });

        req.on('error', (err) => {
          req.destroy();
          reject(err);
        });

        req.on('timeout', () => {
          req.destroy();
          reject(new Error('Request timeout'));
        });
      });

      // Verify hash matches
      const actualHash = crypto.createHash('sha256').update(fileContent).digest('hex');
      const matches = actualHash.toLowerCase() === expectedHash.toLowerCase();

      return {
        exists: true,
        matches: matches,
        error: matches ? null : 'File hash does not match expected hash'
      };
    } catch (error) {
      // Try next gateway
      continue;
    }
  }

  return {
    exists: false,
    matches: false,
    error: 'File not found on IPFS'
  };
}

/**
 * Verify document exists on blockchain
 * @param {string} documentControlId Document control ID
 * @returns {Promise<{exists: boolean, ipfsHash: string|null, error: string|null}>}
 */
async function verifyBlockchainDocument(documentControlId) {
  if (!contract) {
    return {
      exists: false,
      ipfsHash: null,
      error: 'Blockchain contract not available'
    };
  }

  try {
    const documentIdBytes32 = documentIdToBytes32(documentControlId);
    const [ipfsHash, sha256Hash, uploader, timestamp, verified] = await contract.getDocument(documentIdBytes32);

    if (ipfsHash && ipfsHash.length > 0) {
      return {
        exists: true,
        ipfsHash: ipfsHash,
        sha256Hash: sha256Hash,
        uploader: uploader,
        timestamp: timestamp.toString(),
        verified: verified,
        error: null
      };
    } else {
      return {
        exists: false,
        ipfsHash: null,
        error: 'Document not found on blockchain'
      };
    }
  } catch (error) {
    // Check if error is "Document not found"
    if (error.message && error.message.includes('not found')) {
      return {
        exists: false,
        ipfsHash: null,
        error: 'Document not found on blockchain'
      };
    }

    return {
      exists: false,
      ipfsHash: null,
      error: error.message || 'Blockchain verification failed'
    };
  }
}

/**
 * Verify blockchain transaction exists
 * @param {string} txHash Transaction hash
 * @returns {Promise<{exists: boolean, confirmed: boolean, blockNumber: number|null, error: string|null}>}
 */
async function verifyBlockchainTransaction(txHash) {
  if (!provider) {
    return {
      exists: false,
      confirmed: false,
      blockNumber: null,
      error: 'Blockchain provider not available'
    };
  }

  try {
    const receipt = await provider.getTransactionReceipt(txHash);

    if (receipt) {
      return {
        exists: true,
        confirmed: receipt.status === 1,
        blockNumber: receipt.blockNumber,
        error: null
      };
    } else {
      return {
        exists: false,
        confirmed: false,
        blockNumber: null,
        error: 'Transaction not found'
      };
    }
  } catch (error) {
    return {
      exists: false,
      confirmed: false,
      blockNumber: null,
      error: error.message || 'Transaction verification failed'
    };
  }
}

// ==================== AUTHENTICATION ROUTES ====================

// Signup Route
app.post('/api/auth/signup', async (req, res) => {
  try {
    const { firstname, lastname, age, yearlevel, section, username, password, email } = req.body;

    // Validate input
    if (!firstname || !lastname || !age || !yearlevel || !section || !username || !password || !email) {
      return res.status(400).json({ error: 'All fields are required' });
    }

    // Validate email format
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
      return res.status(400).json({ error: 'Invalid email format' });
    }

    if (password.length < 8) {
      return res.status(400).json({ error: 'Password must be at least 8 characters' });
    }

    // Check if username/email exists across students and admins
    const [existingStudentByUsername] = await pool.execute('SELECT id FROM students WHERE username = ?', [username]);
    const [existingAdminByUsername] = await pool.execute('SELECT id FROM admins WHERE username = ?', [username]);
    if (existingStudentByUsername.length > 0 || existingAdminByUsername.length > 0) {
      return res.status(409).json({ error: 'Username already exists' });
    }

    const [existingStudentByEmail] = await pool.execute('SELECT id FROM students WHERE email = ?', [email]);
    const [existingAdminByEmail] = await pool.execute('SELECT id FROM admins WHERE email = ?', [email]);
    if (existingStudentByEmail.length > 0 || existingAdminByEmail.length > 0) {
      return res.status(409).json({ error: 'Email already registered' });
    }

    // Hash password
    const hashedPassword = await bcrypt.hash(password, 10);

    // Generate verification token
    const verificationToken = generateVerificationToken();
    const tokenExpires = new Date();
    tokenExpires.setHours(tokenExpires.getHours() + 24); // Token expires in 24 hours

    // Insert user with email and verification token
    const [result] = await pool.execute(
      'INSERT INTO students (username, password, email, firstname, lastname, age, yearlevel, section, verification_token, verification_token_expires) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
      [username, hashedPassword, email, firstname, lastname, age, yearlevel, section, verificationToken, tokenExpires]
    );

    const userId = result.insertId;

    // Store email verification record (student_id)
    await pool.execute(
      'INSERT INTO email_verifications (student_id, email, verification_token, token_expires) VALUES (?, ?, ?, ?)',
      [userId, email, verificationToken, tokenExpires]
    );

    // Send verification email
    try {
      const baseUrl = process.env.BASE_URL || `http://${req.get('host')}`;
      await sendVerificationEmail(email, firstname, verificationToken, baseUrl);

      // Log audit
      await logAudit(userId, 'student', 'SIGNUP', `New student registered: ${firstname} ${lastname}. Verification email sent.`, req.ip);

      res.json({
        success: true,
        message: 'Account created successfully. Please check your email to verify your account.',
        userId: userId,
        emailSent: true
      });
    } catch (emailError) {
      console.error('Error sending verification email:', emailError);
      // Still log the signup even if email fails
      await logAudit(userId, 'student', 'SIGNUP', `New student registered: ${firstname} ${lastname}. Email verification failed to send.`, req.ip);

      // Return success but warn about email with helpful error message
      const errorMessage = emailError.message || 'Email service unavailable';
      res.status(201).json({
        success: true,
        message: 'Account created successfully, but verification email could not be sent.',
        userId: userId,
        emailSent: false,
        warning: errorMessage,
        error: errorMessage
      });
    }
  } catch (error) {
    console.error('Signup error:', error);
    res.status(500).json({ error: error.message });
  }
});

// Login Route
app.post('/api/auth/login', async (req, res) => {
  try {
    const { username, password } = req.body;

    if (!username || !password) {
      return res.status(400).json({ error: 'Username and password are required' });
    }

    // Find user
    const [users] = await pool.execute('SELECT * FROM users WHERE username = ?', [username]);

    if (users.length === 0) {
      return res.status(401).json({ error: 'Invalid username or password' });
    }

    const user = users[0];

    // Check password using bcrypt (secure for all users including admin)
    let passwordValid = false;

    // For admin with default password, check if password hash needs to be updated
    if (user.role === 'admin' && user.username === 'admin') {
      // Check if password is the default and needs migration
      if (password === 'admin1') {
        // Check if stored password is the old placeholder hash
        const oldPlaceholderHash = '$2b$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy';
        if (user.password === oldPlaceholderHash) {
          // Migrate to proper hash
          const newHash = await bcrypt.hash('admin1', 10);
          // Update admins table (users view is not updatable)
          await pool.execute('UPDATE admins SET password = ? WHERE id = ?', [newHash, user.id]);
          passwordValid = true;
        } else {
          // Use bcrypt comparison for properly hashed passwords
          passwordValid = await bcrypt.compare(password, user.password);
        }
      } else {
        // Normal bcrypt comparison for non-default passwords
        passwordValid = await bcrypt.compare(password, user.password);
      }
    } else {
      // Normal bcrypt comparison for all other users
      passwordValid = await bcrypt.compare(password, user.password);
    }

    if (!passwordValid) {
      return res.status(401).json({ error: 'Invalid username or password' });
    }

    // Check email verification for students
    if (user.role === 'student' && !user.email_verified) {
      return res.status(403).json({
        error: 'Please verify your email address before logging in. Check your email for the verification link.',
        emailVerified: false,
        email: user.email
      });
    }

    // Log audit
    await logAudit(user.id, user.role, 'LOGIN', `User logged in`, req.ip);

    // Return user data (without password)
    const { password: _, ...userData } = user;
    res.json({
      success: true,
      user: userData,
      token: 'authenticated' // Simple token for demo
    });
  } catch (error) {
    console.error('Login error:', error);
    res.status(500).json({ error: error.message });
  }
});

// Email Verification Route
app.get('/api/auth/verify-email', async (req, res) => {
  try {
    const { token } = req.query;

    if (!token) {
      return res.status(400).json({ error: 'Verification token is required' });
    }

    // Find user with this token
    const [users] = await pool.execute(
      'SELECT * FROM users WHERE verification_token = ? AND verification_token_expires > NOW()',
      [token]
    );

    if (users.length === 0) {
      return res.status(400).json({ error: 'Invalid or expired verification token' });
    }

    const user = users[0];

    // Check if already verified
    if (user.email_verified) {
      return res.status(400).json({ error: 'Email already verified' });
    }

    // Update student record to verified (users view is read-only)
    if (user.role === 'student') {
      await pool.execute(
        'UPDATE students SET email_verified = TRUE, verification_token = NULL, verification_token_expires = NULL WHERE id = ?',
        [user.id]
      );

      // Update email_verifications table (uses student_id)
      await pool.execute(
        'UPDATE email_verifications SET verified_at = NOW() WHERE student_id = ? AND verification_token = ?',
        [user.id, token]
      );
    }

    // Log audit
    await logAudit(user.id, user.role, 'EMAIL_VERIFIED', `Email verified: ${user.email}`, req.ip);

    res.json({
      success: true,
      message: 'Email verified successfully. You can now log in.',
      email: user.email,
      firstname: user.firstname || '',
      lastname: user.lastname || ''
    });
  } catch (error) {
    console.error('Email verification error:', error);
    res.status(500).json({ error: error.message });
  }
});

// Send Verification Email Route (for student registration)
app.post('/api/auth/send-verification', async (req, res) => {
  try {
    const { email, firstname, token } = req.body;

    if (!email || !firstname || !token) {
      return res.status(400).json({ error: 'Email, firstname, and token are required' });
    }

    // Send verification email
    const baseUrl = process.env.BASE_URL || `http://${req.get('host')}`;
    await sendVerificationEmail(email, firstname, token, baseUrl);

    res.json({
      success: true,
      message: 'Verification email sent successfully'
    });

  } catch (error) {
    console.error('Send verification error:', error);
    res.status(500).json({ error: error.message });
  }
});

// Resend Verification Email Route
app.post('/api/auth/resend-verification', async (req, res) => {
  try {
    const { email } = req.body;

    if (!email) {
      return res.status(400).json({ error: 'Email is required' });
    }

    // Find user by email (view is OK for SELECT)
    const [users] = await pool.execute('SELECT * FROM users WHERE email = ?', [email]);

    if (users.length === 0) {
      return res.status(404).json({ error: 'Email not found' });
    }

    const user = users[0];

    // Only students have email verification flow
    if (user.role !== 'student') {
      return res.status(400).json({ error: 'Only student accounts require email verification' });
    }

    // Check if already verified
    if (user.email_verified) {
      return res.status(400).json({ error: 'Email already verified' });
    }

    // Generate new verification token
    const verificationToken = generateVerificationToken();
    const tokenExpires = new Date();
    tokenExpires.setHours(tokenExpires.getHours() + 24); // Token expires in 24 hours

    // Update student with new token
    await pool.execute(
      'UPDATE students SET verification_token = ?, verification_token_expires = ? WHERE id = ?',
      [verificationToken, tokenExpires, user.id]
    );

    // Store new email verification record (student_id)
    await pool.execute(
      'INSERT INTO email_verifications (student_id, email, verification_token, token_expires) VALUES (?, ?, ?, ?)',
      [user.id, email, verificationToken, tokenExpires]
    );

    // Send verification email
    try {
      const baseUrl = process.env.BASE_URL || `http://${req.get('host')}`;
      await sendVerificationEmail(email, user.firstname, verificationToken, baseUrl);

      // Log audit
      await logAudit(user.id, user.role, 'RESEND_VERIFICATION', `Verification email resent to: ${email}`, req.ip);

      res.json({
        success: true,
        message: 'Verification email sent. Please check your email.'
      });
    } catch (emailError) {
      console.error('Error sending verification email:', emailError);
      res.status(500).json({ error: 'Failed to send verification email. Please try again later.' });
    }
  } catch (error) {
    console.error('Resend verification error:', error);
    res.status(500).json({ error: error.message });
  }
});

// ==================== IPFS UPLOAD ROUTE (IPFS only, no database) ====================
app.post('/api/ipfs/upload', upload.single('file'), async (req, res) => {
  try {
    const file = req.file;
    if (!file) {
      return res.status(400).json({ error: 'No file uploaded' });
    }

    // Upload to Pinata IPFS
    let ipfsHash, ipfsUrl;
    try {
      const pinataResult = await uploadToPinata(
        file.buffer,
        file.originalname,
        { contentType: file.mimetype }
      );
      ipfsHash = pinataResult.ipfsHash;
      ipfsUrl = pinataResult.ipfsUrl;
    } catch (ipfsError) {
      console.error('IPFS upload error:', ipfsError);
      return res.status(500).json({
        error: 'Failed to upload file to IPFS',
        details: ipfsError.message
      });
    }

    res.json({
      success: true,
      ipfsHash,
      ipfsUrl,
      filename: file.originalname,
      fileSize: file.size,
      fileType: file.mimetype
    });
  } catch (error) {
    console.error('IPFS upload error:', error);
    res.status(500).json({
      error: 'IPFS upload failed',
      message: error.message
    });
  }
});

// ==================== BLOCKCHAIN ROUTE ====================
app.post('/api/blockchain/upload', async (req, res) => {
  try {
    const { documentControlId, documentId, ipfsHash, sha256Hash } = req.body;

    if (!ipfsHash) {
      return res.status(400).json({ error: 'IPFS hash required' });
    }

    // Validate SHA-256 hash format
    if (!sha256Hash) {
      return res.status(400).json({ error: 'SHA-256 hash required' });
    }

    if (!/^[a-f0-9]{64}$/i.test(sha256Hash)) {
      return res.status(400).json({ 
        error: 'Invalid SHA-256 hash format',
        message: 'SHA-256 hash must be exactly 64 hexadecimal characters'
      });
    }

    console.log(`Uploading to blockchain - Control ID: ${documentControlId || documentId}, IPFS: ${ipfsHash}, SHA-256: ${sha256Hash}`);

    // Initialize blockchain connection if not already done
    if (!contract) {
      return res.status(500).json({ error: 'Blockchain contract not available' });
    }

    // Prefer documentControlId, but support backward compatibility with documentId
    let controlId = documentControlId;

    if (!controlId && documentId) {
      // Backward compatibility: look up control ID by numeric document_id
      try {
        const [docs] = await pool.execute(
          'SELECT document_control_id FROM documents WHERE id = ?',
          [documentId]
        );

        if (docs.length > 0 && docs[0].document_control_id) {
          controlId = docs[0].document_control_id;
          console.log(`Looked up document control ID ${controlId} for document ID ${documentId}`);
        } else {
          return res.status(404).json({
            error: 'Document control ID not found',
            message: `No document control ID found for document ID: ${documentId}`
          });
        }
      } catch (dbError) {
        console.error('Error looking up document control ID:', dbError);
        return res.status(500).json({
          error: 'Failed to look up document control ID',
          message: dbError.message
        });
      }
    }

    if (!controlId) {
      return res.status(400).json({
        error: 'Document control ID required',
        message: 'Either documentControlId or documentId must be provided'
      });
    }

    // Convert document control ID to bytes32 hash (keccak256)
    const documentIdBytes32 = documentIdToBytes32(controlId);

    // Upload to blockchain with SHA-256 hash
    const tx = await contract.uploadDocument(documentIdBytes32, ipfsHash, sha256Hash);
    const receipt = await tx.wait();

    console.log(`Document control ID ${controlId} uploaded to blockchain:`, tx.hash);
    console.log(`SHA-256 hash stored on blockchain: ${sha256Hash}`);

    res.json({
      success: true,
      transactionHash: tx.hash,
      blockNumber: receipt.blockNumber,
      status: 'confirmed',
      documentControlId: controlId,
      sha256Hash: sha256Hash
    });

  } catch (error) {
    console.error('Blockchain upload error:', error);
    res.status(500).json({
      error: 'Blockchain upload failed',
      message: error.message
    });
  }
});

// ==================== BLOCKCHAIN HASH RETRIEVAL ROUTE ====================
app.get('/api/blockchain/document/:controlId/hash', async (req, res) => {
  try {
    const { controlId } = req.params;

    if (!controlId) {
      return res.status(400).json({ error: 'Document control ID required' });
    }

    // Initialize blockchain connection if not already done
    if (!contract) {
      return res.status(500).json({ error: 'Blockchain contract not available' });
    }

    // Convert document control ID to bytes32 hash (keccak256)
    const documentIdBytes32 = documentIdToBytes32(controlId);

    // Get SHA-256 hash from blockchain
    const sha256Hash = await contract.getDocumentHash(documentIdBytes32);

    console.log(`Retrieved SHA-256 hash for document control ID ${controlId}: ${sha256Hash}`);

    res.json({
      success: true,
      documentControlId: controlId,
      sha256Hash: sha256Hash
    });

  } catch (error) {
    console.error('Blockchain hash retrieval error:', error);
    
    // Check if document doesn't exist
    if (error.message && error.message.includes('Document not found')) {
      return res.status(404).json({
        error: 'Document not found on blockchain',
        message: `No document found with control ID: ${req.params.controlId}`
      });
    }

    res.status(500).json({
      error: 'Blockchain hash retrieval failed',
      message: error.message
    });
  }
});

// ==================== UPLOAD ROUTE ====================
app.post('/api/upload', upload.single('file'), async (req, res) => {
  try {
    const file = req.file;
    const userId = parseInt(req.body.userId);
    const userRole = req.body.userRole;
    const availability = req.body.availability || 'confidential'; // faculty_only, students_only, both, confidential

    if (!file) return res.status(400).json({ error: 'No file uploaded' });

    // Only admin can upload
    if (userRole !== 'admin') {
      return res.status(403).json({ error: 'Only admin can upload files' });
    }

    // Calculate file hash first to check for duplicates
    const fileHash = crypto.createHash('sha256').update(file.buffer).digest('hex');

    // Check for duplicate documents by SHA-256 hash
    const [existingDocs] = await pool.execute(
      'SELECT d.id, d.document_control_id, d.document_name, d.ipfs_hash, i.ipfs_hash as ipfs_hash_from_table, t.transaction_hash FROM documents d LEFT JOIN ipfs_hashes i ON d.id = i.document_id LEFT JOIN transactions t ON d.id = t.document_id WHERE d.sha256_hash = ? LIMIT 1',
      [fileHash]
    );

    if (existingDocs.length > 0) {
      const existingDoc = existingDocs[0];
      const ipfsHash = existingDoc.ipfs_hash || existingDoc.ipfs_hash_from_table;
      const txHash = existingDoc.transaction_hash;

      return res.status(409).json({
        error: 'Duplicate Document Detected',
        message: 'This document already exists in the system. The same file has been uploaded before.',
        duplicate: {
          documentControlId: existingDoc.document_control_id,
          documentName: existingDoc.document_name,
          sha256Hash: fileHash,
          ipfsHash: ipfsHash,
          transactionHash: txHash,
          etherscanUrl: txHash ? `https://sepolia.etherscan.io/tx/${txHash}` : null,
          ipfsUrl: ipfsHash ? `https://ipfs.io/ipfs/${ipfsHash}` : null
        }
      });
    }

    // Generate Document Control ID
    const documentControlId = await generateDocumentControlId();

    // Upload to Pinata IPFS
    let ipfsHash, ipfsUrl;
    try {
      const pinataResult = await uploadToPinata(
        file.buffer,
        file.originalname,
        { contentType: file.mimetype }
      );
      ipfsHash = pinataResult.ipfsHash;
      ipfsUrl = pinataResult.ipfsUrl;
    } catch (ipfsError) {
      console.error('IPFS upload error:', ipfsError);
      return res.status(500).json({
        error: 'Failed to upload file to IPFS',
        details: ipfsError.message
      });
    }

    // Convert document control ID to bytes32 for blockchain
    const documentIdBytes32 = documentIdToBytes32(documentControlId);

    // Store on blockchain (Sepolia)
    let transactionHash = null;
    let blockNumber = null;
    let txStatus = 'pending';

    if (contract) {
      try {
        console.log('Uploading to blockchain:', {
          documentControlId,
          documentIdBytes32,
          ipfsHash
        });

        const tx = await contract.uploadDocument(documentIdBytes32, ipfsHash);
        console.log('Transaction sent:', tx.hash);

        // Wait for transaction to be mined
        const receipt = await tx.wait();

        transactionHash = receipt.hash;
        blockNumber = receipt.blockNumber;
        txStatus = receipt.status === 1 ? 'confirmed' : 'failed';

        console.log('Transaction confirmed:', {
          hash: transactionHash,
          blockNumber,
          status: txStatus
        });
      } catch (blockchainError) {
        console.error('Blockchain upload error:', blockchainError);
        // Continue even if blockchain fails - file is already on IPFS
        txStatus = 'failed';
      }
    } else {
      console.warn('Blockchain contract not available - skipping blockchain upload');
    }

    // Save to MySQL documents table
    const [docResult] = await pool.execute(
      `INSERT INTO documents (
        document_control_id, document_name, file_name, file_type, file_size,
        sha256_hash, ipfs_hash, blockchain_tx_hash, availability, uploaded_by, uploaded_by_type
      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
      [
        documentControlId,
        file.originalname, // document_name
        file.originalname, // file_name
        file.mimetype,     // file_type
        file.size,         // file_size
        fileHash,          // sha256_hash
        ipfsHash,          // ipfs_hash
        transactionHash,   // blockchain_tx_hash
        availability,      // availability
        userId,            // uploaded_by (admin id)
        'admin'            // uploaded_by_type
      ]
    );

    const documentId = docResult.insertId;

    // Save IPFS hash to ipfs_hashes table
    await pool.execute(
      'INSERT INTO ipfs_hashes (document_id, ipfs_hash, ipfs_url) VALUES (?, ?, ?)',
      [documentId, ipfsHash, ipfsUrl]
    );

    // Save transaction to transactions table (if blockchain transaction exists)
    if (transactionHash) {
      await pool.execute(
        'INSERT INTO transactions (document_id, transaction_hash, block_number, status) VALUES (?, ?, ?, ?)',
        [documentId, transactionHash, blockNumber, txStatus]
      );
    }

    // Log audit
    await logAudit(userId, 'admin', 'DOCUMENT_UPLOAD',
      `Document uploaded: ${file.originalname} (${documentControlId})`, req.ip);

    res.json({
      success: true,
      documentId,
      documentControlId,
      filename: file.originalname,
      fileType: file.mimetype,
      fileSize: file.size,
      sha256Hash: fileHash,
      ipfsHash,
      ipfsUrl,
      transactionHash,
      blockNumber,
      status: txStatus,
      etherscanUrl: transactionHash ? `https://sepolia.etherscan.io/tx/${transactionHash}` : null
    });
  } catch (error) {
    console.error('Upload error:', error);
    res.status(500).json({ error: error.message });
  }
});

// ==================== METADATA ROUTE ====================
app.post('/api/metadata', upload.single('file'), async (req, res) => {
  try {
    const file = req.file;
    if (!file) return res.status(400).json({ error: 'No file uploaded' });

    const hash = crypto.createHash('sha256').update(file.buffer).digest('hex');
    const ipfsResult = await ipfs.add(file.buffer);
    const cid = ipfsResult.cid.toString();

    res.json({
      filename: file.originalname,
      hash,
      cid,
      size: file.size,
      timestamp: Date.now(),
      fileType: file.mimetype
    });
  } catch (error) {
    res.status(500).json({ error: error.message });
  }
});

// ==================== VERIFY ROUTE ====================
app.post('/api/verify', upload.single('file'), async (req, res) => {
  try {
    const file = req.file;
    const userId = req.body.userId;
    const userRole = req.body.userRole;
    const referenceCid = req.body.referenceCid ? req.body.referenceCid.trim() : null;

    if (!file) {
      return res.status(400).json({
        success: false,
        isValid: false,
        error: 'No file uploaded',
        message: 'Please select a file to verify. No file was received by the server.'
      });
    }

    const computedHash = crypto.createHash('sha256').update(file.buffer).digest('hex');
    let isValid = false;
    let message = '';
    let cid = null;
    let cidMatch = null;
    let onBlockchain = false;
    let onIPFS = false;
    let documentControlId = null;
    let transactionHash = null;

    if (!referenceCid) {
      // Auto-verify: Check database first to find document by SHA-256 hash
      try {
        const [docsByHash] = await pool.execute(
          `SELECT d.document_control_id, d.sha256_hash, d.ipfs_hash, d.blockchain_tx_hash, 
                  i.ipfs_hash as ipfs_hash_from_table, t.transaction_hash, t.status as tx_status 
           FROM documents d 
           LEFT JOIN ipfs_hashes i ON d.id = i.document_id 
           LEFT JOIN transactions t ON d.id = t.document_id 
           WHERE d.sha256_hash = ? 
           ORDER BY d.upload_date DESC LIMIT 1`,
          [computedHash]
        );

        if (docsByHash.length > 0) {
          const doc = docsByHash[0];
          documentControlId = doc.document_control_id;
          cid = doc.ipfs_hash || doc.ipfs_hash_from_table;
          transactionHash = doc.blockchain_tx_hash || doc.transaction_hash;

          // Verify hash matches (should always match if found by hash)
          if (doc.sha256_hash && doc.sha256_hash.toLowerCase() === computedHash.toLowerCase()) {
            // Now verify against real blockchain and IPFS

            // 1. Verify blockchain document exists
            if (documentControlId && contract) {
              const blockchainVerify = await verifyBlockchainDocument(documentControlId);
              onBlockchain = blockchainVerify.exists;

              if (blockchainVerify.exists) {
                // Verify IPFS hash matches
                if (blockchainVerify.ipfsHash && cid) {
                  const cidVariations = getCidVariations(cid);
                  cidMatch = cidVariations.some(cidVar =>
                    cidVar === blockchainVerify.ipfsHash ||
                    blockchainVerify.ipfsHash === cidVar
                  );
                }
              } else {
                isValid = false;
                message = `Document found in database but not on blockchain: ${blockchainVerify.error}`;
              }
            }

            // 2. Verify IPFS file exists and matches hash
            if (cid && onBlockchain) {
              const ipfsVerify = await verifyIPFSFile(cid, computedHash);
              onIPFS = ipfsVerify.exists;

              if (ipfsVerify.exists) {
                if (ipfsVerify.matches) {
                  isValid = true;
                  message = 'File is authentic and verified on blockchain and IPFS.';
                } else {
                  isValid = false;
                  message = 'File found on IPFS but hash does not match. File may have been tampered with.';
                }
              } else {
                isValid = false;
                message = `Document found on blockchain but file not found on IPFS: ${ipfsVerify.error}`;
              }
            } else if (onBlockchain && !cid) {
              isValid = false;
              message = 'Document found on blockchain but IPFS hash is missing.';
            }

            // 3. Verify blockchain transaction exists (if available)
            if (transactionHash && provider) {
              const txVerify = await verifyBlockchainTransaction(transactionHash);
              if (!txVerify.exists) {
                console.warn(`Transaction ${transactionHash} not found on blockchain`);
              }
            }
          } else {
            isValid = false;
            message = 'File hash does not match stored record. File has been tampered with or modified.';
          }
        } else {
          // Document not found in database - check blockchain directly by searching all documents
          if (contract) {
            try {
              // Get all document control IDs from database and check blockchain
              const [allDocs] = await pool.execute(
                'SELECT document_control_id, ipfs_hash FROM documents WHERE document_control_id IS NOT NULL'
              );

              for (const doc of allDocs) {
                if (!doc.document_control_id) continue;

                const blockchainVerify = await verifyBlockchainDocument(doc.document_control_id);
                if (blockchainVerify.exists && blockchainVerify.ipfsHash) {
                  // Check if IPFS file matches our computed hash
                  const ipfsVerify = await verifyIPFSFile(blockchainVerify.ipfsHash, computedHash);

                  if (ipfsVerify.exists && ipfsVerify.matches) {
                    documentControlId = doc.document_control_id;
                    cid = blockchainVerify.ipfsHash;
                    isValid = true;
                    onBlockchain = true;
                    onIPFS = true;
                    message = 'File verified directly from blockchain and IPFS.';
                    break;
                  }
                }
              }
            } catch (e) {
              console.error('Blockchain search error:', e);
            }
          }

          if (!isValid) {
            isValid = false;
            message = 'File not found. This file has not been uploaded to the system. Only uploaded files can be verified.';
          }
        }
      } catch (dbError) {
        console.error('Database check error:', dbError);
        isValid = false;
        message = 'Database error during verification.';
      }
    } else {
      // Manual verify with reference CID
      const cidVariations = getCidVariations(referenceCid);

      // Search database for documents with this CID
      const [docsByCid] = await pool.execute(
        `SELECT d.document_control_id, d.sha256_hash, d.ipfs_hash, d.blockchain_tx_hash,
                i.ipfs_hash as ipfs_hash_from_table, t.transaction_hash
         FROM documents d 
         LEFT JOIN ipfs_hashes i ON d.id = i.document_id 
         LEFT JOIN transactions t ON d.id = t.document_id 
         WHERE d.ipfs_hash = ? OR i.ipfs_hash = ?
         LIMIT 1`,
        [referenceCid, referenceCid]
      );

      let foundDoc = null;
      if (docsByCid.length > 0) {
        foundDoc = docsByCid[0];
        documentControlId = foundDoc.document_control_id;
        cid = foundDoc.ipfs_hash || foundDoc.ipfs_hash_from_table;
        transactionHash = foundDoc.blockchain_tx_hash || foundDoc.transaction_hash;
      }

      // Verify against blockchain
      if (documentControlId && contract) {
        const blockchainVerify = await verifyBlockchainDocument(documentControlId);
        onBlockchain = blockchainVerify.exists;

        if (blockchainVerify.exists) {
          // Check if CID matches
          const blockchainCidVariations = getCidVariations(blockchainVerify.ipfsHash);
          cidMatch = cidVariations.some(cidVar =>
            blockchainCidVariations.includes(cidVar) ||
            blockchainCidVariations.some(bCid => cidVariations.includes(bCid))
          );

          if (cidMatch) {
            // Verify IPFS file matches computed hash
            const ipfsVerify = await verifyIPFSFile(blockchainVerify.ipfsHash, computedHash);
            onIPFS = ipfsVerify.exists;

            if (ipfsVerify.exists && ipfsVerify.matches) {
              isValid = true;
              message = 'CID matches blockchain record and file hash is verified. File is authentic.';
            } else if (ipfsVerify.exists && !ipfsVerify.matches) {
              isValid = false;
              message = 'CID matches blockchain but file hash does not match. File has been tampered with.';
            } else {
              isValid = false;
              message = `CID matches blockchain but file not found on IPFS: ${ipfsVerify.error}`;
            }
          } else {
            isValid = false;
            message = 'Reference CID does not match the CID stored on blockchain.';
          }
        } else {
          isValid = false;
          message = `Reference CID not found on blockchain: ${blockchainVerify.error}`;
        }
      } else if (!documentControlId) {
        isValid = false;
        message = 'Reference CID not found in database.';
      } else {
        isValid = false;
        message = 'Blockchain contract not available for verification.';
      }
    }

    // Save verification to MySQL
    const timestamp = Date.now();
    const filename = file.originalname;
    const size = file.size;
    const fileType = file.mimetype;

    // Save verification to MySQL: put id in student_id OR admin_id according to role
    if (userRole === 'student') {
      await pool.execute(
        'INSERT INTO verifications (student_id, filename, fileType, size, computedHash, cid, referenceCid, isValid, cidMatch, message, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [userId, filename, fileType, size, computedHash, cid, referenceCid, isValid, cidMatch, message, timestamp]
      );
    } else if (userRole === 'admin') {
      await pool.execute(
        'INSERT INTO verifications (admin_id, filename, fileType, size, computedHash, cid, referenceCid, isValid, cidMatch, message, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [userId, filename, fileType, size, computedHash, cid, referenceCid, isValid, cidMatch, message, timestamp]
      );
    } else {
      // Unknown role - insert without specific FK (fallback)
      await pool.execute(
        'INSERT INTO verifications (filename, fileType, size, computedHash, cid, referenceCid, isValid, cidMatch, message, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [filename, fileType, size, computedHash, cid, referenceCid, isValid, cidMatch, message, timestamp]
      );
    }

    // Log audit with detailed information
    const auditDescription = `File verified: ${filename} | Valid: ${isValid} | Blockchain: ${onBlockchain} | IPFS: ${onIPFS} | ${message}`;
    await logAudit(userId, userRole, 'VERIFY', auditDescription, req.ip);

    // Console log for debugging
    console.log(`[VERIFY] ${userRole.toUpperCase()} ${userId} | File: ${filename} | Valid: ${isValid} | Message: ${message}`);

    // Create notification for admin about verification result
    if (userRole === 'admin' && userId) {
      try {
        const notificationTitle = isValid
          ? 'Document Verification Successful'
          : 'Document Verification Failed';
        const notificationMessage = isValid
          ? `File "${filename}" has been verified successfully. ${message}`
          : `File "${filename}" verification failed. ${message}`;

        await createNotification(
          userId,
          'admin',
          'system',
          notificationTitle,
          notificationMessage,
          documentControlId ? parseInt(documentControlId.replace('CICS', '')) : null
        );
      } catch (notifError) {
        console.error('Failed to create verification notification:', notifError);
      }
    }

    res.json({
      success: true,
      isValid,
      message,
      computedHash,
      cid,
      cidMatch,
      onBlockchain: onBlockchain || false,
      onIPFS: onIPFS || false,
      documentControlId: documentControlId || null,
      transactionHash: transactionHash || null,
      filename: filename || null
    });
  } catch (error) {
    console.error('Verification error:', error);

    // Create error notification for admin if userId is provided
    if (req.body.userId && req.body.userRole === 'admin') {
      try {
        await createNotification(
          req.body.userId,
          'admin',
          'system',
          'Verification Failed',
          `Verification error for file "${req.file?.originalname || 'unknown'}": ${error.message}`,
          null
        );
      } catch (notifError) {
        console.error('Failed to create notification:', notifError);
      }
    }

    res.status(500).json({
      success: false,
      isValid: false,
      error: 'Verification service error',
      message: error.message || 'An unexpected error occurred during verification. Please try again or contact support.',
      details: process.env.NODE_ENV === 'development' ? error.stack : undefined
    });
  }
});

// ==================== DOCUMENT LOOKUP ROUTE ====================
app.get('/api/documents/lookup', async (req, res) => {
  try {
    const hash = req.query.hash ? req.query.hash.trim() : null;

    if (!hash) {
      return res.status(400).json({ found: false, error: 'Hash or CID is required' });
    }

    // Search by SHA-256 hash, IPFS hash, or document control ID
    const [docs] = await pool.execute(
      `SELECT d.*, i.ipfs_hash as ipfs_hash_table, t.transaction_hash, t.block_number, t.status as tx_status
       FROM documents d 
       LEFT JOIN ipfs_hashes i ON d.id = i.document_id 
       LEFT JOIN transactions t ON d.id = t.document_id 
       WHERE d.sha256_hash = ? 
          OR d.ipfs_hash = ? 
          OR d.document_control_id = ?
          OR i.ipfs_hash = ?
       LIMIT 1`,
      [hash, hash, hash, hash]
    );

    if (docs.length > 0) {
      const doc = docs[0];
      res.json({
        found: true,
        documentId: doc.id,
        documentControlId: doc.document_control_id,
        documentName: doc.document_name,
        fileName: doc.file_name,
        fileType: doc.file_type,
        fileSize: doc.file_size,
        sha256Hash: doc.sha256_hash,
        ipfsHash: doc.ipfs_hash || doc.ipfs_hash_table,
        transactionHash: doc.transaction_hash || doc.blockchain_tx_hash,
        blockNumber: doc.block_number,
        txStatus: doc.tx_status,
        availability: doc.availability,
        uploadDate: doc.upload_date,
        downloadCount: doc.download_count
      });
    } else {
      res.json({ found: false, message: 'No document found with this hash or CID' });
    }
  } catch (error) {
    console.error('Document lookup error:', error);
    res.status(500).json({ found: false, error: error.message });
  }
});

// ==================== UPDATE DOCUMENT AVAILABILITY ROUTE ====================
app.post('/api/documents/update-availability', async (req, res) => {
  try {
    const { documentId, availability, userId, userRole } = req.body;

    if (!documentId) {
      return res.status(400).json({ success: false, error: 'Document ID is required' });
    }

    if (!availability) {
      return res.status(400).json({ success: false, error: 'Availability is required' });
    }

    // Validate availability value
    const validAvailabilities = ['both', 'faculty_only', 'students_only', 'confidential'];
    if (!validAvailabilities.includes(availability)) {
      return res.status(400).json({ success: false, error: 'Invalid availability value' });
    }

    // Only admin can update availability
    if (userRole !== 'admin') {
      return res.status(403).json({ success: false, error: 'Only admin can update document availability' });
    }

    // Update the document
    const [result] = await pool.execute(
      'UPDATE documents SET availability = ? WHERE id = ?',
      [availability, documentId]
    );

    if (result.affectedRows === 0) {
      return res.status(404).json({ success: false, error: 'Document not found' });
    }

    // Log audit
    await logAudit(userId, 'admin', 'UPDATE_AVAILABILITY',
      `Document ${documentId} availability updated to: ${availability}`, req.ip);

    res.json({
      success: true,
      message: 'Availability updated successfully',
      documentId,
      availability
    });
  } catch (error) {
    console.error('Update availability error:', error);
    res.status(500).json({ success: false, error: error.message });
  }
});

// ==================== UPDATE DOCUMENT CATEGORY ROUTE ====================
app.post('/api/documents/update-category', async (req, res) => {
  try {
    const { documentId, category, userId, userRole } = req.body;

    if (!documentId) {
      return res.status(400).json({ success: false, error: 'Document ID is required' });
    }

    // Only admin can update category
    if (userRole !== 'admin') {
      return res.status(403).json({ success: false, error: 'Only admin can update document category' });
    }

    // Validate category value (empty string allowed for clearing)
    const validCategories = ['', 'Announcement', 'Meeting', 'Routing Slip', 'College Documents'];
    if (category !== null && category !== undefined && !validCategories.includes(category)) {
      return res.status(400).json({ success: false, error: 'Invalid category value' });
    }

    const categoryValue = category === '' || category === null || category === undefined ? null : category;

    // Update the document (document_category used by SyncService and faculty queries)
    const [result] = await pool.execute(
      'UPDATE documents SET document_category = ? WHERE id = ?',
      [categoryValue, documentId]
    );

    if (result.affectedRows === 0) {
      return res.status(404).json({ success: false, error: 'Document not found' });
    }

    // Log audit
    await logAudit(userId, 'admin', 'UPDATE_CATEGORY',
      `Document ${documentId} category updated to: ${categoryValue ?? 'NULL'}`, req.ip);

    res.json({
      success: true,
      message: 'Category updated successfully',
      documentId,
      category: categoryValue
    });
  } catch (error) {
    console.error('Update category error:', error);
    res.status(500).json({ success: false, error: error.message });
  }
});

// ==================== HISTORY ROUTE ====================
app.get('/api/history', async (req, res) => {
  try {
    const page = parseInt(req.query.page) || 1;
    const limit = parseInt(req.query.limit) || 50;
    const offset = (page - 1) * limit;

    // Get total count
    const [countResult] = await pool.execute('SELECT COUNT(*) as total FROM uploads');
    const total = countResult[0].total;

    // Get paginated results
    const [uploads] = await pool.execute(
      'SELECT * FROM uploads ORDER BY timestamp DESC LIMIT ? OFFSET ?',
      [limit, offset]
    );

    res.json({
      data: uploads,
      pagination: {
        page,
        limit,
        total,
        totalPages: Math.ceil(total / limit),
        hasNext: page < Math.ceil(total / limit),
        hasPrev: page > 1
      }
    });
  } catch (error) {
    res.status(500).json({ error: error.message });
  }
});

// ==================== VERIFICATION HISTORY ROUTE ====================
app.get('/api/verification-history', async (req, res) => {
  try {
    const userId = req.query.userId;
    const userRole = req.query.userRole || null; // optional: 'student' or 'admin'
    if (!userId) {
      return res.status(400).json({ error: 'User ID is required' });
    }

    const page = parseInt(req.query.page) || 1;
    const limit = parseInt(req.query.limit) || 50;
    const offset = (page - 1) * limit;

    // Get total count
    // Support both student and admin histories. If userRole is provided, use the appropriate column.
    let countResult, verifications;
    if (userRole === 'student') {
      [countResult] = await pool.execute('SELECT COUNT(*) as total FROM verifications WHERE student_id = ?', [userId]);
      const total = countResult[0].total;
      [verifications] = await pool.execute('SELECT * FROM verifications WHERE student_id = ? ORDER BY timestamp DESC LIMIT ? OFFSET ?', [userId, limit, offset]);

      res.json({
        data: verifications,
        pagination: {
          page,
          limit,
          total,
          totalPages: Math.ceil(total / limit),
          hasNext: page < Math.ceil(total / limit),
          hasPrev: page > 1
        }
      });
      return;
    } else if (userRole === 'admin') {
      [countResult] = await pool.execute('SELECT COUNT(*) as total FROM verifications WHERE admin_id = ?', [userId]);
      const total = countResult[0].total;
      [verifications] = await pool.execute('SELECT * FROM verifications WHERE admin_id = ? ORDER BY timestamp DESC LIMIT ? OFFSET ?', [userId, limit, offset]);

      res.json({
        data: verifications,
        pagination: {
          page,
          limit,
          total,
          totalPages: Math.ceil(total / limit),
          hasNext: page < Math.ceil(total / limit),
          hasPrev: page > 1
        }
      });
      return;
    }

    // Fallback: query either column
    [countResult] = await pool.execute('SELECT COUNT(*) as total FROM verifications WHERE student_id = ? OR admin_id = ?', [userId, userId]);
    const total = countResult[0].total;
    [verifications] = await pool.execute('SELECT * FROM verifications WHERE student_id = ? OR admin_id = ? ORDER BY timestamp DESC LIMIT ? OFFSET ?', [userId, userId, limit, offset]);

    res.json({
      data: verifications,
      pagination: {
        page,
        limit,
        total,
        totalPages: Math.ceil(total / limit),
        hasNext: page < Math.ceil(total / limit),
        hasPrev: page > 1
      }
    });
  } catch (error) {
    res.status(500).json({ error: error.message });
  }
});

// ==================== STUDENTS ROUTE ====================
app.get('/api/students', async (req, res) => {
  try {
    const [students] = await pool.execute(
      'SELECT id, username, firstname, lastname, age, yearlevel, section, created_at FROM students ORDER BY created_at DESC'
    );
    res.json(students);
  } catch (error) {
    res.status(500).json({ error: error.message });
  }
});

// ==================== STUDENT VERIFICATIONS ROUTE ====================
app.get('/api/student-verifications', async (req, res) => {
  try {
    const page = parseInt(req.query.page) || 1;
    const limit = parseInt(req.query.limit) || 50;
    const offset = (page - 1) * limit;

    // Get total count
    const [countResult] = await pool.execute(
      `SELECT COUNT(*) as total 
       FROM verifications v 
       JOIN students s ON v.student_id = s.id 
       WHERE v.student_id IS NOT NULL`
    );
    const total = countResult[0].total;

    // Get paginated results
    const [verifications] = await pool.execute(
      `SELECT v.*, CONCAT(s.firstname, ' ', s.lastname) as student_name 
       FROM verifications v 
       JOIN students s ON v.student_id = s.id 
       WHERE v.student_id IS NOT NULL 
       ORDER BY v.timestamp DESC 
       LIMIT ? OFFSET ?`,
      [limit, offset]
    );

    res.json({
      data: verifications,
      pagination: {
        page,
        limit,
        total,
        totalPages: Math.ceil(total / limit),
        hasNext: page < Math.ceil(total / limit),
        hasPrev: page > 1
      }
    });
  } catch (error) {
    res.status(500).json({ error: error.message });
  }
});

// ==================== AUDIT LOGS ROUTE ====================
app.get('/api/audit-logs', async (req, res) => {
  try {
    const page = parseInt(req.query.page) || 1;
    const limit = parseInt(req.query.limit) || 100;
    const offset = (page - 1) * limit;

    // Get total count
    const [countResult] = await pool.execute('SELECT COUNT(*) as total FROM audit_logs');
    const total = countResult[0].total;

    // Get paginated results
    const [logs] = await pool.execute(
      `SELECT al.*, 
              COALESCE(
                CONCAT(s.firstname, ' ', s.lastname), 
                CONCAT(a.firstname, ' ', a.lastname), 
                al.username, 'System'
              ) as user_display_name,
              al.user_role as user_role
       FROM audit_logs al
       LEFT JOIN students s ON al.user_id = s.id AND al.user_role = 'student'
       LEFT JOIN admins a ON al.user_id = a.id AND al.user_role = 'admin'
       ORDER BY al.timestamp DESC 
       LIMIT ? OFFSET ?`,
      [limit, offset]
    );

    res.json({
      data: logs,
      pagination: {
        page,
        limit,
        total,
        totalPages: Math.ceil(total / limit),
        hasNext: page < Math.ceil(total / limit),
        hasPrev: page > 1
      }
    });
  } catch (error) {
    res.status(500).json({ error: error.message });
  }
});

// ==================== LEGACY ROUTES (for backward compatibility) ====================
// These routes redirect to the new API routes
app.post('/upload', upload.single('file'), async (req, res) => {
  req.body.userId = 1; // Default admin
  req.body.userRole = 'admin';
  // Reuse the upload handler
  const file = req.file;
  if (!file) return res.status(400).json({ error: 'No file uploaded' });

  const hash = crypto.createHash('sha256').update(file.buffer).digest('hex');
  const ipfsResult = await ipfs.add(file.buffer);
  const cid = ipfsResult.cid.toString();

  const timestamp = Date.now();
  const filename = file.originalname;
  const size = file.size;
  const fileType = file.mimetype;

  if (contract) {
    try {
      const tx = await contract.addDocument(hash, cid, filename, timestamp);
      await tx.wait();
    } catch (error) {
      console.error('Blockchain upload error:', error);
    }
  }

  res.json({ filename, hash, cid, size, timestamp, fileType });
});

app.post('/verify', upload.single('file'), async (req, res) => {
  // Reuse verify logic
  const file = req.file;
  if (!file) return res.status(400).json({ error: 'No file uploaded' });

  const computedHash = crypto.createHash('sha256').update(file.buffer).digest('hex');
  const referenceCid = req.body.referenceCid ? req.body.referenceCid.trim() : null;

  let isValid = false;
  let message = '';

  if (!referenceCid) {
    const ipfsResult = await ipfs.add(file.buffer);
    const cid = ipfsResult.cid.toString();
    const cidVariations = getCidVariations(cid, ipfsResult.cid);

    let documentExists = false;
    if (contract) {
      for (const cidVar of cidVariations) {
        try {
          const [storedHash] = await contract.getDocument(cidVar);
          if (storedHash && storedHash.length > 0) {
            documentExists = true;
            isValid = storedHash.toLowerCase() === computedHash.toLowerCase();
            message = isValid ? 'VALID' : 'INVALID';
            break;
          }
        } catch (e) {
          continue;
        }
      }
    }
    if (!documentExists) {
      message = 'No match found';
    }
  } else {
    const cidVariations = getCidVariations(referenceCid);
    let documentExists = false;
    if (contract) {
      for (const cidVar of cidVariations) {
        try {
          const [storedHash] = await contract.getDocument(cidVar);
          if (storedHash && storedHash.length > 0) {
            documentExists = true;
            isValid = storedHash.toLowerCase() === computedHash.toLowerCase();
            message = isValid ? 'VALID' : 'INVALID';
            break;
          }
        } catch (e) {
          continue;
        }
      }
    }
    if (!documentExists) {
      message = 'INVALID (reference CID not found)';
    }
  }

  res.json({ isValid, message, computedHash });
});

app.get('/history', async (req, res) => {
  try {
    const [uploads] = await pool.execute(
      'SELECT * FROM uploads ORDER BY timestamp DESC'
    );
    res.json(uploads);
  } catch (error) {
    res.status(500).json({ error: error.message });
  }
});

// ==================== HEALTH CHECK ENDPOINT ====================
app.get('/api/health', async (req, res) => {
  try {
    const healthStatus = {
      status: 'healthy',
      timestamp: new Date().toISOString(),
      uptime: process.uptime(),
      services: {
        server: {
          status: 'running',
          port: PORT,
          host: HOST
        },
        database: {
          status: 'unknown',
          error: null
        },
        blockchain: {
          status: 'unknown',
          error: null,
          contract: contract ? 'connected' : 'not connected'
        },
        ipfs: {
          status: 'unknown',
          error: null
        }
      }
    };

    // Test database connectivity
    try {
      const connection = await pool.getConnection();
      await connection.ping();
      connection.release();
      healthStatus.services.database.status = 'connected';
    } catch (dbError) {
      healthStatus.services.database.status = 'error';
      healthStatus.services.database.error = dbError.message;
      healthStatus.status = 'degraded';
    }

    // Test blockchain connectivity
    try {
      if (contract && provider) {
        const network = await provider.getNetwork();
        healthStatus.services.blockchain.status = 'connected';
        healthStatus.services.blockchain.network = {
          name: network.name,
          chainId: network.chainId.toString()
        };
      } else {
        healthStatus.services.blockchain.status = 'error';
        healthStatus.services.blockchain.error = 'Contract or provider not initialized';
        healthStatus.status = 'degraded';
      }
    } catch (bcError) {
      healthStatus.services.blockchain.status = 'error';
      healthStatus.services.blockchain.error = bcError.message;
      healthStatus.status = 'degraded';
    }

    // Test IPFS connectivity (simple test)
    try {
      const testHash = 'QmaQwYWpchozXhFv8nvxprECWBSCEppN9dfd2VQiJfRo3F'; // Known valid IPFS hash
      const gateways = [
        'https://ipfs.io/ipfs/',
        'https://gateway.pinata.cloud/ipfs/',
        'https://cloudflare-ipfs.com/ipfs/'
      ];
      
      let ipfsConnected = false;
      for (const gateway of gateways) {
        try {
          const response = await fetch(gateway + testHash, { 
            method: 'HEAD',
            timeout: 5000 
          });
          if (response.ok) {
            ipfsConnected = true;
            break;
          }
        } catch (e) {
          continue;
        }
      }
      
      if (ipfsConnected) {
        healthStatus.services.ipfs.status = 'connected';
      } else {
        healthStatus.services.ipfs.status = 'error';
        healthStatus.services.ipfs.error = 'All IPFS gateways unreachable';
        healthStatus.status = 'degraded';
      }
    } catch (ipfsError) {
      healthStatus.services.ipfs.status = 'error';
      healthStatus.services.ipfs.error = ipfsError.message;
      healthStatus.status = 'degraded';
    }

    const statusCode = healthStatus.status === 'healthy' ? 200 : 503;
    res.status(statusCode).json(healthStatus);

  } catch (error) {
    console.error('Health check error:', error);
    res.status(500).json({
      status: 'error',
      timestamp: new Date().toISOString(),
      error: error.message
    });
  }
});

// ==================== STATIC FILE SERVING ====================
// Place static file middleware AFTER all API routes
// This ensures API routes are matched first, then static files
app.use(express.static(path.join(__dirname, '../frontend')));

// ==================== SERVER START ====================
const PORT = process.env.PORT || 3001;
const HOST = process.env.HOST || '0.0.0.0'; // Listen on all interfaces for mobile access
const server = app.listen(PORT, HOST, () => {
  console.log(`🚀 Server running on port ${PORT}`);
  console.log(`📁 Frontend: http://localhost:${PORT}/home.html`);
  console.log(`📱 Mobile Access: http://YOUR_IP:${PORT}/home.html (replace YOUR_IP with your computer's IP address)`);
  console.log(`   Find your IP: Windows (ipconfig) | Mac/Linux (ifconfig or ip addr)`);
});

server.on('error', (error) => {
  if (error.code === 'EADDRINUSE') {
    console.error(`\n❌ Error: Port ${PORT} is already in use!`);
    process.exit(1);
  } else {
    console.error('Server error:', error);
    process.exit(1);
  }
});
