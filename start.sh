#!/bin/bash

echo "========================================"
echo "CICS Backend Server Startup Script"
echo "========================================"
echo

# Check if Node.js is installed
if ! command -v node &> /dev/null; then
    echo "ERROR: Node.js is not installed"
    echo "Please install Node.js from https://nodejs.org/"
    exit 1
fi

echo "Node.js version:"
node --version
echo

# Check if npm is available
if ! command -v npm &> /dev/null; then
    echo "ERROR: npm is not available"
    exit 1
fi

echo "npm version:"
npm --version
echo

# Check if node_modules exists
if [ ! -d "node_modules" ]; then
    echo "Installing dependencies..."
    npm install
    if [ $? -ne 0 ]; then
        echo "ERROR: Failed to install dependencies"
        exit 1
    fi
    echo "Dependencies installed successfully!"
    echo
fi

# Check if .env file exists
if [ ! -f ".env" ]; then
    echo "WARNING: .env file not found"
    echo "Copying .env.example to .env..."
    cp .env.example .env
    echo "Please edit .env file with your configuration"
    echo
fi

# Check if MySQL is running (simple check)
echo "Checking MySQL connection..."
node -e "
const mysql = require('mysql2/promise');
const pool = mysql.createPool({
  host: 'localhost',
  user: 'root',
  password: '',
  database: 'FINALS',
  waitForConnections: true,
  connectionLimit: 1,
  queueLimit: 0
});
pool.getConnection()
  .then(conn => {
    console.log('✅ MySQL connection successful');
    conn.release();
    process.exit(0);
  })
  .catch(err => {
    console.log('❌ MySQL connection failed:', err.message);
    console.log('Please ensure MySQL is running');
    process.exit(1);
  });
" 2>/dev/null

if [ $? -ne 0 ]; then
    echo
    echo "WARNING: MySQL connection failed"
    echo "Please ensure MySQL is running and database 'FINALS' exists"
    echo
fi

echo "Starting backend server..."
echo "Server will be available at: http://localhost:3001"
echo "Health check: http://localhost:3001/api/health"
echo
echo "Press Ctrl+C to stop the server"
echo "========================================"
echo

# Start the server
npm start
