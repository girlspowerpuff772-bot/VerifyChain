<?php
/**
 * System Logs - Base44 Design
 */

$pageTitle = 'VerifyChain - System Logs';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();

// Get filter parameters
$user_type_filter = $_GET['user_type'] ?? '';
$action_filter = $_GET['action'] ?? '';
$search = $_GET['search'] ?? '';

$query = 'SELECT a.*,
    COALESCE(adm.username, CONCAT(TRIM(f.first_name), " ", TRIM(f.last_name)), f.username) AS uploader_name
    FROM audit_logs a
    LEFT JOIN admin adm ON adm.id = a.user_id AND a.user_type = "admin"
    LEFT JOIN faculty f ON f.id = a.user_id AND a.user_type = "faculty"
    WHERE 1=1';
if ($user_type_filter) {
    $query .= ' AND a.user_type = :user_type';
}
if ($action_filter) {
    $query .= ' AND a.action = :action';
}
if ($search) {
    $query .= ' AND (a.description LIKE :search OR adm.username LIKE :search OR CONCAT(TRIM(f.first_name), " ", TRIM(f.last_name)) LIKE :search OR f.username LIKE :search)';
}
$query .= ' ORDER BY a.created_at DESC LIMIT 100';

$stmt = $pdo->prepare($query);
if ($user_type_filter) $stmt->bindValue(':user_type', $user_type_filter);
if ($action_filter) $stmt->bindValue(':action', $action_filter);
if ($search) $stmt->bindValue(':search', "%$search%");
$stmt->execute();
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Page Header -->
<div class="mb-6">
    <h1 class="text-xl font-semibold text-gray-900 mb-1 flex items-center gap-2">
        <i class="fas fa-clipboard-list text-blue-600"></i>
        System Logs
    </h1>
    <p class="text-sm text-gray-500">Monitor system activity and user actions</p>
</div>

<!-- Filters Card -->
<div class="bg-white border border-gray-200 rounded-lg p-4 mb-6">
    <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
            <label for="action" class="block text-sm font-medium text-gray-700 mb-2">Action</label>
            <select name="action" id="action" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all bg-white">
                <option value="">All Actions</option>
                <option value="LOGIN" <?php echo $action_filter === 'LOGIN' ? 'selected' : ''; ?>>Login</option>
                <option value="LOGOUT" <?php echo $action_filter === 'LOGOUT' ? 'selected' : ''; ?>>Logout</option>
                <option value="DOCUMENT_UPLOAD" <?php echo $action_filter === 'DOCUMENT_UPLOAD' ? 'selected' : ''; ?>>Document Upload</option>
                <option value="DOCUMENT_DOWNLOAD" <?php echo $action_filter === 'DOCUMENT_DOWNLOAD' ? 'selected' : ''; ?>>Document Download</option>
                <option value="DOCUMENT_DELETE" <?php echo $action_filter === 'DOCUMENT_DELETE' ? 'selected' : ''; ?>>Document Delete</option>
                <option value="USER_CREATE" <?php echo $action_filter === 'USER_CREATE' ? 'selected' : ''; ?>>User Create</option>
                <option value="USER_UPDATE" <?php echo $action_filter === 'USER_UPDATE' ? 'selected' : ''; ?>>User Update</option>
                <option value="USER_DELETE" <?php echo $action_filter === 'USER_DELETE' ? 'selected' : ''; ?>>User Delete</option>
            </select>
        </div>
        
        <div>
            <label for="search" class="block text-sm font-medium text-gray-700 mb-2">Search</label>
            <input type="text" name="search" id="search" value="<?php echo htmlspecialchars($search); ?>" 
                   class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all bg-white text-gray-900" 
                   placeholder="Search logs...">
        </div>
        
        <div class="flex items-end gap-2">
            <button type="submit" class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded-lg font-medium transition-all">
                <i class="fas fa-filter mr-2"></i>Filter
            </button>
            <a href="?" class="px-4 py-2 border border-gray-300 hover:bg-gray-50 text-gray-700 text-sm rounded-lg font-medium transition-all" title="Clear filters">
                <i class="fas fa-times"></i>
            </a>
        </div>
    </form>
</div>

<!-- Logs Table -->
<div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
    <div class="border-b border-gray-100 p-4 flex items-center justify-between">
        <h3 class="text-base font-semibold text-gray-900">Activity Logs</h3>
        <select id="rowsPerPage" onchange="updatePagination()" class="text-xs px-2 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
            <option value="5">5 rows</option>
            <option value="10">10 rows</option>
            <option value="25" selected>25 rows</option>
            <option value="50">50 rows</option>
        </select>
    </div>
    <div class="overflow-x-auto">
        <table id="logsTable" class="w-full">
            <thead>
                <tr class="bg-gray-50">
                    <th class="text-xs font-semibold text-gray-500 uppercase text-left px-4 py-3">Timestamp</th>
                    <th class="text-xs font-semibold text-gray-500 uppercase text-left px-4 py-3">User</th>
                    <th class="text-xs font-semibold text-gray-500 uppercase text-left px-4 py-3">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($logs) > 0): ?>
                    <?php foreach ($logs as $index => $log): ?>
                        <tr class="table-row <?php echo ($index % 2 === 0) ? 'bg-white' : 'bg-gray-50'; ?> border-b border-gray-100 hover:bg-gray-100 transition-colors">
                            <td class="px-4 py-3 text-sm text-gray-600">
                                <?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900"><?php 
                                $name = $log['uploader_name'] ?? $log['user_name'] ?? 'N/A';
                                echo htmlspecialchars($name); 
                            ?></td>
                            <td class="px-4 py-3">
                                <?php
                                $actionColors = [
                                    'LOGIN' => 'text-blue-700',
                                    'LOGOUT' => 'text-gray-700',
                                    'DOCUMENT_UPLOAD' => 'text-green-700',
                                    'DOCUMENT_DOWNLOAD' => 'text-indigo-700',
                                    'DOCUMENT_DELETE' => 'text-red-700',
                                    'USER_CREATE' => 'text-green-700',
                                    'USER_UPDATE' => 'text-blue-700',
                                    'USER_DELETE' => 'text-red-700'
                                ];
                                $actionColor = $actionColors[$log['action']] ?? 'text-gray-700';
                                ?>
                                <span class="text-xs font-medium <?php echo $actionColor; ?>">
                                    <?php echo htmlspecialchars($log['action']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="px-4 py-12">
                            <div class="flex flex-col items-center justify-center text-center">
                                <i class="fas fa-clipboard-list text-gray-300 text-5xl mb-4"></i>
                                <p class="text-base font-medium text-gray-900 mb-2">No logs found</p>
                                <p class="text-sm text-gray-600">Try adjusting your filters or search criteria</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="border-t border-gray-200 px-4 py-3 flex items-center justify-between">
        <div class="text-sm text-gray-500">
            Showing <span id="showingStart">1</span>-<span id="showingEnd">25</span> of <span id="totalRows"><?php echo count($logs); ?></span>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="prevPage()" id="prevBtn" disabled class="px-3 py-1.5 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                <i class="fas fa-chevron-left mr-1"></i>Previous
            </button>
            <span class="text-sm text-gray-600">Page <span id="currentPage">1</span> of <span id="totalPages">1</span></span>
            <button onclick="nextPage()" id="nextBtn" class="px-3 py-1.5 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                Next<i class="fas fa-chevron-right ml-1"></i>
            </button>
        </div>
    </div>
</div>

<script>
let currentPage = 1;
let rowsPerPage = 25;

// Load saved row preference
function loadRowPreference() {
    const saved = localStorage.getItem('logs_rowsPerPage');
    if (saved) {
        rowsPerPage = parseInt(saved);
        document.getElementById('rowsPerPage').value = rowsPerPage;
    }
}

function updatePagination() {
    rowsPerPage = parseInt(document.getElementById('rowsPerPage').value);
    localStorage.setItem('logs_rowsPerPage', rowsPerPage);
    currentPage = 1;
    renderTable();
}

function renderTable() {
    const rows = document.querySelectorAll('#logsTable .table-row');
    const totalRows = rows.length;
    const totalPages = Math.ceil(totalRows / rowsPerPage) || 1;
    
    const start = (currentPage - 1) * rowsPerPage;
    const end = start + rowsPerPage;
    
    rows.forEach((row, index) => {
        row.style.display = (index >= start && index < end) ? '' : 'none';
    });
    
    document.getElementById('showingStart').textContent = totalRows > 0 ? start + 1 : 0;
    document.getElementById('showingEnd').textContent = Math.min(end, totalRows);
    document.getElementById('totalRows').textContent = totalRows;
    document.getElementById('currentPage').textContent = currentPage;
    document.getElementById('totalPages').textContent = totalPages;
    
    document.getElementById('prevBtn').disabled = currentPage <= 1;
    document.getElementById('nextBtn').disabled = currentPage >= totalPages;
}

function prevPage() {
    if (currentPage > 1) {
        currentPage--;
        renderTable();
    }
}

function nextPage() {
    const rows = document.querySelectorAll('#logsTable .table-row');
    const totalPages = Math.ceil(rows.length / rowsPerPage);
    if (currentPage < totalPages) {
        currentPage++;
        renderTable();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    loadRowPreference();
    renderTable();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
