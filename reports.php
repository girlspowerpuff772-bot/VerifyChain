<?php
/**
 * Admin Reports - Report Management (Base44 Design)
 * Report types: Audit Log, Document List, Verification Summary, Blockchain Transactions.
 * Each report: View, Print, Download CSV.
 */

$pageTitle = 'Reports - VerifyChain';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();

// Pagination for Audit Logs
$audit_page = isset($_GET['audit_page']) ? max(1, (int)$_GET['audit_page']) : 1;
$audit_per_page = isset($_GET['audit_per_page']) ? (int)$_GET['audit_per_page'] : 25;
if (!in_array($audit_per_page, [10, 25, 50, 100])) $audit_per_page = 25;
$audit_offset = ($audit_page - 1) * $audit_per_page;

// Get total count for Audit Logs
$audit_count_query = 'SELECT COUNT(*) as total FROM audit_logs a';
$st = $pdo->prepare($audit_count_query);
$st->execute();
$audit_total_count = $st->fetch(PDO::FETCH_ASSOC)['total'];
$audit_total_pages = ceil($audit_total_count / $audit_per_page);

// 1. Audit Log Report (with pagination)
$q_audit = 'SELECT a.id, a.created_at, a.user_type, a.action, a.description, a.ip_address,
    COALESCE(adm.username, CONCAT(TRIM(f.first_name), " ", TRIM(f.last_name)), "—") AS user_name
    FROM audit_logs a
    LEFT JOIN admin adm ON adm.id = a.user_id AND a.user_type = "admin"
    LEFT JOIN faculty f ON f.id = a.user_id AND a.user_type = "faculty"
    ORDER BY a.created_at DESC LIMIT ' . $audit_per_page . ' OFFSET ' . $audit_offset;
$st = $pdo->prepare($q_audit);
$st->execute();
$audit_logs = $st->fetchAll(PDO::FETCH_ASSOC);

// Pagination for Documents
$docs_page = isset($_GET['docs_page']) ? max(1, (int)$_GET['docs_page']) : 1;
$docs_per_page = isset($_GET['docs_per_page']) ? (int)$_GET['docs_per_page'] : 25;
if (!in_array($docs_per_page, [10, 25, 50, 100])) $docs_per_page = 25;
$docs_offset = ($docs_page - 1) * $docs_per_page;

// Get total count for Documents
$docs_count_query = 'SELECT COUNT(*) as total FROM documents d';
$st = $pdo->prepare($docs_count_query);
$st->execute();
$docs_total_count = $st->fetch(PDO::FETCH_ASSOC)['total'];
$docs_total_pages = ceil($docs_total_count / $docs_per_page);

// 2. Document List Report (with pagination and fixed verification count)
$q_docs = 'SELECT d.id, d.document_control_id, d.document_name, d.file_name, d.upload_date,
    d.sha256_hash, d.ipfs_hash, d.blockchain_tx_hash, d.availability, d.file_type,
    COALESCE(a.username, "—") AS uploaded_by_name,
    (SELECT COUNT(*) FROM verifications v WHERE v.document_id = d.id) as verification_count
    FROM documents d
    LEFT JOIN admin a ON d.uploaded_by = a.id AND d.uploaded_by_type = "admin"
    ORDER BY d.upload_date DESC LIMIT ' . $docs_per_page . ' OFFSET ' . $docs_offset;
$st = $pdo->prepare($q_docs);
$st->execute();
$documents = $st->fetchAll(PDO::FETCH_ASSOC);

// Pagination for Verifications
$verif_page = isset($_GET['verif_page']) ? max(1, (int)$_GET['verif_page']) : 1;
$verif_per_page = isset($_GET['verif_per_page']) ? (int)$_GET['verif_per_page'] : 25;
if (!in_array($verif_per_page, [10, 25, 50, 100])) $verif_per_page = 25;
$verif_offset = ($verif_page - 1) * $verif_per_page;

// 3. Verification Summary (counts + paginated records)
$st = $pdo->query('SELECT COUNT(*) AS total FROM verifications');
$verification_total = $st->fetch(PDO::FETCH_ASSOC)['total'];
$st = $pdo->query('SELECT COUNT(*) AS total FROM verifications WHERE isValid = 1');
$verification_valid = $st->fetch(PDO::FETCH_ASSOC)['total'];
$verif_total_pages = ceil($verification_total / $verif_per_page);

$st = $pdo->prepare('SELECT v.id, v.filename, v.computedHash, v.isValid, v.message, v.created_at, d.document_control_id
    FROM verifications v LEFT JOIN documents d ON d.id = v.document_id ORDER BY v.created_at DESC LIMIT ' . $verif_per_page . ' OFFSET ' . $verif_offset);
$st->execute();
$verifications = $st->fetchAll(PDO::FETCH_ASSOC);

// Pagination for Transactions
$tx_page = isset($_GET['tx_page']) ? max(1, (int)$_GET['tx_page']) : 1;
$tx_per_page = isset($_GET['tx_per_page']) ? (int)$_GET['tx_per_page'] : 25;
if (!in_array($tx_per_page, [10, 25, 50, 100])) $tx_per_page = 25;
$tx_offset = ($tx_page - 1) * $tx_per_page;

// Get total count for Transactions
$tx_count_query = 'SELECT COUNT(*) as total FROM transactions t JOIN documents d ON d.id = t.document_id';
$st = $pdo->prepare($tx_count_query);
$st->execute();
$tx_total_count = $st->fetch(PDO::FETCH_ASSOC)['total'];
$tx_total_pages = ceil($tx_total_count / $tx_per_page);

// 4. Blockchain Transactions Report (with pagination)
$q_tx = 'SELECT t.id, t.document_id, t.transaction_hash, t.block_number, t.status, t.created_at,
    d.document_control_id, d.document_name
    FROM transactions t
    JOIN documents d ON d.id = t.document_id
    ORDER BY t.created_at DESC LIMIT ' . $tx_per_page . ' OFFSET ' . $tx_offset;
$st = $pdo->prepare($q_tx);
$st->execute();
$transactions = $st->fetchAll(PDO::FETCH_ASSOC);

// 5. Analytics Report Data
// Statistics Summary
$st = $pdo->query('SELECT COUNT(*) as count FROM documents');
$analytics_total_documents = $st->fetch(PDO::FETCH_ASSOC)['count'];

$st = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != ""');
$analytics_blockchain_documents = $st->fetch(PDO::FETCH_ASSOC)['count'];

$st = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE ipfs_hash IS NOT NULL AND ipfs_hash != ""');
$analytics_ipfs_documents = $st->fetch(PDO::FETCH_ASSOC)['count'];

// Document Type Distribution (same logic as dashboard)
$st = $pdo->query('SELECT file_type, COUNT(*) as count FROM documents GROUP BY file_type');
$rawDocTypes = $st->fetchAll(PDO::FETCH_ASSOC);
$categoryMap = [
    'PDF Documents' => ['pdf'],
    'Images' => ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'svg', 'webp', 'image/'],
    'Word Documents' => ['doc', 'docx', 'rtf', 'odt', 'wordprocessing'],
    'Excel Spreadsheets' => ['xls', 'xlsx', 'spreadsheet'],
    'PowerPoint Presentations' => ['ppt', 'pptx', 'presentation'],
];
$analytics_doc_types = ['PDF Documents' => 0, 'Images' => 0, 'Word Documents' => 0, 'Excel Spreadsheets' => 0, 'PowerPoint Presentations' => 0, 'Other Files' => 0];
foreach ($rawDocTypes as $row) {
    $ft = strtolower($row['file_type'] ?? '');
    $assigned = false;
    foreach ($categoryMap as $label => $keywords) {
        foreach ($keywords as $kw) {
            if (strpos($ft, $kw) !== false) {
                $analytics_doc_types[$label] += (int) $row['count'];
                $assigned = true;
                break 2;
            }
        }
    }
    if (!$assigned) {
        $analytics_doc_types['Other Files'] += (int) $row['count'];
    }
}

// Document Activity (last 7 days)
$st = $pdo->query('SELECT DATE(upload_date) as date, COUNT(*) as count FROM documents WHERE upload_date >= DATE_SUB(NOW(), INTERVAL 7 DAY) GROUP BY DATE(upload_date) ORDER BY date ASC');
$analytics_activity = $st->fetchAll(PDO::FETCH_ASSOC);

$export_base = 'reports-export.php';
$export_params = '';
?>

<style>
/* Hide all report sections by default */
.report-section {
    display: none;
}

/* Show only the active report section */
.report-section.active {
    display: block;
}

@media print {
    .admin-sidebar, .admin-navbar, .no-print, .btn-print, .btn-download, nav, .report-actions { display: none !important; }
    .report-section { break-inside: avoid; display: block !important; }
    body { background: #fff; }
    .chart-container, canvas { display: none !important; }
    .analytics-table { display: table !important; }
    .analytics-subsection { page-break-inside: avoid; }
    .stat-card { border: 1px solid #ddd; padding: 10px; margin-bottom: 10px; }
    .stat-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
}
</style>

<!-- Page Header -->
<div class="mb-6 no-print">
    <h1 class="text-xl font-semibold text-gray-900 mb-1 flex items-center gap-2">
        <i class="fas fa-chart-bar text-blue-600"></i>
        Reports
    </h1>
    <p class="text-sm text-gray-500">View, print, and download audit logs, documents, verifications, and blockchain transactions.</p>
</div>

<!-- Report Toggle Buttons -->
<div class="bg-white border border-gray-200 rounded-lg p-4 mb-6 no-print">
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-sm font-medium text-gray-700 mr-2">Select Report:</span>
        <button type="button" class="report-toggle px-3 py-1.5 bg-blue-600 text-white rounded-full text-sm font-medium hover:bg-blue-700 transition-colors" data-report="analytics" onclick="showReport('analytics')"><i class="fas fa-chart-line mr-1"></i>Analytics</button>
        <button type="button" class="report-toggle px-3 py-1.5 bg-gray-50 text-gray-700 rounded-full text-sm font-medium hover:bg-gray-100 transition-colors" data-report="audit" onclick="showReport('audit')"><i class="fas fa-clipboard-list mr-1"></i>Audit Log</button>
        <button type="button" class="report-toggle px-3 py-1.5 bg-gray-50 text-gray-700 rounded-full text-sm font-medium hover:bg-gray-100 transition-colors" data-report="documents" onclick="showReport('documents')"><i class="fas fa-file-alt mr-1"></i>Documents</button>
        <button type="button" class="report-toggle px-3 py-1.5 bg-gray-50 text-gray-700 rounded-full text-sm font-medium hover:bg-gray-100 transition-colors" data-report="verifications" onclick="showReport('verifications')"><i class="fas fa-check-circle mr-1"></i>Verifications</button>
        <button type="button" class="report-toggle px-3 py-1.5 bg-gray-50 text-gray-700 rounded-full text-sm font-medium hover:bg-gray-100 transition-colors" data-report="transactions" onclick="showReport('transactions')"><i class="fas fa-link mr-1"></i>Transactions</button>
    </div>
</div>

<!-- Report 1: Audit Log -->
<div id="report-audit" class="report-section bg-white border border-gray-200 rounded-2xl shadow-xl overflow-hidden mb-8">
    <div class="border-b border-gray-200 p-4 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold text-gray-900"><i class="fas fa-clipboard-list text-blue-600 mr-2"></i>Audit Log Report</h2>
        <div class="report-actions flex items-center gap-2">
            <button type="button" class="btn-print px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50" onclick="printCurrentReport()"><i class="fas fa-print mr-1"></i>Print</button>
            <button type="button" class="btn-download px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50" onclick="downloadCurrentReport()"><i class="fas fa-download mr-1"></i>Download CSV</button>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Date/Time</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">User</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Action</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Description</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($audit_logs as $log): ?>
                <tr class="border-t border-gray-100 hover:bg-gray-50">
                    <td class="px-4 py-2"><?php echo htmlspecialchars($log['created_at'] ?? ''); ?></td>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($log['user_name'] ?? ''); ?></td>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($log['action'] ?? ''); ?></td>
                    <td class="px-4 py-2 max-w-xs truncate" title="<?php echo htmlspecialchars($log['description'] ?? ''); ?>"><?php echo htmlspecialchars($log['description'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($audit_logs) === 0): ?>
                <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">No audit log entries.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-4 no-print">
        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2">
                <label class="text-sm text-gray-600">Show:</label>
                <select id="audit-per-page" onchange="changeAuditPageSize(this.value)" class="px-2 py-1 border border-gray-300 rounded text-sm">
                    <option value="10" <?php echo $audit_per_page == 10 ? 'selected' : ''; ?>>10</option>
                    <option value="25" <?php echo $audit_per_page == 25 ? 'selected' : ''; ?>>25</option>
                    <option value="50" <?php echo $audit_per_page == 50 ? 'selected' : ''; ?>>50</option>
                    <option value="100" <?php echo $audit_per_page == 100 ? 'selected' : ''; ?>>100</option>
                </select>
                <span class="text-sm text-gray-600">entries</span>
            </div>
            <span class="text-sm text-gray-600">Total: <strong><?php echo number_format($audit_total_count); ?></strong> records</span>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($audit_page > 1): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['audit_page' => $audit_page - 1])); ?>" class="px-3 py-1 border border-gray-300 rounded text-sm hover:bg-gray-50"><i class="fas fa-chevron-left"></i> Previous</a>
            <?php endif; ?>
            <span class="text-sm text-gray-600">Page <strong><?php echo $audit_page; ?></strong> of <strong><?php echo max(1, $audit_total_pages); ?></strong></span>
            <?php if ($audit_page < $audit_total_pages): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['audit_page' => $audit_page + 1])); ?>" class="px-3 py-1 border border-gray-300 rounded text-sm hover:bg-gray-50">Next <i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Report 2: Document List -->
<div id="report-documents" class="report-section bg-white border border-gray-200 rounded-2xl shadow-xl overflow-hidden mb-8">
    <div class="border-b border-gray-200 p-4 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold text-gray-900"><i class="fas fa-file-alt text-blue-600 mr-2"></i>Document List Report</h2>
        <div class="report-actions flex items-center gap-2">
            <button type="button" class="btn-print px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50" onclick="printCurrentReport()"><i class="fas fa-print mr-1"></i>Print</button>
            <button type="button" class="btn-download px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50" onclick="downloadCurrentReport()"><i class="fas fa-download mr-1"></i>Download CSV</button>
        </div>
    </div>
    <div class="p-4 border-b border-gray-100">
        <div class="grid grid-cols-3 gap-4 text-sm">
            <div>
                <span class="text-gray-600">Total Documents:</span>
                <strong class="ml-2 text-gray-900"><?php echo count($documents); ?></strong>
            </div>
            <div>
                <span class="text-gray-600">Total Verifications:</span>
                <strong class="ml-2 text-gray-900"><?php echo array_sum(array_column($documents, 'verification_count')); ?></strong>
            </div>
            <div>
                <span class="text-gray-600">Avg Verifications/Doc:</span>
                <strong class="ml-2 text-gray-900"><?php echo count($documents) > 0 ? round(array_sum(array_column($documents, 'verification_count')) / count($documents), 2) : 0; ?></strong>
            </div>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Control ID</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Document Name</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">File Name</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">File Type</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Upload Date</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Verifications</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Availability</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Uploaded By</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($documents as $doc): ?>
                <tr class="border-t border-gray-100 hover:bg-gray-50">
                    <td class="px-4 py-2"><?php echo htmlspecialchars($doc['document_control_id'] ?? ''); ?></td>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($doc['document_name'] ?? ''); ?></td>
                    <td class="px-4 py-2 max-w-xs truncate"><?php echo htmlspecialchars($doc['file_name'] ?? ''); ?></td>
                    <td class="px-4 py-2 text-xs"><?php echo htmlspecialchars(strtoupper(pathinfo($doc['file_name'] ?? '', PATHINFO_EXTENSION))); ?></td>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($doc['upload_date'] ?? ''); ?></td>
                    <td class="px-4 py-2 text-center"><span class="inline-flex items-center justify-center px-2 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700"><?php echo (int)($doc['verification_count'] ?? 0); ?></span></td>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($doc['availability'] ?? ''); ?></td>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($doc['uploaded_by_name'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($documents) === 0): ?>
                <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">No documents.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-4 no-print">
        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2">
                <label class="text-sm text-gray-600">Show:</label>
                <select id="docs-per-page" onchange="changeDocsPageSize(this.value)" class="px-2 py-1 border border-gray-300 rounded text-sm">
                    <option value="10" <?php echo $docs_per_page == 10 ? 'selected' : ''; ?>>10</option>
                    <option value="25" <?php echo $docs_per_page == 25 ? 'selected' : ''; ?>>25</option>
                    <option value="50" <?php echo $docs_per_page == 50 ? 'selected' : ''; ?>>50</option>
                    <option value="100" <?php echo $docs_per_page == 100 ? 'selected' : ''; ?>>100</option>
                </select>
                <span class="text-sm text-gray-600">entries</span>
            </div>
            <span class="text-sm text-gray-600">Total: <strong><?php echo number_format($docs_total_count); ?></strong> records</span>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($docs_page > 1): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['docs_page' => $docs_page - 1])); ?>" class="px-3 py-1 border border-gray-300 rounded text-sm hover:bg-gray-50"><i class="fas fa-chevron-left"></i> Previous</a>
            <?php endif; ?>
            <span class="text-sm text-gray-600">Page <strong><?php echo $docs_page; ?></strong> of <strong><?php echo max(1, $docs_total_pages); ?></strong></span>
            <?php if ($docs_page < $docs_total_pages): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['docs_page' => $docs_page + 1])); ?>" class="px-3 py-1 border border-gray-300 rounded text-sm hover:bg-gray-50">Next <i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Report 3: Verification Summary -->
<div id="report-verifications" class="report-section bg-white border border-gray-200 rounded-2xl shadow-xl overflow-hidden mb-8">
    <div class="border-b border-gray-200 p-4 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold text-gray-900"><i class="fas fa-check-circle text-blue-600 mr-2"></i>Verification Summary</h2>
        <div class="report-actions flex items-center gap-2">
            <button type="button" class="btn-print px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50" onclick="printCurrentReport()"><i class="fas fa-print mr-1"></i>Print</button>
            <button type="button" class="btn-download px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50" onclick="downloadCurrentReport()"><i class="fas fa-download mr-1"></i>Download CSV</button>
        </div>
    </div>
    <div class="p-4 border-b border-gray-100 no-print">
        <p class="text-sm text-gray-600">Total verifications: <strong><?php echo (int)$verification_total; ?></strong> &nbsp;|&nbsp; Valid (authentic): <strong><?php echo (int)$verification_valid; ?></strong></p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Date/Time</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Filename</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Control ID</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Valid</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Message</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($verifications as $v): ?>
                <tr class="border-t border-gray-100 hover:bg-gray-50">
                    <td class="px-4 py-2"><?php echo htmlspecialchars($v['created_at'] ?? ''); ?></td>
                    <td class="px-4 py-2 max-w-xs truncate"><?php echo htmlspecialchars($v['filename'] ?? ''); ?></td>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($v['document_control_id'] ?? '—'); ?></td>
                    <td class="px-4 py-2"><?php echo isset($v['isValid']) ? ((int)$v['isValid'] ? 'Yes' : 'No') : '—'; ?></td>
                    <td class="px-4 py-2 max-w-xs truncate" title="<?php echo htmlspecialchars($v['message'] ?? ''); ?>"><?php echo htmlspecialchars($v['message'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($verifications) === 0): ?>
                <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No verifications.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-4 no-print">
        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2">
                <label class="text-sm text-gray-600">Show:</label>
                <select id="verif-per-page" onchange="changeVerifPageSize(this.value)" class="px-2 py-1 border border-gray-300 rounded text-sm">
                    <option value="10" <?php echo $verif_per_page == 10 ? 'selected' : ''; ?>>10</option>
                    <option value="25" <?php echo $verif_per_page == 25 ? 'selected' : ''; ?>>25</option>
                    <option value="50" <?php echo $verif_per_page == 50 ? 'selected' : ''; ?>>50</option>
                    <option value="100" <?php echo $verif_per_page == 100 ? 'selected' : ''; ?>>100</option>
                </select>
                <span class="text-sm text-gray-600">entries</span>
            </div>
            <span class="text-sm text-gray-600">Total: <strong><?php echo number_format($verification_total); ?></strong> records</span>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($verif_page > 1): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['verif_page' => $verif_page - 1])); ?>" class="px-3 py-1 border border-gray-300 rounded text-sm hover:bg-gray-50"><i class="fas fa-chevron-left"></i> Previous</a>
            <?php endif; ?>
            <span class="text-sm text-gray-600">Page <strong><?php echo $verif_page; ?></strong> of <strong><?php echo max(1, $verif_total_pages); ?></strong></span>
            <?php if ($verif_page < $verif_total_pages): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['verif_page' => $verif_page + 1])); ?>" class="px-3 py-1 border border-gray-300 rounded text-sm hover:bg-gray-50">Next <i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Report 4: Blockchain Transactions -->
<div id="report-transactions" class="report-section bg-white border border-gray-200 rounded-2xl shadow-xl overflow-hidden mb-8">
    <div class="border-b border-gray-200 p-4 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold text-gray-900"><i class="fas fa-link text-blue-600 mr-2"></i>Blockchain Transactions Report</h2>
        <div class="report-actions flex items-center gap-2">
            <button type="button" class="btn-print px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50" onclick="printCurrentReport()"><i class="fas fa-print mr-1"></i>Print</button>
            <button type="button" class="btn-download px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50" onclick="downloadCurrentReport()"><i class="fas fa-download mr-1"></i>Download CSV</button>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Date/Time</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Control ID</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Document Name</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Transaction Hash</th>
                    <th class="text-left px-4 py-2 font-semibold text-gray-600">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $tx): ?>
                <tr class="border-t border-gray-100 hover:bg-gray-50">
                    <td class="px-4 py-2"><?php echo htmlspecialchars($tx['created_at'] ?? ''); ?></td>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($tx['document_control_id'] ?? ''); ?></td>
                    <td class="px-4 py-2 max-w-xs truncate"><?php echo htmlspecialchars($tx['document_name'] ?? ''); ?></td>
                    <td class="px-4 py-2 font-mono text-xs max-w-xs truncate" title="<?php echo htmlspecialchars($tx['transaction_hash'] ?? ''); ?>"><?php echo htmlspecialchars($tx['transaction_hash'] ?? ''); ?></td>
                    <td class="px-4 py-2"><?php echo htmlspecialchars($tx['status'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($transactions) === 0): ?>
                <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No transactions.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-4 py-3 border-t border-gray-200 flex flex-wrap items-center justify-between gap-4 no-print">
        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2">
                <label class="text-sm text-gray-600">Show:</label>
                <select id="tx-per-page" onchange="changeTxPageSize(this.value)" class="px-2 py-1 border border-gray-300 rounded text-sm">
                    <option value="10" <?php echo $tx_per_page == 10 ? 'selected' : ''; ?>>10</option>
                    <option value="25" <?php echo $tx_per_page == 25 ? 'selected' : ''; ?>>25</option>
                    <option value="50" <?php echo $tx_per_page == 50 ? 'selected' : ''; ?>>50</option>
                    <option value="100" <?php echo $tx_per_page == 100 ? 'selected' : ''; ?>>100</option>
                </select>
                <span class="text-sm text-gray-600">entries</span>
            </div>
            <span class="text-sm text-gray-600">Total: <strong><?php echo number_format($tx_total_count); ?></strong> records</span>
        </div>
        <div class="flex items-center gap-2">
            <?php if ($tx_page > 1): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['tx_page' => $tx_page - 1])); ?>" class="px-3 py-1 border border-gray-300 rounded text-sm hover:bg-gray-50"><i class="fas fa-chevron-left"></i> Previous</a>
            <?php endif; ?>
            <span class="text-sm text-gray-600">Page <strong><?php echo $tx_page; ?></strong> of <strong><?php echo max(1, $tx_total_pages); ?></strong></span>
            <?php if ($tx_page < $tx_total_pages): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['tx_page' => $tx_page + 1])); ?>" class="px-3 py-1 border border-gray-300 rounded text-sm hover:bg-gray-50">Next <i class="fas fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Report 5: Analytics Report -->
<div id="report-analytics" class="report-section bg-white border border-gray-200 rounded-2xl shadow-xl overflow-hidden mb-8">
    <div class="border-b border-gray-200 p-4 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-lg font-semibold text-gray-900"><i class="fas fa-chart-line text-blue-600 mr-2"></i>System Analytics Report</h2>
        <div class="report-actions flex items-center gap-2">
            <button type="button" class="btn-print px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50" onclick="printCurrentReport()"><i class="fas fa-print mr-1"></i>Print</button>
            <button type="button" class="btn-download px-3 py-1.5 border border-gray-300 rounded-lg text-sm hover:bg-gray-50" onclick="downloadCurrentReport()"><i class="fas fa-download mr-1"></i>Download CSV</button>
        </div>
    </div>
    
    <!-- Statistics Summary -->
    <div class="analytics-subsection p-6 border-b border-gray-100">
        <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-database text-blue-500"></i>Statistics Summary</h3>
        <div class="stat-grid grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="stat-card bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200 rounded-xl p-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-file-alt text-white text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-900"><?php echo number_format($analytics_total_documents); ?></p>
                        <p class="text-sm font-medium text-blue-700">Total Documents</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-gradient-to-br from-emerald-50 to-green-50 border border-emerald-200 rounded-xl p-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-green-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-link text-white text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-900"><?php echo number_format($analytics_blockchain_documents); ?></p>
                        <p class="text-sm font-medium text-emerald-700">On Blockchain</p>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-gradient-to-br from-cyan-50 to-blue-50 border border-cyan-200 rounded-xl p-4">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 bg-gradient-to-br from-cyan-500 to-blue-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-network-wired text-white text-lg"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-gray-900"><?php echo number_format($analytics_ipfs_documents); ?></p>
                        <p class="text-sm font-medium text-cyan-700">On IPFS</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Document Type Distribution -->
    <div class="analytics-subsection p-6 border-b border-gray-100">
        <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-chart-pie text-blue-500"></i>Document Type Distribution</h3>
        <div class="overflow-x-auto">
            <table class="analytics-table w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="text-left px-4 py-2 font-semibold text-gray-600">Category</th>
                        <th class="text-right px-4 py-2 font-semibold text-gray-600">Count</th>
                        <th class="text-right px-4 py-2 font-semibold text-gray-600">Percentage</th>
                        <th class="text-left px-4 py-2 font-semibold text-gray-600">Distribution</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_for_percentage = array_sum($analytics_doc_types);
                    foreach ($analytics_doc_types as $category => $count): 
                        if ($count > 0):
                            $percentage = $total_for_percentage > 0 ? round(($count / $total_for_percentage) * 100, 2) : 0;
                    ?>
                    <tr class="border-t border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-900"><?php echo htmlspecialchars($category); ?></td>
                        <td class="px-4 py-3 text-right text-gray-700"><?php echo number_format($count); ?></td>
                        <td class="px-4 py-3 text-right text-gray-700"><?php echo $percentage; ?>%</td>
                        <td class="px-4 py-3">
                            <div class="w-full bg-gray-200 rounded-full h-2">
                                <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                    <?php if ($total_for_percentage === 0): ?>
                    <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">No document type data available.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Document Activity Trends -->
    <div class="analytics-subsection p-6">
        <h3 class="text-md font-semibold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-chart-line text-blue-500"></i>Document Activity Trends (Last 7 Days)</h3>
        <div class="overflow-x-auto">
            <table class="analytics-table w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="text-left px-4 py-2 font-semibold text-gray-600">Date</th>
                        <th class="text-right px-4 py-2 font-semibold text-gray-600">Upload Count</th>
                        <th class="text-left px-4 py-2 font-semibold text-gray-600">Activity Level</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    if (count($analytics_activity) > 0):
                        $max_count = max(array_column($analytics_activity, 'count'));
                        foreach ($analytics_activity as $activity): 
                            $activity_percentage = $max_count > 0 ? round(($activity['count'] / $max_count) * 100, 2) : 0;
                    ?>
                    <tr class="border-t border-gray-100 hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-900"><?php echo htmlspecialchars($activity['date']); ?></td>
                        <td class="px-4 py-3 text-right text-gray-700"><?php echo number_format($activity['count']); ?></td>
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <div class="flex-1 bg-gray-200 rounded-full h-2">
                                    <div class="bg-emerald-600 h-2 rounded-full" style="width: <?php echo $activity_percentage; ?>%"></div>
                                </div>
                                <span class="text-xs text-gray-500"><?php echo $activity_percentage; ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        endforeach;
                    else:
                    ?>
                    <tr><td colspan="3" class="px-4 py-6 text-center text-gray-500">No activity data for the last 7 days.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

<script>
// Initialize: hide all reports except analytics by default
document.addEventListener('DOMContentLoaded', function() {
    hideAllReports();
    showReport('analytics');
});

function hideAllReports() {
    var all = document.querySelectorAll('.report-section');
    all.forEach(function(el) { el.style.display = 'none'; });
}

function showReport(reportType) {
    // Hide all reports first
    hideAllReports();
    
    // Show the selected report
    var reportId = 'report-' + reportType;
    var section = document.getElementById(reportId);
    if (section) {
        section.style.display = 'block';
    }
    
    // Update button styles
    var buttons = document.querySelectorAll('.report-toggle');
    buttons.forEach(function(btn) {
        if (btn.getAttribute('data-report') === reportType) {
            btn.className = 'report-toggle px-3 py-1.5 bg-blue-600 text-white rounded-full text-sm font-medium hover:bg-blue-700 transition-colors';
        } else {
            btn.className = 'report-toggle px-3 py-1.5 bg-gray-50 text-gray-700 rounded-full text-sm font-medium hover:bg-gray-100 transition-colors';
        }
    });
}

function getCurrentReportType() {
    // Find the currently visible report section
    var sections = document.querySelectorAll('.report-section');
    for (var i = 0; i < sections.length; i++) {
        if (sections[i].style.display !== 'none') {
            return sections[i].id.replace('report-', '');
        }
    }
    return 'analytics'; // Default fallback
}

function printCurrentReport() {
    var currentReport = getCurrentReportType();
    var sectionId = 'report-' + currentReport;
    var section = document.getElementById(sectionId);
    if (!section) return;
    
    var all = document.querySelectorAll('.report-section');
    all.forEach(function(el) { el.style.display = 'none'; });
    section.style.display = 'block';
    window.print();
    // Restore the current view after printing
    showReport(currentReport);
}

function downloadCurrentReport() {
    var currentReport = getCurrentReportType();
    var reportTypeMap = {
        'analytics': 'analytics',
        'audit': 'audit_logs',
        'documents': 'documents',
        'verifications': 'verifications',
        'transactions': 'transactions'
    };
    
    var reportParam = reportTypeMap[currentReport];
    if (!reportParam) return;
    
    // Get current date filters
    var dateFrom = document.querySelector('input[name="date_from"]')?.value || '';
    var dateTo = document.querySelector('input[name="date_to"]')?.value || '';
    
    // Build download URL
    var url = 'reports-export.php?report=' + reportParam + '&format=csv';
    if (dateFrom) url += '&date_from=' + encodeURIComponent(dateFrom);
    if (dateTo) url += '&date_to=' + encodeURIComponent(dateTo);
    
    // Trigger download
    window.location.href = url;
}

function printReport(sectionId) {
    var section = document.getElementById(sectionId);
    if (!section) return;
    var all = document.querySelectorAll('.report-section');
    all.forEach(function(el) { el.style.display = 'none'; });
    section.style.display = 'block';
    window.print();
    // Restore the current view after printing
    var currentReport = sectionId.replace('report-', '');
    showReport(currentReport);
}

function changeAuditPageSize(perPage) {
    var url = new URL(window.location.href);
    url.searchParams.set('audit_per_page', perPage);
    url.searchParams.set('audit_page', '1');
    window.location.href = url.toString();
}

function changeDocsPageSize(perPage) {
    var url = new URL(window.location.href);
    url.searchParams.set('docs_per_page', perPage);
    url.searchParams.set('docs_page', '1');
    window.location.href = url.toString();
}

function changeVerifPageSize(perPage) {
    var url = new URL(window.location.href);
    url.searchParams.set('verif_per_page', perPage);
    url.searchParams.set('verif_page', '1');
    window.location.href = url.toString();
}

function changeTxPageSize(perPage) {
    var url = new URL(window.location.href);
    url.searchParams.set('tx_per_page', perPage);
    url.searchParams.set('tx_page', '1');
    window.location.href = url.toString();
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
