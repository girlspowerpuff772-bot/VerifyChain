<?php
/**
 * Admin Dashboard - Overview (Base44 Design)
 */

$pageTitle = 'VerifyChain';
require_once __DIR__ . '/includes/header.php';

// Handle success/error messages from uploads
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'uploaded':
            $success_message = 'Document uploaded successfully!';
            break;
        case 'synced':
            $success_message = 'Document synced to blockchain and IPFS!';
            break;
        case 'queued':
            $success_message = 'Document uploaded and queued for sync!';
            break;
    }
}

if (isset($_GET['error'])) {
    $error_message = htmlspecialchars($_GET['error']);
}

$pdo = getDBConnection();

// Get statistics
// Total documents
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents');
$stats['total_documents'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Documents on blockchain
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != ""');
$stats['blockchain_documents'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Admin count only (no student/faculty management)
$stmt = $pdo->query("SELECT COUNT(*) as count FROM admin");
$stats['active_admin'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get IPFS document count
$stmt = $pdo->query("SELECT COUNT(*) as count FROM documents WHERE ipfs_hash IS NOT NULL AND ipfs_hash != ''");
$stats['ipfs_documents'] = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Recent documents
$stmt = $pdo->query('SELECT d.*, a.username as uploaded_by_username 
    FROM documents d 
    LEFT JOIN admin a ON d.uploaded_by = a.id 
    ORDER BY d.upload_date DESC 
    LIMIT 10');
$recent_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent transactions
$stmt = $pdo->query('SELECT 
    d.blockchain_tx_hash as tx_hash, 
    d.document_control_id, 
    d.document_name,
    d.upload_date as created_at,
    d.blockchain_synced as status
    FROM documents d 
    WHERE d.blockchain_tx_hash IS NOT NULL AND d.blockchain_tx_hash != ""
    ORDER BY d.upload_date DESC 
    LIMIT 10');
$recent_transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Chart data: Document Type Distribution
$stmt = $pdo->query("SELECT file_type, COUNT(*) as count FROM documents GROUP BY file_type");
$rawDocTypes = $stmt->fetchAll(PDO::FETCH_ASSOC);
$categoryMap = [
    'PDF Documents' => ['pdf'],
    'Images' => ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'svg', 'webp', 'image/'],
    'Word Documents' => ['doc', 'docx', 'rtf', 'odt', 'wordprocessing'],
    'Excel Spreadsheets' => ['xls', 'xlsx', 'spreadsheet'],
    'PowerPoint Presentations' => ['ppt', 'pptx', 'presentation'],
];
$docTypesAggregate = ['PDF Documents' => 0, 'Images' => 0, 'Word Documents' => 0, 'Excel Spreadsheets' => 0, 'PowerPoint Presentations' => 0, 'Other Files' => 0];
foreach ($rawDocTypes as $row) {
    $ft = strtolower($row['file_type'] ?? '');
    $assigned = false;
    foreach ($categoryMap as $label => $keywords) {
        foreach ($keywords as $kw) {
            if (strpos($ft, $kw) !== false) {
                $docTypesAggregate[$label] += (int) $row['count'];
                $assigned = true;
                break 2;
            }
        }
    }
    if (!$assigned) {
        $docTypesAggregate['Other Files'] += (int) $row['count'];
    }
}
$docTypes = [];
foreach ($docTypesAggregate as $label => $count) {
    if ($count > 0) {
        $docTypes[] = ['category' => $label, 'count' => $count];
    }
}
usort($docTypes, function ($a, $b) { return $b['count'] - $a['count']; });

// Chart data: Documents by day (last 7 days)
$stmt = $pdo->query("SELECT DATE(upload_date) as date, COUNT(*) as count 
    FROM documents 
    WHERE upload_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(upload_date)
    ORDER BY date ASC");
$docByDay = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- Success/Error Messages -->
<?php if ($success_message): ?>
    <div class="alert-success mb-4 p-4 rounded-lg flex items-center gap-2 text-sm">
        <i class="fas fa-check-circle"></i>
        <?php echo $success_message; ?>
    </div>
<?php endif; ?>

<?php if ($error_message): ?>
    <div class="alert-error mb-4 p-4 rounded-lg flex items-center gap-2 text-sm">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo $error_message; ?>
    </div>
<?php endif; ?>


<!-- Enhanced Statistics Cards -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
    <!-- Total Documents -->
    <div class="stat-card rounded-2xl p-6 shadow-xl transition-all duration-300">
        <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center mb-4 shadow-lg">
            <i class="fas fa-file-alt text-white text-xl"></i>
        </div>
        <p class="stat-value text-3xl font-bold mb-2"><?php echo number_format($stats['total_documents']); ?></p>
        <p class="text-sm font-bold">Total Documents</p>
    </div>
    
    <!-- Blockchain Documents -->
    <div class="stat-card rounded-2xl p-6 shadow-xl transition-all duration-300">
        <div class="w-14 h-14 bg-gradient-to-br from-emerald-500 to-green-600 rounded-xl flex items-center justify-center mb-4 shadow-lg">
            <i class="fas fa-link text-white text-xl"></i>
        </div>
        <p class="stat-value text-3xl font-bold mb-2"><?php echo number_format($stats['blockchain_documents']); ?></p>
        <p class="text-sm font-bold">On Blockchain</p>
    </div>
    
    <!-- IPFS Documents -->
    <div class="stat-card rounded-2xl p-6 shadow-xl transition-all duration-300">
        <div class="w-14 h-14 bg-gradient-to-br from-cyan-500 to-blue-600 rounded-xl flex items-center justify-center mb-4 shadow-lg">
            <i class="fas fa-network-wired text-white text-xl"></i>
        </div>
        <p class="stat-value text-3xl font-bold mb-2"><?php echo number_format($stats['ipfs_documents']); ?></p>
        <p class="text-sm font-bold">On IPFS</p>
    </div>
    
    </div>

<!-- Enhanced Recent Data Section -->
<div class="grid lg:grid-cols-2 gap-8">
    <!-- Recent Documents -->
    <div class="card-gradient-header rounded-2xl shadow-xl overflow-hidden">
        <div class="card-header bg-gradient-to-r from-blue-500 to-indigo-600 px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-lg flex items-center justify-center">
                        <i class="fas fa-file-alt text-white"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-white">Recent Documents</h3>
                        <p class="text-blue-100 text-sm">Latest uploads</p>
                    </div>
                </div>
                <select id="docRowsSelect" onchange="updateDocRows(this.value)" class="text-sm px-3 py-2 bg-white/20 backdrop-blur-sm text-white rounded-lg focus:ring-2 focus:ring-white/30 border border-white/20">
                    <option value="5">5 rows</option>
                    <option value="10" selected>10 rows</option>
                    <option value="25">25 rows</option>
                </select>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table id="recentDocsTable" class="w-full">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">Control ID</th>
                        <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">Document Name</th>
                        <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">Upload Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_documents)): ?>
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-gray-500">
                                <i class="fas fa-inbox text-2xl mb-2 block text-gray-400"></i>
                                No documents yet
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_documents as $doc): ?>
                            <tr class="doc-row border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 text-sm">
                                    <span class="font-mono text-xs text-gray-600">
                                        <?php echo htmlspecialchars($doc['document_control_id']); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-900 font-medium">
                                    <?php echo htmlspecialchars($doc['document_name']); ?>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?php echo formatDate($doc['upload_date']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="border-t border-gray-100 px-4 py-2 flex items-center justify-between">
            <span class="text-xs text-gray-500">Page <span id="docCurrentPage">1</span> of <span id="docTotalPages">1</span></span>
            <div class="flex gap-1">
                <button onclick="docPrevPage()" id="docPrevBtn" disabled class="px-2 py-1 text-xs border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"><i class="fas fa-chevron-left"></i></button>
                <button onclick="docNextPage()" id="docNextBtn" class="px-2 py-1 text-xs border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
    
    <!-- Recent Transactions -->
    <div class="card-gradient-header rounded-2xl shadow-xl overflow-hidden">
        <div class="card-header bg-gradient-to-r from-emerald-500 to-teal-600 px-6 py-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-lg flex items-center justify-center">
                        <i class="fas fa-link text-white"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-white">Recent Transactions</h3>
                        <p class="text-emerald-100 text-sm">Latest blockchain activity</p>
                    </div>
                </div>
                <select id="txRowsSelect" onchange="updateTxRows(this.value)" class="text-sm px-3 py-2 bg-white/20 backdrop-blur-sm text-white rounded-lg focus:ring-2 focus:ring-white/30 border border-white/20">
                    <option value="5">5 rows</option>
                    <option value="10" selected>10 rows</option>
                    <option value="25">25 rows</option>
                </select>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table id="recentTxTable" class="w-full">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">Document</th>
                        <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">TX Hash</th>
                        <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recent_transactions)): ?>
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-gray-500">
                                <i class="fas fa-link text-2xl mb-2 block text-gray-400"></i>
                                No blockchain transactions yet
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recent_transactions as $tx): ?>
                            <tr class="tx-row border-b border-gray-100 hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 text-sm">
                                    <span class="font-mono text-xs text-gray-600">
                                        <?php echo htmlspecialchars($tx['document_control_id']); ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-sm">
                                    <a href="https://sepolia.etherscan.io/tx/<?php echo htmlspecialchars($tx['tx_hash']); ?>" 
                                       target="_blank" 
                                       class="font-mono text-xs text-blue-600 hover:text-blue-700 flex items-center gap-1">
                                        <?php echo substr($tx['tx_hash'], 0, 12) . '...'; ?>
                                        <i class="fas fa-external-link-alt text-xs"></i>
                                    </a>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-600"><?php echo formatDate($tx['created_at']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <div class="border-t border-gray-100 px-4 py-2 flex items-center justify-between">
            <span class="text-xs text-gray-500">Page <span id="txCurrentPage">1</span> of <span id="txTotalPages">1</span></span>
            <div class="flex gap-1">
                <button onclick="txPrevPage()" id="txPrevBtn" disabled class="px-2 py-1 text-xs border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"><i class="fas fa-chevron-left"></i></button>
                <button onclick="txNextPage()" id="txNextBtn" class="px-2 py-1 text-xs border border-gray-300 rounded hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
</div>

<!-- Analytics Charts Section -->
<!-- Analytics Charts Section -->
<div class="mt-8">
    <!-- Analytics header removed -->

    <!-- Charts Row: Pie Chart and Line Graph -->
    <div class="grid lg:grid-cols-2 gap-8 mb-8">
        <!-- Document Type Distribution Pie Chart -->
        <div class="card-gradient-header rounded-2xl shadow-xl overflow-hidden">
            <div class="card-header bg-gradient-to-r from-blue-500 to-indigo-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-lg flex items-center justify-center">
                            <i class="fas fa-chart-pie text-white"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-white">Document Type Distribution</h3>
                            <p class="text-blue-100 text-sm">File type breakdown</p>
                        </div>
                    </div>
                    <button onclick="downloadChart('docTypeChart', 'document-distribution')" class="p-2 bg-white/20 backdrop-blur-sm text-white rounded-lg hover:bg-white/30 transition-all duration-300" title="Download Chart">
                        <i class="fas fa-download"></i>
                    </button>
                </div>
            </div>
            <div class="p-4">
                <div class="h-64 md:h-80 relative">
                    <canvas id="docTypeChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Document Activity Line Graph -->
        <div class="card-gradient-header rounded-2xl shadow-xl overflow-hidden">
            <div class="card-header bg-gradient-to-r from-emerald-500 to-green-600 px-6 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-lg flex items-center justify-center">
                            <i class="fas fa-chart-line text-white"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-white">Document Activity</h3>
                            <p class="text-emerald-100 text-sm" id="docActivityDescription">Last 7 days overview</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <select id="docActivityRange" onchange="updateDocActivityChart()" class="text-sm px-3 py-2 bg-white/20 backdrop-blur-sm text-white rounded-lg focus:ring-2 focus:ring-white/30 border border-white/20">
                            <option value="today">Today</option>
                            <option value="7days" selected>Last 7 days</option>
                            <option value="30days">Last 30 days</option>
                            <option value="12weeks">Last 12 weeks</option>
                            <option value="6months">Last 6 months</option>
                            <option value="12months">Last 12 months</option>
                        </select>
                        <button onclick="downloadChart('docByDayChart', 'documents-by-day')" class="p-2 bg-white/20 backdrop-blur-sm text-white rounded-lg hover:bg-white/30 transition-all duration-300" title="Download Chart">
                            <i class="fas fa-download"></i>
                        </button>
                    </div>
                </div>
            </div>
            <div class="p-4">
                <div class="h-64 md:h-80 relative">
                    <canvas id="docByDayChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let docCurrentPage = 1;
let docRowsPerPage = 10;
let txCurrentPage = 1;
let txRowsPerPage = 10;

// Load saved row preferences
function loadRowPreferences() {
    const savedDocs = localStorage.getItem('dashboard_docs_rowsPerPage');
    const savedTx = localStorage.getItem('dashboard_tx_rowsPerPage');
    const savedQueue = localStorage.getItem('dashboard_queue_rowsPerPage');
    if (savedDocs) {
        docRowsPerPage = parseInt(savedDocs);
        document.getElementById('docRowsSelect').value = docRowsPerPage;
    }
    if (savedTx) {
        txRowsPerPage = parseInt(savedTx);
        document.getElementById('txRowsSelect').value = txRowsPerPage;
    }
    if (savedQueue) {
        queueRowsPerPage = parseInt(savedQueue);
    }
}

function updateDocRows(count) {
    docRowsPerPage = parseInt(count);
    localStorage.setItem('dashboard_docs_rowsPerPage', docRowsPerPage);
    docCurrentPage = 1;
    renderDocTable();
}

function renderDocTable() {
    const rows = document.querySelectorAll('#recentDocsTable .doc-row');
    const totalRows = rows.length;
    const totalPages = Math.ceil(totalRows / docRowsPerPage) || 1;
    const start = (docCurrentPage - 1) * docRowsPerPage;
    const end = start + docRowsPerPage;
    
    rows.forEach((row, index) => {
        row.style.display = (index >= start && index < end) ? '' : 'none';
    });
    
    document.getElementById('docCurrentPage').textContent = docCurrentPage;
    document.getElementById('docTotalPages').textContent = totalPages;
    document.getElementById('docPrevBtn').disabled = docCurrentPage <= 1;
    document.getElementById('docNextBtn').disabled = docCurrentPage >= totalPages;
}

function docPrevPage() {
    if (docCurrentPage > 1) { docCurrentPage--; renderDocTable(); }
}

function docNextPage() {
    const rows = document.querySelectorAll('#recentDocsTable .doc-row');
    const totalPages = Math.ceil(rows.length / docRowsPerPage);
    if (docCurrentPage < totalPages) { docCurrentPage++; renderDocTable(); }
}

function updateTxRows(count) {
    txRowsPerPage = parseInt(count);
    localStorage.setItem('dashboard_tx_rowsPerPage', txRowsPerPage);
    txCurrentPage = 1;
    renderTxTable();
}

function renderTxTable() {
    const rows = document.querySelectorAll('#recentTxTable .tx-row');
    const totalRows = rows.length;
    const totalPages = Math.ceil(totalRows / txRowsPerPage) || 1;
    const start = (txCurrentPage - 1) * txRowsPerPage;
    const end = start + txRowsPerPage;
    
    rows.forEach((row, index) => {
        row.style.display = (index >= start && index < end) ? '' : 'none';
    });
    
    document.getElementById('txCurrentPage').textContent = txCurrentPage;
    document.getElementById('txTotalPages').textContent = totalPages;
    document.getElementById('txPrevBtn').disabled = txCurrentPage <= 1;
    document.getElementById('txNextBtn').disabled = txCurrentPage >= totalPages;
}

function txPrevPage() {
    if (txCurrentPage > 1) { txCurrentPage--; renderTxTable(); }
}

function txNextPage() {
    const rows = document.querySelectorAll('#recentTxTable .tx-row');
    const totalPages = Math.ceil(rows.length / txRowsPerPage);
    if (txCurrentPage < totalPages) { txCurrentPage++; renderTxTable(); }
}

// Offline support functions
function forceSync() {
    const btn = event.target.closest('button');
    const originalHtml = btn.innerHTML;
    
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Syncing...';
    btn.disabled = true;
    
    fetch('../api/sync.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Sync completed successfully!', 'success');
                setTimeout(() => location.reload(), 1500);
            } else {
                showNotification('Sync failed. Please try again.', 'error');
            }
        })
        .catch(error => {
            showNotification('Sync error: ' + error.message, 'error');
        })
        .finally(() => {
            btn.innerHTML = originalHtml;
            btn.disabled = false;
        });
}

function refreshQueue() {
    location.reload();
}

function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `fixed top-4 right-4 px-4 py-3 rounded-lg shadow-lg z-50 flex items-center gap-2 ${
        type === 'success' ? 'bg-green-50 text-green-700 border border-green-200' :
        type === 'error' ? 'bg-red-50 text-red-700 border border-red-200' :
        'bg-blue-50 text-blue-700 border border-blue-200'
    }`;
    
    const icon = type === 'success' ? 'fa-check-circle' : 
                 type === 'error' ? 'fa-exclamation-circle' : 
                 'fa-info-circle';
    
    notification.innerHTML = `
        <i class="fas ${icon}"></i>
        <span>${message}</span>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        notification.style.transform = 'translateX(100%)';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

document.addEventListener('DOMContentLoaded', function() {
    loadRowPreferences();
    renderDocTable();
    renderTxTable();
    updateQueuePagination();
});
</script>

<script>
// Chart.js - Analytics
Chart.register(ChartDataLabels);

let charts = {};

const docTypesLabels = <?php echo json_encode(array_map(function($item) { return $item['category'] ?: 'Unknown'; }, $docTypes)); ?>;
const docTypesData = <?php echo json_encode(array_column($docTypes, 'count')); ?>;

const docByDayLabels = <?php echo json_encode(array_column($docByDay, 'date')); ?>;
const docByDayData = <?php echo json_encode(array_column($docByDay, 'count')); ?>;


const colors = {
    blue: '#2563eb',
    green: '#16a34a',
    yellow: '#ca8a04',
    red: '#dc2626',
    purple: '#9333ea',
    orange: '#ea580c',
    pink: '#ec4899',
    gray: '#6b7280'
};

const docTypeColorPalette = [colors.blue, colors.green, colors.purple, colors.orange, colors.yellow, colors.red, colors.gray, colors.pink];
const docTypeColors = docTypesData.length > 0 ? docTypesData.map((_, i) => docTypeColorPalette[i % docTypeColorPalette.length]) : [colors.gray];
const docTypeCtx = document.getElementById('docTypeChart').getContext('2d');
charts.docTypeChart = new Chart(docTypeCtx, {
    type: 'pie',
    data: {
        labels: docTypesLabels.length > 0 ? docTypesLabels : ['No Data'],
        datasets: [{
            data: docTypesData.length > 0 ? docTypesData : [0],
            backgroundColor: docTypeColors,
            borderColor: '#ffffff',
            borderWidth: 1,
            hoverOffset: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: 8 },
        elements: {
            arc: { borderWidth: 1 }
        },
        plugins: {
            legend: {
                position: 'right',
                labels: {
                    usePointStyle: true,
                    pointStyle: 'circle',
                    font: { family: 'Inter', size: 13 },
                    color: '#111827',
                    padding: 12
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.85)',
                titleFont: { size: 14 },
                bodyFont: { size: 13 },
                callbacks: {
                    label: function(context) {
                        const label = context.label || '';
                        const value = context.parsed || 0;
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                        return `${label}: ${value} (${percentage}%)`;
                    }
                }
            },
            datalabels: {
                color: '#ffffff',
                font: { family: 'Inter', size: 12, weight: '600' },
                formatter: (value, ctx) => {
                    const sum = ctx.dataset.data.reduce((a, b) => a + b, 0);
                    const percentage = sum > 0 ? ((value / sum) * 100).toFixed(1) : 0;
                    return percentage > 5 ? `${percentage}%` : '';
                }
            }
        }
    }
});

const docByDayCtx = document.getElementById('docByDayChart').getContext('2d');
// Create subtle gradient for the line area
const docByDayGradient = docByDayCtx.createLinearGradient(0, 0, 0, 400);
docByDayGradient.addColorStop(0, 'rgba(37, 99, 235, 0.18)');
docByDayGradient.addColorStop(1, 'rgba(37, 99, 235, 0.02)');

charts.docByDayChart = new Chart(docByDayCtx, {
    type: 'line',
    data: {
        labels: docByDayLabels.length > 0 ? docByDayLabels : ['No Data'],
        datasets: [{
            label: 'Documents Uploaded',
            data: docByDayData.length > 0 ? docByDayData : [0],
            borderColor: colors.blue,
            backgroundColor: docByDayGradient,
            tension: 0.36,
            fill: true,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBackgroundColor: '#ffffff',
            pointBorderColor: colors.blue,
            pointBorderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: { stepSize: 1, font: { family: 'Inter', size: 11 }, color: '#6b7280' },
                grid: { color: '#f3f4f6' }
            },
            x: {
                ticks: { font: { family: 'Inter', size: 11 }, color: '#6b7280' },
                grid: { display: false }
            }
        },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.85)',
                titleFont: { size: 14 },
                bodyFont: { size: 13 },
                mode: 'index',
                intersect: false,
                padding: 8,
                caretPadding: 6
            },
            datalabels: {
                display: true,
                color: '#1f2937',
                font: { family: 'Inter', size: 11, weight: 'bold' },
                backgroundColor: 'rgba(255, 255, 255, 0.9)',
                borderColor: '#e5e7eb',
                borderWidth: 1,
                padding: 4,
                borderRadius: 4,
                align: 'top',
                offset: 8,
                formatter: (value, context) => {
                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                    const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                    return value > 0 ? `${value} (${percentage}%)` : '';
                }
            }
        }
    }
});

function updateDocActivityChart() {
    const range = document.getElementById('docActivityRange').value;
    const chart = charts.docByDayChart;
    localStorage.setItem('docActivityRange', range);
    chart.data.labels = ['Loading...'];
    chart.data.datasets[0].data = [0];
    chart.update();
    fetch(`../api/document-activity.php?range=${range}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                chart.data.labels = data.data.map(item => item.label);
                chart.data.datasets[0].data = data.data.map(item => item.count);
                chart.update();
                document.getElementById('docActivityDescription').textContent = data.description;
            } else {
                chart.data.labels = ['Error'];
                chart.data.datasets[0].data = [0];
                chart.update();
            }
        })
        .catch(() => {
            chart.data.labels = ['Error'];
            chart.data.datasets[0].data = [0];
            chart.update();
        });
}

function loadDocActivityRange() {
    const savedRange = localStorage.getItem('docActivityRange');
    if (savedRange) {
        document.getElementById('docActivityRange').value = savedRange;
        updateDocActivityChart();
    }
}

function downloadChart(canvasId, filename) {
    const canvas = document.getElementById(canvasId);
    const tempCanvas = document.createElement('canvas');
    const tempCtx = tempCanvas.getContext('2d');
    tempCanvas.width = canvas.width;
    tempCanvas.height = canvas.height;
    tempCtx.fillStyle = '#ffffff';
    tempCtx.fillRect(0, 0, tempCanvas.width, tempCanvas.height);
    tempCtx.drawImage(canvas, 0, 0);
    const url = tempCanvas.toDataURL('image/png', 1.0);
    const link = document.createElement('a');
    link.download = filename + '-' + new Date().toISOString().split('T')[0] + '.png';
    link.href = url;
    link.click();
}

window.charts = charts;

document.addEventListener('DOMContentLoaded', function() {
    loadDocActivityRange();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
