<?php
/**
 * Check Document ID 4 Status
 * Detailed analysis of document ID 4 and its queue status
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/LocalFileStorage.php';

// Start session to check authentication
startSecureSession();

// Check if user is logged in as admin
if (!isLoggedIn('admin')) {
    die('Unauthorized. Please log in as admin.');
}

$pdo = getDBConnection();
$localStorage = new LocalFileStorage();
$results = [
    'document' => null,
    'queue_items' => [],
    'local_file_exists' => false,
    'recommendations' => []
];

try {
    // Get document 4
    $stmt = $pdo->prepare('SELECT * FROM documents WHERE id = 4');
    $stmt->execute();
    $results['document'] = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($results['document']) {
        // Check if local file exists
        if (!empty($results['document']['local_file_path'])) {
            $results['local_file_exists'] = $localStorage->localFileExists($results['document']['local_file_path']);
        }
        
        // Check upload queue for this document
        $stmt = $pdo->prepare('SELECT * FROM upload_queue WHERE document_id = 4 OR sha256_hash = ?');
        $stmt->execute([$results['document']['sha256_hash']]);
        $results['queue_items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Generate recommendations
        if (empty($results['document']['ipfs_hash']) && empty($results['document']['blockchain_tx_hash'])) {
            if (empty($results['queue_items'])) {
                $results['recommendations'][] = 'Document is not synced and not in queue. Consider adding it to the queue for sync.';
            } else {
                $results['recommendations'][] = 'Document is in queue. Process the queue when online to sync to IPFS/blockchain.';
            }
        }
        
        if (!$results['local_file_exists'] && empty($results['document']['local_file_path'])) {
            $results['recommendations'][] = 'Document has no local file path. This is expected for documents uploaded before offline support was added.';
        }
    }
    
    // Check sync logs for document 4
    $stmt = $pdo->prepare('SELECT * FROM sync_logs WHERE document_id = 4 ORDER BY created_at DESC');
    $stmt->execute();
    $results['sync_logs'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (Exception $e) {
    $results['error'] = $e->getMessage();
    error_log('Check document 4 error: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Document ID 4 - Admin</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }
        .info {
            background: #d1ecf1;
            color: #0c5460;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }
        .warning {
            background: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 4px;
            margin: 15px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #007bff;
            color: white;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-success { background: #28a745; color: white; }
        .badge-danger { background: #dc3545; color: white; }
        .badge-warning { background: #ffc107; color: #333; }
        .badge-info { background: #17a2b8; color: white; }
        .section {
            margin: 30px 0;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Document ID 4 Analysis</h1>
        
        <?php if (isset($results['error'])): ?>
            <div class="error">
                <strong>Error:</strong> <?php echo htmlspecialchars($results['error']); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($results['document']): ?>
            <div class="section">
                <h2>Document Information</h2>
                <table>
                    <tr>
                        <th>Property</th>
                        <th>Value</th>
                    </tr>
                    <tr>
                        <td><strong>ID</strong></td>
                        <td><?php echo htmlspecialchars($results['document']['id']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Document Control ID</strong></td>
                        <td><?php echo htmlspecialchars($results['document']['document_control_id']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Document Name</strong></td>
                        <td><?php echo htmlspecialchars($results['document']['document_name']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>File Name</strong></td>
                        <td><?php echo htmlspecialchars($results['document']['file_name']); ?></td>
                    </tr>
                    <tr>
                        <td><strong>File Size</strong></td>
                        <td><?php echo number_format($results['document']['file_size']); ?> bytes</td>
                    </tr>
                    <tr>
                        <td><strong>SHA-256 Hash</strong></td>
                        <td><code><?php echo htmlspecialchars($results['document']['sha256_hash']); ?></code></td>
                    </tr>
                    <tr>
                        <td><strong>IPFS Hash</strong></td>
                        <td>
                            <?php if (!empty($results['document']['ipfs_hash'])): ?>
                                <code><?php echo htmlspecialchars($results['document']['ipfs_hash']); ?></code>
                            <?php else: ?>
                                <span class="badge badge-danger">Not Set</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Blockchain TX Hash</strong></td>
                        <td>
                            <?php if (!empty($results['document']['blockchain_tx_hash'])): ?>
                                <code><?php echo htmlspecialchars($results['document']['blockchain_tx_hash']); ?></code>
                            <?php else: ?>
                                <span class="badge badge-danger">Not Set</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>IPFS Synced</strong></td>
                        <td>
                            <?php if ($results['document']['ipfs_synced']): ?>
                                <span class="badge badge-success">Yes</span>
                            <?php else: ?>
                                <span class="badge badge-danger">No</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Blockchain Synced</strong></td>
                        <td>
                            <?php if ($results['document']['blockchain_synced']): ?>
                                <span class="badge badge-success">Yes</span>
                            <?php else: ?>
                                <span class="badge badge-danger">No</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Local File Path</strong></td>
                        <td>
                            <?php if (!empty($results['document']['local_file_path'])): ?>
                                <code><?php echo htmlspecialchars($results['document']['local_file_path']); ?></code>
                                <?php if ($results['local_file_exists']): ?>
                                    <span class="badge badge-success">File Exists</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">File Not Found</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-warning">Not Set</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td><strong>Upload Date</strong></td>
                        <td><?php echo htmlspecialchars($results['document']['upload_date']); ?></td>
                    </tr>
                </table>
            </div>
            
            <?php if (!empty($results['queue_items'])): ?>
                <div class="section">
                    <h2>Upload Queue Items</h2>
                    <table>
                        <tr>
                            <th>Queue ID</th>
                            <th>Status</th>
                            <th>Retry Count</th>
                            <th>Created At</th>
                            <th>Last Retry</th>
                            <th>Error Message</th>
                        </tr>
                        <?php foreach ($results['queue_items'] as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['id']); ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $item['status'] === 'completed' ? 'success' : 
                                            ($item['status'] === 'failed' ? 'danger' : 'warning'); 
                                    ?>">
                                        <?php echo htmlspecialchars($item['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($item['retry_count']); ?> / <?php echo htmlspecialchars($item['max_retries']); ?></td>
                                <td><?php echo htmlspecialchars($item['created_at']); ?></td>
                                <td><?php echo htmlspecialchars($item['last_retry_at'] ?? 'Never'); ?></td>
                                <td><?php echo htmlspecialchars($item['error_message'] ?? 'None'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php else: ?>
                <div class="info">
                    <strong>No queue items found</strong> - This document is not in the upload queue.
                </div>
            <?php endif; ?>
            
            <?php if (!empty($results['sync_logs'])): ?>
                <div class="section">
                    <h2>Sync Logs</h2>
                    <table>
                        <tr>
                            <th>ID</th>
                            <th>Sync Type</th>
                            <th>Status</th>
                            <th>Attempt</th>
                            <th>Error Message</th>
                            <th>Created At</th>
                        </tr>
                        <?php foreach ($results['sync_logs'] as $log): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($log['id']); ?></td>
                                <td><?php echo htmlspecialchars($log['sync_type']); ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $log['status'] === 'success' ? 'success' : 
                                            ($log['status'] === 'failed' ? 'danger' : 'warning'); 
                                    ?>">
                                        <?php echo htmlspecialchars($log['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($log['attempt_number']); ?></td>
                                <td><?php echo htmlspecialchars($log['error_message'] ?? 'None'); ?></td>
                                <td><?php echo htmlspecialchars($log['created_at']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($results['recommendations'])): ?>
                <div class="warning">
                    <h2>Recommendations</h2>
                    <ul>
                        <?php foreach ($results['recommendations'] as $rec): ?>
                            <li><?php echo htmlspecialchars($rec); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="error">
                <strong>Document ID 4 not found</strong> in the database.
            </div>
        <?php endif; ?>
        
        <div style="margin-top: 30px;">
            <a href="dashboard.php" style="padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 4px;">← Back to Dashboard</a>
            <a href="fix-sync-status.php" style="padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 4px; margin-left: 10px;">Fix Sync Status</a>
            <a href="test-offline-upload.php" style="padding: 10px 20px; background: #17a2b8; color: white; text-decoration: none; border-radius: 4px; margin-left: 10px;">Test Offline Upload</a>
        </div>
    </div>
</body>
</html>



