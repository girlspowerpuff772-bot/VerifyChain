@echo off
echo ========================================
echo CICS Backend Server Startup Script
echo ========================================
echo.

REM Check if Node.js is installed
node --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: Node.js is not installed or not in PATH
    echo Please install Node.js from https://nodejs.org/
    pause
    exit /b 1
)

echo Node.js version:
node --version
echo.

REM Check if npm is available
npm --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: npm is not available
    pause
    exit /b 1
)

echo npm version:
npm --version
echo.

REM Check if node_modules exists
if not exist "node_modules" (
    echo Installing dependencies...
    npm install
    if errorlevel 1 (
        echo ERROR: Failed to install dependencies
        pause
        exit /b 1
    )
    echo Dependencies installed successfully!
    echo.
)

REM Check if .env file exists
if not exist ".env" (
    echo WARNING: .env file not found
    echo Copying .env.example to .env...
    copy ".env.example" ".env" >nul 2>&1
    echo Please edit .env file with your configuration
    echo.
)

REM Check if MySQL/XAMPP is running (simple check)
echo Checking MySQL connection...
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
    console.log('Please ensure XAMPP/MySQL is running');
    process.exit(1);
  });
" 2>nul

if errorlevel 1 (
    echo.
    echo WARNING: MySQL connection failed
    echo Please ensure XAMPP/MySQL is running and database 'FINALS' exists
    echo.
)

echo Starting backend server...
echo Server will be available at: http://localhost:3001
echo Health check: http://localhost:3001/api/health
echo.
echo Press Ctrl+C to stop the server
echo ========================================
echo.

REM Start the server
npm start
