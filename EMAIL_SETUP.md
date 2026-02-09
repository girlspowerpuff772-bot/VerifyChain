# Email Configuration Guide

## Gmail SMTP Setup

This application uses Gmail SMTP to send verification emails. You **MUST** use a Gmail App Password, not your regular Gmail password.

### Step 1: Enable 2-Step Verification

1. Go to your [Google Account Security Settings](https://myaccount.google.com/security)
2. Enable 2-Step Verification if not already enabled
3. This is required to generate App Passwords

### Step 2: Generate Gmail App Password

1. Go to [App Passwords](https://myaccount.google.com/apppasswords)
2. Sign in with your Gmail account
3. Select **"Mail"** as the app
4. Select **"Other (Custom name)"** as the device
5. Enter **"CICS App"** (or any name you prefer)
6. Click **"Generate"**
7. Copy the 16-digit password (it will look like: `abcd efgh ijkl mnop`)
8. **Remove all spaces** - use it as one continuous string

### Step 3: Configure .env File

Create or update the `.env` file in the `backend` directory with the following:

```env
# Email Configuration
SMTP_USER=yourname@gmail.com
SMTP_PASS=abcdefghijklmnop
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
```

**Important Notes:**
- `SMTP_USER` should be your **full Gmail address** (e.g., `yourname@gmail.com`)
- `SMTP_PASS` should be the **16-digit App Password** (no spaces, no dashes)
- Do NOT use your regular Gmail password - it will not work

### Step 4: Restart the Server

After updating the `.env` file, restart your Node.js server:

```bash
# Stop the server (Ctrl+C)
# Then restart it
npm start
# or
node server.js
```

### Troubleshooting

#### Error: "535-5.7.8 Username and Password not accepted"

This error means your credentials are incorrect. Check:

1. ✅ `SMTP_USER` is your full Gmail address (e.g., `yourname@gmail.com`)
2. ✅ `SMTP_PASS` is a valid 16-digit App Password (not your regular password)
3. ✅ 2-Step Verification is enabled on your Google account
4. ✅ You generated an App Password at https://myaccount.google.com/apppasswords
5. ✅ The App Password was copied correctly (no spaces, no extra characters)
6. ✅ The `.env` file is in the `backend` directory
7. ✅ You restarted the server after updating `.env`

#### Error: "SMTP credentials not configured"

This means the `.env` file is missing or the variables are not set. Make sure:

1. The `.env` file exists in the `backend` directory
2. The file contains `SMTP_USER` and `SMTP_PASS` variables
3. The values are not empty or placeholder values

### Complete .env Example

Here's a complete `.env` file template:

```env
# Database
DB_HOST=localhost
DB_USER=root
DB_PASSWORD=
DB_NAME=FINALS

# Server
PORT=3001
HOST=0.0.0.0
BASE_URL=http://localhost:3001

# Email (Gmail SMTP)
SMTP_USER=yourname@gmail.com
SMTP_PASS=abcdefghijklmnop
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587

# Blockchain (if using)
SEPOLIA_RPC_URL=https://sepolia.infura.io/v3/YOUR_PROJECT_ID
PRIVATE_KEY=your_wallet_private_key
CONTRACT_ADDRESS=0x0000000000000000000000000000000000000000

# IPFS/Pinata (if using)
PINATA_API_KEY=your_pinata_api_key
PINATA_SECRET_KEY=your_pinata_secret_key
```

### Alternative Email Providers

If you prefer not to use Gmail, you can use other SMTP providers. Update the SMTP settings accordingly:

- **Outlook/Hotmail**: `smtp-mail.outlook.com`, port `587`
- **Yahoo**: `smtp.mail.yahoo.com`, port `587`
- **Custom SMTP**: Use your provider's SMTP settings

Make sure to use the appropriate authentication credentials for your chosen provider.
