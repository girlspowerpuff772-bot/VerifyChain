# Backend Server Setup Guide

This guide will help you set up and run the backend Node.js server for the CICS Document Verification System.

## Prerequisites

### 1. Node.js Installation
- **Required Version**: Node.js 16.x or higher
- **Download**: [https://nodejs.org/](https://nodejs.org/)
- **Verification**: Open terminal/command prompt and run:
  ```bash
  node --version
  npm --version
  ```

### 2. MySQL/XAMPP
- Ensure MySQL/XAMPP is running
- Database `FINALS` must exist
- Default connection: `localhost:3306` with user `root`

## Installation Steps

### 1. Navigate to Backend Directory
```bash
cd backend
```

### 2. Install Dependencies
```bash
npm install
```

### 3. Environment Configuration
Copy the example environment file and configure it:
```bash
copy .env.example .env
```

Edit `.env` file with your configuration:
```env
# Server Configuration
PORT=3001
HOST=0.0.0.0

# Database Configuration
DB_HOST=localhost
DB_USER=root
DB_PASSWORD=
DB_NAME=FINALS

# Blockchain Configuration (Sepolia Testnet)
PRIVATE_KEY=your_private_key_here
CONTRACT_ADDRESS=your_contract_address_here
SEPOLIA_RPC_URL=https://sepolia.infura.io/v3/your_infura_key

# IPFS/Pinata Configuration
PINATA_API_KEY=your_pinata_api_key
PINATA_SECRET_KEY=your_pinata_secret_key

# Email Configuration (Optional)
EMAIL_HOST=smtp.gmail.com
EMAIL_PORT=587
EMAIL_USER=your_email@gmail.com
EMAIL_PASS=your_app_password

# CORS Configuration
ALLOWED_ORIGINS=http://localhost:3001,http://127.0.0.1:3001

# Base URL for email verification
BASE_URL=http://localhost:3001
```

## Running the Server

### Method 1: Using npm scripts
```bash
npm start
```

### Method 2: Direct node execution
```bash
node server.js
```

### Method 3: Using startup scripts
- **Windows**: Double-click `start.bat` or run `start.bat`
- **Linux/Mac**: Run `./start.sh` or `bash start.sh`

## Server Access

Once running, the server will be available at:
- **Main Server**: http://localhost:3001
- **Health Check**: http://localhost:3001/api/health
- **Frontend**: http://localhost:3001/home.html

## API Endpoints

### Authentication
- `POST /api/auth/signup` - User registration
- `POST /api/auth/login` - User login
- `GET /api/auth/verify-email` - Email verification

### Document Management
- `POST /api/upload` - Upload document
- `POST /api/ipfs/upload` - Upload to IPFS only
- `POST /api/blockchain/upload` - Upload to blockchain

### Verification
- `GET /api/verify/:documentId` - Verify document
- `GET /api/blockchain/document/:controlId/hash` - Get blockchain hash

### System
- `GET /api/health` - Health check endpoint

## Troubleshooting

### Common Errors and Solutions

#### 1. Port Already in Use
**Error**: `Error: listen EADDRINUSE :::3001`
**Solution**: 
- Find process using port: `netstat -ano | findstr :3001` (Windows) or `lsof -i :3001` (Linux/Mac)
- Kill process: `taskkill /PID <PID> /F` (Windows) or `kill -9 <PID>` (Linux/Mac)
- Or change port in `.env` file

#### 2. MySQL Connection Failed
**Error**: `ER_ACCESS_DENIED_ERROR` or `ECONNREFUSED`
**Solution**:
- Ensure XAMPP/MySQL is running
- Check database credentials in `.env`
- Verify database `FINALS` exists
- Check MySQL port (default: 3306)

#### 3. Missing Dependencies
**Error**: `MODULE_NOT_FOUND`
**Solution**:
```bash
npm install
```
If issues persist:
```bash
rm -rf node_modules package-lock.json
npm install
```

#### 4. Blockchain Connection Issues
**Error**: Contract or provider not initialized
**Solution**:
- Verify `PRIVATE_KEY` in `.env`
- Check `CONTRACT_ADDRESS` is correct
- Ensure `SEPOLIA_RPC_URL` is valid
- Check internet connection for Sepolia testnet access

#### 5. IPFS/Pinata Upload Failures
**Error**: IPFS upload failed
**Solution**:
- Verify `PINATA_API_KEY` and `PINATA_SECRET_KEY`
- Check Pinata service status
- Ensure file size is within limits

#### 6. Email Service Issues
**Error**: Email verification failed
**Solution**:
- Check email configuration in `.env`
- For Gmail, use App Password (not regular password)
- Verify SMTP settings

### Debug Mode
Enable debug logging by setting:
```env
DEBUG=*
```

### Log Files
- Server logs: Console output
- Error logs: Console error output
- Database logs: MySQL error logs

## Running as Background Service

### Using PM2 (Recommended)

1. Install PM2 globally:
```bash
npm install -g pm2
```

2. Start server with PM2:
```bash
npm run pm2:start
```

3. Monitor PM2 processes:
```bash
pm2 list
pm2 logs
pm2 monit
```

4. Stop server:
```bash
npm run pm2:stop
```

### PM2 Configuration
The `ecosystem.config.js` file contains PM2 settings:
- Auto-restart on failure
- Cluster mode for performance
- Log file management
- Environment-specific configurations

## Development

### Adding New Dependencies
```bash
npm install <package-name>
npm install <package-name> --save-dev  # for dev dependencies
```

### Environment Variables
All configuration is managed through `.env` file. Never commit `.env` to version control.

### Database Migrations
Run database setup scripts:
```bash
node setup_database.js
```

## Security Considerations

1. **Environment Variables**: Never expose `.env` files
2. **Database**: Use strong passwords and limit access
3. **API Keys**: Rotate keys regularly
4. **CORS**: Configure allowed origins properly
5. **Rate Limiting**: Consider implementing rate limiting for production

## Performance Optimization

1. **Database**: Use connection pooling (already configured)
2. **Static Files**: Served efficiently by Express
3. **Blockchain**: Batch transactions when possible
4. **IPFS**: Use multiple gateways for redundancy

## Support

For issues:
1. Check the troubleshooting section above
2. Review server logs for error details
3. Test with the health check endpoint
4. Verify all environment variables are set correctly
