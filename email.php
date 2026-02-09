<?php

// Load environment variables from root .env file
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue; // Skip comments
        if (strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (!empty($key)) {
            putenv("$key=$value");
        }
    }
}

define('SMTP_HOST', getenv('SMTP_HOST') ?: 'smtp.gmail.com');
define('SMTP_PORT', getenv('SMTP_PORT') ?: 587);
define('SMTP_USER', getenv('SMTP_USER') ?: '');
define('SMTP_PASS', getenv('SMTP_PASS') ?: '');
define('MAIL_FROM_EMAIL', getenv('MAIL_FROM_EMAIL') ?: SMTP_USER);
define('MAIL_FROM_NAME', getenv('MAIL_FROM_NAME') ?: 'CICS Document Verification');
define('VERIFICATION_TOKEN_EXPIRY', 24); // hours

/**
 * SimpleSMTP - Pure PHP SMTP Client with STARTTLS support for Gmail
 * Handles email sending via SMTP protocol without external dependencies
 */
class SimpleSMTP {
    private $connection;
    private $host;
    private $port;
    private $username;
    private $password;
    private $debug = false;
    
    public function __construct($host, $port, $username, $password, $debug = false) {
        $this->host = $host;
        $this->port = $port;
        $this->username = $username;
        $this->password = $password;
        $this->debug = $debug;
    }
    
    /**
     * Connect to SMTP server and upgrade to TLS
     */
    public function connect() {
        $this->connection = @fsockopen($this->host, $this->port, $errno, $errstr, 10);
        
        if (!$this->connection) {
            throw new Exception("Failed to connect to {$this->host}:{$this->port} - {$errstr}");
        }
        
        // Read initial server response
        $response = $this->getResponse();
        if (strpos($response, '220') === false) {
            throw new Exception("Invalid SMTP server response: {$response}");
        }
        
        // Send EHLO
        $this->sendCommand("EHLO localhost");
        $response = $this->getResponse();
        
        // Upgrade connection to TLS (STARTTLS)
        $this->sendCommand("STARTTLS");
        $response = $this->getResponse();
        
        if (strpos($response, '220') === false) {
            throw new Exception("Server does not support STARTTLS: {$response}");
        }
        
        // Enable crypto on the existing stream
        if (!stream_socket_enable_crypto($this->connection, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT)) {
            throw new Exception("Failed to establish TLS encryption");
        }
        
        // Send EHLO again after TLS
        $this->sendCommand("EHLO localhost");
        $response = $this->getResponse();
    }
    
    /**
     * Authenticate with SMTP server
     */
    public function authenticate() {
        // Send AUTH LOGIN
        $this->sendCommand("AUTH LOGIN");
        $response = $this->getResponse();
        
        if (strpos($response, '334') === false) {
            throw new Exception("AUTH LOGIN not supported: {$response}");
        }
        
        // Send username (base64 encoded)
        $this->sendCommand(base64_encode($this->username));
        $response = $this->getResponse();
        
        if (strpos($response, '334') === false) {
            throw new Exception("Invalid response after username: {$response}");
        }
        
        // Send password (base64 encoded)
        $this->sendCommand(base64_encode($this->password));
        $response = $this->getResponse();
        
        if (strpos($response, '235') === false) {
            throw new Exception("Authentication failed: {$response}");
        }
    }
    
    /**
     * Send email via SMTP
     */
    public function sendEmail($from, $to, $subject, $body, $headers = '') {
        // MAIL FROM
        $this->sendCommand("MAIL FROM:<{$from}>");
        $response = $this->getResponse();
        if (strpos($response, '250') === false) {
            throw new Exception("MAIL FROM failed: {$response}");
        }
        
        // RCPT TO
        $this->sendCommand("RCPT TO:<{$to}>");
        $response = $this->getResponse();
        if (strpos($response, '250') === false) {
            throw new Exception("RCPT TO failed: {$response}");
        }
        
        // DATA
        $this->sendCommand("DATA");
        $response = $this->getResponse();
        if (strpos($response, '354') === false) {
            throw new Exception("DATA command failed: {$response}");
        }
        
        // Build the message
        $message = "To: {$to}\r\n";
        $message .= "Subject: {$subject}\r\n";
        $message .= $headers;
        $message .= "\r\n{$body}\r\n";
        
        // Send message
        $this->sendCommand($message . "\r\n.");
        $response = $this->getResponse();
        
        if (strpos($response, '250') === false) {
            throw new Exception("Failed to send message: {$response}");
        }
    }
    
    /**
     * Close SMTP connection
     */
    public function disconnect() {
        if ($this->connection) {
            $this->sendCommand("QUIT");
            fclose($this->connection);
        }
    }
    
    /**
     * Send SMTP command
     */
    private function sendCommand($command) {
        if (!$this->connection) {
            throw new Exception("Not connected to SMTP server");
        }
        
        fwrite($this->connection, $command . "\r\n");
        
        if ($this->debug) {
            error_log("SMTP CMD: {$command}");
        }
    }
    
    /**
     * Get SMTP server response (handles multi-line responses)
     */
    private function getResponse() {
        $response = '';
        do {
            $line = fgets($this->connection, 256);
            if ($line === false) {
                break;
            }
            $response .= $line;
            
            // Multi-line responses start with code-space (e.g., "250 ")
            // Single line or last line has code followed by space
            // Continue reading if line starts with "code-" (e.g., "250-")
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        } while (true);
        
        if ($this->debug) {
            error_log("SMTP RESPONSE: " . trim($response));
        }
        
        return $response;
    }
}

/**
 * Generate a unique verification token
 * @return string
 */
function generateVerificationToken() {
    return bin2hex(random_bytes(32));
}

?>
