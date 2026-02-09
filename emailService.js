// ==================== EMAIL SERVICE MODULE ====================
const nodemailer = require("nodemailer");
const crypto = require('crypto');

// Create reusable transporter object using Gmail SMTP
const createTransporter = () => {
  // Use app password from environment variable
  // Make sure SMTP_USER is the full Gmail address and SMTP_PASS is the 16-digit app password
  const smtpUser = process.env.SMTP_USER;
  const smtpPass = process.env.SMTP_PASS;

  // Validate that credentials are provided and not placeholder values
  if (!smtpUser || !smtpPass ||
    smtpUser === "your-email@gmail.com" ||
    smtpPass === "your-app-password" ||
    smtpUser.trim() === "" ||
    smtpPass.trim() === "") {
    const error = new Error('SMTP credentials not configured. Please set SMTP_USER and SMTP_PASS in .env file.\n' +
      '   SMTP_USER should be your full Gmail address (e.g., yourname@gmail.com)\n' +
      '   SMTP_PASS should be your 16-digit Gmail App Password\n' +
      '   To get a Gmail App Password:\n' +
      '   1. Go to https://myaccount.google.com/apppasswords\n' +
      '   2. Sign in with your Gmail account\n' +
      '   3. Select "Mail" and "Other (Custom name)"\n' +
      '   4. Enter "CICS App" as the name\n' +
      '   5. Click "Generate" and copy the 16-digit password\n' +
      '   6. Add it to your .env file as SMTP_PASS');
    console.error('⚠️', error.message);
    throw error;
  }

  return nodemailer.createTransport({
    host: process.env.SMTP_HOST || "smtp.gmail.com",
    port: parseInt(process.env.SMTP_PORT || "587"),
    secure: false, // true for port 465, false for other ports
    auth: {
      user: smtpUser,
      pass: smtpPass, // Gmail App Password (16-digit code from Google Account settings)
    },
    tls: {
      rejectUnauthorized: false
    }
  });
};

// Generate verification token
function generateVerificationToken() {
  return crypto.randomBytes(32).toString('hex');
}

// Send verification email
// baseUrl should point to the frontend (where verify-email.html is served).
// By default this is the same Express server (port 3001 serving ../frontend).
async function sendVerificationEmail(email, firstname, verificationToken, baseUrl = 'http://localhost:3001') {
  try {
    const transporter = createTransporter();

    // Send users to the friendly verification page instead of the raw JSON API.
    // Example: http://localhost:3001/verify-email.html?token=...
    const verificationLink = `${baseUrl}/verify-email.html?token=${verificationToken}`;

    const mailOptions = {
      from: `"CICS Document Integrity System" <${process.env.SMTP_USER || "your-email@gmail.com"}>`,
      to: email,
      subject: "Verify Your Email - CICS Document Integrity System",
      text: `Hello ${firstname},\n\nThank you for registering with CICS Document Integrity System.\n\nPlease verify your email address by clicking the following link:\n${verificationLink}\n\nThis link will expire in 24 hours.\n\nIf you did not create this account, please ignore this email.\n\nBest regards,\nCICS Team`,
      html: `
        <!DOCTYPE html>
        <html>
        <head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"></head>
        <body style="margin:0;padding:0;font-family:Arial,sans-serif;background:#f9fafb;">
        <div style="max-width:600px;margin:0 auto;">
          <div style="text-align:center;padding:30px 20px;background:linear-gradient(135deg,#1e40af,#2563eb);border-radius:12px 12px 0 0;">
            <h1 style="color:white;margin:0;font-size:28px;">Welcome to VerifyChain!</h1>
          </div>
          <div style="background:#ffffff;padding:40px 30px;border:1px solid #e5e7eb;border-top:none;">
            <h2 style="color:#1f2937;margin-top:0;">Hello ${firstname},</h2>
            <p style="color:#4b5563;line-height:1.6;">Thank you for registering with VerifyChain - your secure document verification system powered by blockchain technology.</p>
            <div style="text-align:center;margin:30px 0;">
              <a href="${verificationLink}" style="display:inline-block;padding:16px 40px;background:linear-gradient(135deg,#10b981,#059669);color:white;text-decoration:none;border-radius:8px;font-weight:bold;font-size:16px;box-shadow:0 4px 12px rgba(16,185,129,0.3);">Verify Your Email Address</a>
            </div>
            <div style="background:#f3f4f6;border-left:4px solid #3b82f6;padding:15px;margin:20px 0;border-radius:4px;">
              <p style="margin:0;color:#1f2937;font-weight:600;">&#9432; What happens next?</p>
              <p style="margin:10px 0 0;color:#4b5563;font-size:14px;">After verification, you'll be able to access your secure documents, view blockchain-verified records, and manage your academic information.</p>
            </div>
            <div style="background:#fef3c7;border-left:4px solid #f59e0b;padding:15px;margin:20px 0;border-radius:4px;">
              <p style="margin:0;color:#92400e;font-weight:600;">&#128274; Security Notice</p>
              <p style="margin:10px 0 0;color:#78350f;font-size:14px;">This link expires in 24 hours. If you didn't create this account, please ignore this email.</p>
            </div>
          </div>
          <div style="background:#f9fafb;padding:20px;text-align:center;border:1px solid #e5e7eb;border-top:none;border-radius:0 0 12px 12px;">
            <p style="color:#6b7280;font-size:12px;margin:0;">&copy; ${new Date().getFullYear()} VerifyChain. All rights reserved.</p>
            <p style="color:#9ca3af;font-size:11px;margin:10px 0 0;">Secure Document Verification with Blockchain Technology</p>
          </div>
        </div>
        </body>
        </html>
      `,
    };

    const info = await transporter.sendMail(mailOptions);
    console.log("Verification email sent: %s", info.messageId);
    return { success: true, messageId: info.messageId };
  } catch (error) {
    console.error("Error sending verification email:", error);

    // Provide helpful error messages for common authentication issues
    if (error.code === 'EAUTH' || error.responseCode === 535) {
      const helpfulError = new Error(
        'Gmail authentication failed. Please check:\n' +
        '1. SMTP_USER is your full Gmail address (e.g., yourname@gmail.com)\n' +
        '2. SMTP_PASS is a valid 16-digit Gmail App Password (not your regular password)\n' +
        '3. 2-Step Verification is enabled on your Google account\n' +
        '4. You have generated an App Password at https://myaccount.google.com/apppasswords\n' +
        '5. The App Password was copied correctly (no spaces)\n' +
        '\nOriginal error: ' + error.message
      );
      helpfulError.code = error.code;
      helpfulError.responseCode = error.responseCode;
      throw helpfulError;
    }

    throw error;
  }
}

// Send password reset email (for future use)
async function sendPasswordResetEmail(email, firstname, resetToken, baseUrl = 'http://localhost:3001') {
  try {
    const transporter = createTransporter();

    const resetLink = `${baseUrl}/api/auth/reset-password?token=${resetToken}`;

    const mailOptions = {
      from: `"CICS Document Integrity System" <${process.env.SMTP_USER || "your-email@gmail.com"}>`,
      to: email,
      subject: "Reset Your Password - CICS Document Integrity System",
      text: `Hello ${firstname},\n\nYou requested to reset your password.\n\nPlease click the following link to reset your password:\n${resetLink}\n\nThis link will expire in 1 hour.\n\nIf you did not request this, please ignore this email.\n\nBest regards,\nCICS Team`,
      html: `
        <!DOCTYPE html>
        <html>
        <head>
          <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background-color: #f44336; color: white; padding: 20px; text-align: center; border-radius: 5px 5px 0 0; }
            .content { background-color: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
            .button { display: inline-block; padding: 12px 30px; background-color: #f44336; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            .warning { color: #ff9800; font-weight: bold; }
          </style>
        </head>
        <body>
          <div class="container">
            <div class="header">
              <h2>Password Reset Request</h2>
            </div>
            <div class="content">
              <h3>Hello ${firstname},</h3>
              <p>You requested to reset your password for your CICS Document Integrity System account.</p>
              <p>Click the button below to reset your password:</p>
              <div style="text-align: center;">
                <a href="${resetLink}" class="button">Reset Password</a>
              </div>
              <p>Or copy and paste this link into your browser:</p>
              <p style="word-break: break-all; color: #f44336;">${resetLink}</p>
              <p class="warning">⚠️ This link will expire in 1 hour.</p>
              <p>If you did not request this password reset, please ignore this email and your password will remain unchanged.</p>
            </div>
            <div class="footer">
              <p>This is an automated message. Please do not reply to this email.</p>
              <p>&copy; ${new Date().getFullYear()} CICS Document Integrity System. All rights reserved.</p>
            </div>
          </div>
        </body>
        </html>
      `,
    };

    const info = await transporter.sendMail(mailOptions);
    console.log("Password reset email sent: %s", info.messageId);
    return { success: true, messageId: info.messageId };
  } catch (error) {
    console.error("Error sending password reset email:", error);

    // Provide helpful error messages for common authentication issues
    if (error.code === 'EAUTH' || error.responseCode === 535) {
      const helpfulError = new Error(
        'Gmail authentication failed. Please check:\n' +
        '1. SMTP_USER is your full Gmail address (e.g., yourname@gmail.com)\n' +
        '2. SMTP_PASS is a valid 16-digit Gmail App Password (not your regular password)\n' +
        '3. 2-Step Verification is enabled on your Google account\n' +
        '4. You have generated an App Password at https://myaccount.google.com/apppasswords\n' +
        '5. The App Password was copied correctly (no spaces)\n' +
        '\nOriginal error: ' + error.message
      );
      helpfulError.code = error.code;
      helpfulError.responseCode = error.responseCode;
      throw helpfulError;
    }

    throw error;
  }
}

module.exports = {
  sendVerificationEmail,
  sendPasswordResetEmail,
  generateVerificationToken,
  createTransporter
};

