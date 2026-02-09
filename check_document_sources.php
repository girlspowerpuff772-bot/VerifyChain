<?php
require_once 'includes/functions.php';
$pdo = getDBConnection();

echo "<h2>Document Sources for Student Viewing</h2>\n";

// Check documents table structure
echo "<h3>Documents Table Structure:</h3>\n";
$stmt = $pdo->prepare("DESCRIBE documents");
$stmt->execute();
$columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>\n";
echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>\n";
foreach ($columns as $col) {
    echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Null']}</td><td>{$col['Key']}</td></tr>\n";
}
echo "</table>\n";

// Check sample documents with their storage info
echo "<h3>Sample Documents Storage Info:</h3>\n";
$stmt = $pdo->prepare("
    SELECT id, document_name, file_type, local_file_path, ipfs_hash, availability, upload_date
    FROM documents 
    WHERE availability = 'public'
    ORDER BY upload_date DESC 
    LIMIT 10
");
$stmt->execute();
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($documents as $doc) {
    echo "<div style='border: 1px solid #ddd; padding: 10px; margin: 10px 0; background: #f9f9f9;'>\n";
    echo "<strong>ID:</strong> {$doc['id']}<br>\n";
    echo "<strong>Name:</strong> " . htmlspecialchars($doc['document_name']) . "<br>\n";
    echo "<strong>Type:</strong> {$doc['file_type']}<br>\n";
    echo "<strong>Availability:</strong> {$doc['availability']}<br>\n";
    echo "<strong>Local Path:</strong> " . ($doc['local_file_path'] ? htmlspecialchars($doc['local_file_path']) : '<em>None</em>') . "<br>\n";
    echo "<strong>IPFS Hash:</strong> " . ($doc['ipfs_hash'] ? substr($doc['ipfs_hash'], 0, 20) . '...' : '<em>None</em>') . "<br>\n";
    
    // Check if local file exists
    if ($doc['local_file_path']) {
        $fullPath = __DIR__ . '/' . $doc['local_file_path'];
        echo "<strong>Local File Exists:</strong> " . (file_exists($fullPath) ? '✅ Yes' : '❌ No') . "<br>\n";
        if (file_exists($fullPath)) {
            echo "<strong>File Size:</strong> " . number_format(filesize($fullPath)) . " bytes<br>\n";
        }
    }
    
    echo "<strong>Upload Date:</strong> {$doc['upload_date']}<br>\n";
    echo "</div>\n";
}

// Count documents by storage type
echo "<h3>Document Storage Summary:</h3>\n";
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        COUNT(CASE WHEN local_file_path IS NOT NULL AND local_file_path != '' THEN 1 END) as has_local,
        COUNT(CASE WHEN ipfs_hash IS NOT NULL AND ipfs_hash != '' THEN 1 END) as has_ipfs,
        COUNT(CASE WHEN local_file_path IS NOT NULL AND local_file_path != '' AND ipfs_hash IS NOT NULL AND ipfs_hash != '' THEN 1 END) as has_both,
        COUNT(CASE WHEN availability = 'public' THEN 1 END) as public_count,
        COUNT(CASE WHEN availability = 'private' THEN 1 END) as private_count
    FROM documents
");
$stmt->execute();
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<ul>\n";
echo "<li><strong>Total Student Documents:</strong> {$summary['total']}</li>\n";
echo "<li><strong>With Local Files:</strong> {$summary['has_local']}</li>\n";
echo "<li><strong>With IPFS Hash:</strong> {$summary['has_ipfs']}</li>\n";
echo "<li><strong>With Both Storage:</strong> {$summary['has_both']}</li>\n";
echo "<li><strong>Public:</strong> {$summary['public_count']}</li>\n";
echo "<li><strong>Private:</strong> {$summary['private_count']}</li>\n";
echo "</ul>\n";

// Check uploads directory structure
echo "<h3>Upload Directory Structure:</h3>\n";
$uploadsDir = __DIR__ . '/uploads';
if (is_dir($uploadsDir)) {
    echo "<strong>Uploads Directory:</strong> $uploadsDir<br>\n";
    echo "<strong>Directory Exists:</strong> ✅ Yes<br>\n";
    echo "<strong>Readable:</strong> " . (is_readable($uploadsDir) ? '✅ Yes' : '❌ No') . "<br>\n";
    
    // List subdirectories
    $items = scandir($uploadsDir);
    $dirs = array_filter($items, function($item) use ($uploadsDir) {
        return $item !== '.' && $item !== '..' && is_dir($uploadsDir . '/' . $item);
    });
    
    echo "<strong>Subdirectories:</strong> " . implode(', ', $dirs) . "<br>\n";
} else {
    echo "<strong>Uploads Directory:</strong> ❌ Does not exist<br>\n";
}
?>
