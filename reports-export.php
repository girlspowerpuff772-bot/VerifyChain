<?php
/**
 * Admin Reports Export - CSV download for Audit Log, Documents, Verifications, Transactions.
 * Requires admin login. GET: report=audit_logs|documents|verifications|transactions, format=csv, optional date_from, date_to.
 */

require_once __DIR__ . '/../includes/functions.php';
requireLogin('admin', url('login.php'));

$pdo = getDBConnection();
$report = $_GET['report'] ?? '';
$format = $_GET['format'] ?? 'csv';
$date_from = $_GET['date_from'] ?? '';
$date_to   = $_GET['date_to'] ?? '';

if ($format !== 'csv' || !in_array($report, ['audit_logs', 'documents', 'verifications', 'transactions', 'analytics'], true)) {
    header('Location: reports.php');
    exit;
}

$filename = 'verifychain_' . $report . '_' . date('Y-m-d_His') . '.csv';

if ($report === 'audit_logs') {
    $q = 'SELECT a.created_at AS "Date/Time", a.user_type AS "User Type", a.action AS "Action", a.description AS "Description", a.ip_address AS "IP"
        FROM audit_logs a WHERE 1=1';
    if ($date_from) $q .= ' AND a.created_at >= :date_from';
    if ($date_to)   $q .= ' AND a.created_at <= :date_to';
    $q .= ' ORDER BY a.created_at DESC';
    $st = $pdo->prepare($q);
    if ($date_from) $st->bindValue(':date_from', $date_from . ' 00:00:00');
    if ($date_to)   $st->bindValue(':date_to', $date_to . ' 23:59:59');
    $st->execute();
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
}

if ($report === 'documents') {
    $q = 'SELECT d.document_control_id AS "Control ID", d.document_name AS "Document Name", d.file_name AS "File Name",
        d.upload_date AS "Upload Date", d.availability AS "Availability", d.sha256_hash AS "SHA256", d.ipfs_hash AS "IPFS Hash", d.blockchain_tx_hash AS "Tx Hash"
        FROM documents d WHERE 1=1';
    if ($date_from) $q .= ' AND d.upload_date >= :date_from';
    if ($date_to)   $q .= ' AND d.upload_date <= :date_to';
    $q .= ' ORDER BY d.upload_date DESC';
    $st = $pdo->prepare($q);
    if ($date_from) $st->bindValue(':date_from', $date_from . ' 00:00:00');
    if ($date_to)   $st->bindValue(':date_to', $date_to . ' 23:59:59');
    $st->execute();
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
}

if ($report === 'verifications') {
    $q = 'SELECT v.created_at AS "Date/Time", v.filename AS "Filename", v.computedHash AS "Computed Hash", v.isValid AS "Valid", v.message AS "Message", d.document_control_id AS "Control ID"
        FROM verifications v LEFT JOIN documents d ON d.id = v.document_id WHERE 1=1';
    if ($date_from) $q .= ' AND v.created_at >= :date_from';
    if ($date_to)   $q .= ' AND v.created_at <= :date_to';
    $q .= ' ORDER BY v.created_at DESC';
    $st = $pdo->prepare($q);
    if ($date_from) $st->bindValue(':date_from', $date_from . ' 00:00:00');
    if ($date_to)   $st->bindValue(':date_to', $date_to . ' 23:59:59');
    $st->execute();
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
}

if ($report === 'transactions') {
    $q = 'SELECT t.created_at AS "Date/Time", d.document_control_id AS "Control ID", d.document_name AS "Document Name", t.transaction_hash AS "Transaction Hash", t.block_number AS "Block", t.status AS "Status"
        FROM transactions t JOIN documents d ON d.id = t.document_id WHERE 1=1';
    if ($date_from) $q .= ' AND t.created_at >= :date_from';
    if ($date_to)   $q .= ' AND t.created_at <= :date_to';
    $q .= ' ORDER BY t.created_at DESC';
    $st = $pdo->prepare($q);
    if ($date_from) $st->bindValue(':date_from', $date_from . ' 00:00:00');
    if ($date_to)   $st->bindValue(':date_to', $date_to . ' 23:59:59');
    $st->execute();
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);
}

if ($report === 'analytics') {
    // Query statistics
    $st = $pdo->query('SELECT COUNT(*) as count FROM documents');
    $total_documents = $st->fetch(PDO::FETCH_ASSOC)['count'];
    
    $st = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != ""');
    $blockchain_documents = $st->fetch(PDO::FETCH_ASSOC)['count'];
    
    $st = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE ipfs_hash IS NOT NULL AND ipfs_hash != ""');
    $ipfs_documents = $st->fetch(PDO::FETCH_ASSOC)['count'];
    
    // Query document type distribution
    $st = $pdo->query('SELECT file_type, COUNT(*) as count FROM documents GROUP BY file_type');
    $rawDocTypes = $st->fetchAll(PDO::FETCH_ASSOC);
    $categoryMap = [
        'PDF Documents' => ['pdf'],
        'Images' => ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'svg', 'webp', 'image/'],
        'Word Documents' => ['doc', 'docx', 'rtf', 'odt', 'wordprocessing'],
        'Excel Spreadsheets' => ['xls', 'xlsx', 'spreadsheet'],
        'PowerPoint Presentations' => ['ppt', 'pptx', 'presentation'],
    ];
    $docTypes = ['PDF Documents' => 0, 'Images' => 0, 'Word Documents' => 0, 'Excel Spreadsheets' => 0, 'PowerPoint Presentations' => 0, 'Other Files' => 0];
    foreach ($rawDocTypes as $row) {
        $ft = strtolower($row['file_type'] ?? '');
        $assigned = false;
        foreach ($categoryMap as $label => $keywords) {
            foreach ($keywords as $kw) {
                if (strpos($ft, $kw) !== false) {
                    $docTypes[$label] += (int) $row['count'];
                    $assigned = true;
                    break 2;
                }
            }
        }
        if (!$assigned) {
            $docTypes['Other Files'] += (int) $row['count'];
        }
    }
    
    // Query document activity
    $st = $pdo->query('SELECT DATE(upload_date) as date, COUNT(*) as count FROM documents WHERE upload_date >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(upload_date) ORDER BY date ASC');
    $activity = $st->fetchAll(PDO::FETCH_ASSOC);
    
    // Build CSV data with sections
    $rows = [];
    
    // Section 1: System Statistics
    $rows[] = ['Section', 'System Statistics'];
    $rows[] = ['Metric', 'Value'];
    $rows[] = ['Total Documents', $total_documents];
    $rows[] = ['Blockchain Documents', $blockchain_documents];
    $rows[] = ['IPFS Documents', $ipfs_documents];
    $rows[] = [];
    
    // Section 2: Document Type Distribution
    $rows[] = ['Section', 'Document Type Distribution'];
    $rows[] = ['Category', 'Count', 'Percentage'];
    $total_for_percentage = array_sum($docTypes);
    foreach ($docTypes as $category => $count) {
        if ($count > 0) {
            $percentage = $total_for_percentage > 0 ? round(($count / $total_for_percentage) * 100, 2) : 0;
            $rows[] = [$category, $count, $percentage . '%'];
        }
    }
    $rows[] = [];
    
    // Section 3: Daily Activity (Last 7 Days)
    $rows[] = ['Section', 'Document Activity (Last 7 Days)'];
    $rows[] = ['Date', 'Upload Count'];
    foreach ($activity as $day) {
        $rows[] = [$day['date'], $day['count']];
    }
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
if (count($rows) > 0) {
    // For analytics report, rows are already formatted, don't add headers from array_keys
    if ($report === 'analytics') {
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
    } else {
        fputcsv($out, array_keys($rows[0]));
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
    }
} else {
    $headers = [
        'audit_logs'     => ['Date/Time', 'User Type', 'Action', 'Description', 'IP'],
        'documents'      => ['Control ID', 'Document Name', 'File Name', 'Upload Date', 'Availability', 'SHA256', 'IPFS Hash', 'Tx Hash'],
        'verifications'  => ['Date/Time', 'Filename', 'Computed Hash', 'Valid', 'Message', 'Control ID'],
        'transactions'   => ['Date/Time', 'Control ID', 'Document Name', 'Transaction Hash', 'Block', 'Status'],
        'analytics'      => ['Metric', 'Value'],
    ];
    fputcsv($out, $headers[$report] ?? []);
}
fclose($out);
exit;
