<?php
/**
 * Analyze Error Log
 * Read and analyze PHP error logs for DocumentRetrieval issues
 */

echo "<h1>🔍 Error Log Analysis</h1>";

// Try different possible error log locations
$logPaths = [
    'C:\xampp\apache\logs\error.log',
    'C:\xampp\php\logs\php_error_log',
    '/var/log/apache2/error.log',
    '/var/log/php_errors.log',
    __DIR__ . '/../logs/error.log'
];

echo "<h2>1. Finding Error Log</h2>";
$foundLog = null;
foreach ($logPaths as $path) {
    echo "<p><strong>Checking:</strong> $path ";
    if (file_exists($path)) {
        echo "<span style='color: green;'>✓ Found</span>";
        $foundLog = $path;
        break;
    } else {
        echo "<span style='color: red;'>✗ Not found</span>";
    }
    echo "</p>";
}

if (!$foundLog) {
    echo "<p style='color: red;'><strong>❌ No error log found at standard locations</strong></p>";
    echo "<p>Please check your php.ini for error_log setting</p>";
    echo "<p>Or manually provide the log path</p>";
    
    echo "<h3>Manual Log Upload</h3>";
    echo "<p>If you have the error.log file, you can:</p>";
    echo "<ol>";
    echo "<li>Copy and paste the content here</li>";
    echo "<li>Upload the file to the server</li>";
    echo "<li>Check XAMPP control panel for log location</li>";
    echo "</ol>";
    exit;
}

echo "<h2>2. Reading Error Log</h2>";
echo "<p><strong>Log Path:</strong> $foundLog</p>";

// Read the last 50 lines of error log
$lines = file($foundLog, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
$recentLines = array_slice($lines, -50);

echo "<h3>Recent Error Log Entries:</h3>";
echo "<div style='background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
echo "<pre style='max-height: 400px; overflow-y: scroll; white-space: pre-wrap;'>";
foreach ($recentLines as $line) {
    echo htmlspecialchars($line) . "\n";
}
echo "</pre>";
echo "</div>";

// Filter for DocumentRetrieval entries
echo "<h3>DocumentRetrieval Related Entries:</h3>";
$documentRetrievalLines = array_filter($recentLines, function($line) {
    return strpos($line, 'DocumentRetrieval') !== false;
});

if (!empty($documentRetrievalLines)) {
    echo "<div style='background: #fff3cd; padding: 15px; margin: 10px 0; border-radius: 8px; border-left: 4px solid #ffc107;'>";
    echo "<h4 style='color: #856404;'>🔍 DocumentRetrieval Logs:</h4>";
    echo "<pre style='max-height: 300px; overflow-y: scroll; white-space: pre-wrap;'>";
    foreach ($documentRetrievalLines as $line) {
        echo htmlspecialchars($line) . "\n";
    }
    echo "</pre>";
    echo "</div>";
} else {
    echo "<p style='color: orange;'><strong>⚠ No DocumentRetrieval entries found</strong></p>";
    echo "<p>This means either:</p>";
    echo "<ul>";
    echo "<li>DocumentRetrieval is not being called</li>";
    echo "<li>Error logging is disabled</li>";
    echo "<li>Logs are being written elsewhere</li>";
    echo "</ul>";
}

// Filter for IPFS related entries
echo "<h3>IPFS Related Entries:</h3>";
$ipfsLines = array_filter($recentLines, function($line) {
    return strpos($line, 'IPFS') !== false || strpos($line, 'curl') !== false;
});

if (!empty($ipfsLines)) {
    echo "<div style='background: #d1ecf1; padding: 15px; margin: 10px 0; border-radius: 8px; border-left: 4px solid #17a2b8;'>";
    echo "<h4 style='color: #0c5460;'>🌐 IPFS/CURL Logs:</h4>";
    echo "<pre style='max-height: 300px; overflow-y: scroll; white-space: pre-wrap;'>";
    foreach ($ipfsLines as $line) {
        echo htmlspecialchars($line) . "\n";
    }
    echo "</pre>";
    echo "</div>";
} else {
    echo "<p style='color: blue;'><strong>ℹ No IPFS/CURL entries found</strong></p>";
}

// Filter for database errors
echo "<h3>Database Related Entries:</h3>";
$dbLines = array_filter($recentLines, function($line) {
    return strpos($line, 'SQL') !== false || strpos($line, 'PDO') !== false || strpos($line, 'database') !== false;
});

if (!empty($dbLines)) {
    echo "<div style='background: #f8d7da; padding: 15px; margin: 10px 0; border-radius: 8px; border-left: 4px solid #dc3545;'>";
    echo "<h4 style='color: #721c24;'>🗄 Database Logs:</h4>";
    echo "<pre style='max-height: 300px; overflow-y: scroll; white-space: pre-wrap;'>";
    foreach ($dbLines as $line) {
        echo htmlspecialchars($line) . "\n";
    }
    echo "</pre>";
    echo "</div>";
} else {
    echo "<p style='color: green;'><strong>✅ No database errors found</strong></p>";
}

echo "<h2>3. Analysis Summary</h2>";
echo "<div style='background: #e8f5e8; padding: 20px; margin: 20px 0; border-radius: 8px;'>";
echo "<h3 style='color: white;'>📊 What to Look For:</h3>";
echo "<ul style='color: white;'>";
echo "<li><strong>DocumentRetrieval:</strong> Should show getDocumentInfo calls and results</li>";
echo "<li><strong>Database:</strong> SQL errors or connection issues</li>";
echo "<li><strong>IPFS/CURL:</strong> Gateway connection failures</li>";
echo "<li><strong>File System:</strong> Permission or path issues</li>";
echo "</ul>";
echo "</div>";

echo "<h2>4. Manual Log Analysis</h2>";
echo "<p>If you can see the error.log content, look for:</p>";
echo "<table border='1' style='border-collapse: collapse; margin: 10px;'>";
echo "<tr><th style='background: #f0f0f0; padding: 10px;'>Pattern</th><th style='background: #f0f0f0; padding: 10px;'>What it Means</th></tr>";
echo "<tr><td style='padding: 10px;'><code>DocumentRetrieval: getDocumentInfo called</code></td><td style='padding: 10px;'>Service is being called correctly</td></tr>";
echo "<tr><td style='padding: 10px;'><code>DocumentRetrieval: Query result=null</code></td><td style='padding: 10px;'>Database query returned no results</td></tr>";
echo "<tr><td style='padding: 10px;'><code>SQLSTATE</code></td><td style='padding: 10px;'>Database error</td></tr>";
echo "<tr><td style='padding: 10px;'><code>curl error</code></td><td style='padding: 10px;'>IPFS gateway connection issue</td></tr>";
echo "<tr><td style='padding: 10px;'><code>file_get_contents</code></td><td style='padding: 10px;'>Local file access issue</td></tr>";
echo "</table>";

echo "<h2>5. Next Steps</h2>";
echo "<ol>";
echo "<li><strong>If DocumentRetrieval logs show 'result=null':</strong> Database query issue</li>";
echo "<li><strong>If no DocumentRetrieval logs:</strong> Service not being called</li>";
echo "<li><strong>If curl errors:</strong> IPFS gateway connectivity issue</li>";
echo "<li><strong>If file access errors:</strong> Permission or path issues</li>";
echo "</ol>";

?>
