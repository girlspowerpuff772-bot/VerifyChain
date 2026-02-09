<?php
/**
 * Blockchain Explorer - Base44 Design
 */

$pageTitle = 'Documents';
require_once __DIR__ . '/includes/header.php';

require_once __DIR__ . '/../config/blockchain.php';

$pdo = getDBConnection();

// Function to get real blockchain data
function getBlockchainData() {
    $rpcUrl = SEPOLIA_RPC_URL;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $rpcUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'jsonrpc' => '2.0',
        'method' => 'eth_blockNumber',
        'params' => [],
        'id' => 1
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) {
        return ['blockNumber' => null, 'gasPrice' => null, 'error' => $error];
    }

    $result = json_decode($response, true);
    
    if (isset($result['result'])) {
        $blockNumber = hexdec($result['result']);
        
        // Get gas price
        $ch2 = curl_init();
        curl_setopt($ch2, CURLOPT_URL, $rpcUrl);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_POST, true);
        curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode([
            'jsonrpc' => '2.0',
            'method' => 'eth_gasPrice',
            'params' => [],
            'id' => 2
        ]));
        curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch2, CURLOPT_TIMEOUT, 5);

        $gasResponse = curl_exec($ch2);
        $gasError = curl_error($ch2);
        curl_close($ch2);

        $gasPrice = null;
        if (!$gasError && isset(json_decode($gasResponse, true)['result'])) {
            $gasPriceWei = hexdec(json_decode($gasResponse, true)['result']);
            $gasPrice = round($gasPriceWei / 1000000000, 2); // Convert Wei to Gwei
        }

        return ['blockNumber' => $blockNumber, 'gasPrice' => $gasPrice, 'error' => null];
    }
    
    return ['blockNumber' => null, 'gasPrice' => null, 'error' => 'API Error'];
}

// Get real blockchain data
$blockchainData = getBlockchainData();
$latest_block = $blockchainData['blockNumber'] ?? 0;

// Count confirmed transactions from documents table
$stmt = $pdo->query('SELECT COUNT(*) as count FROM documents WHERE blockchain_tx_hash IS NOT NULL AND blockchain_tx_hash != ""');
$total_transactions = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

$stmt = $pdo->query('SELECT COUNT(DISTINCT ipfs_hash) as count FROM documents WHERE ipfs_hash IS NOT NULL AND ipfs_hash != ""');
$ipfs_pinned = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

// Get recent documents with confirmed blockchain transactions only
$stmt = $pdo->query('
    SELECT 
        d.id,
        d.document_control_id, 
        d.document_name,
        d.blockchain_tx_hash,
        d.blockchain_synced,
        d.ipfs_hash,
        d.sha256_hash,
        d.upload_date,
        d.upload_date as tx_created_at,
        CASE WHEN d.blockchain_synced = 1 THEN "confirmed" ELSE "pending" END as tx_status
    FROM documents d 
    WHERE d.blockchain_tx_hash IS NOT NULL AND d.blockchain_tx_hash != ""
    ORDER BY d.upload_date DESC 
    LIMIT 20
');
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Enhanced Transactions Table -->
<div class="card-gradient-header rounded-2xl shadow-xl overflow-hidden">
    <div class="card-header bg-gradient-to-r from-blue-500 to-indigo-600 px-6 py-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-white/20 backdrop-blur-sm rounded-lg flex items-center justify-center">
                    <i class="fas fa-list text-white"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-white">Recent Transactions</h3>
                    <p class="text-blue-100 text-sm">Latest blockchain activity</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <input type="text" id="searchInput" placeholder="Search transactions..." 
                       class="px-4 py-2 rounded-lg border border-white/20 bg-white/10 backdrop-blur-sm text-white placeholder-white/70 focus:outline-none focus:ring-2 focus:ring-white/30">
                <button onclick="searchTransactions()" 
                        class="px-6 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white rounded-xl font-bold transition-all duration-300 text-base hover:shadow-xl transform hover:-translate-y-1 flex items-center gap-3">
                    <i class="fas fa-search"></i>
                    <span>Search</span>
                </button>
                <select id="rowsPerPage" onchange="updateRowsPerPage()" class="px-3 py-2 rounded-lg border border-white/20 bg-white/10 backdrop-blur-sm text-white placeholder-white/70 focus:outline-none focus:ring-2 focus:ring-white/30">
                    <option value="5">5 rows</option>
                    <option value="10">10 rows</option>
                    <option value="25" selected>25 rows</option>
                    <option value="50">50 rows</option>
                </select>
            </div>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Document ID</th>
                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Document name</th>
                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th class="px-6 py-4 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-link text-4xl mb-4 block text-gray-400"></i>
                            <h4 class="text-lg font-medium text-gray-900 mb-2">No blockchain transactions yet</h4>
                            <p class="text-gray-600">Upload documents to see them appear here with their blockchain transactions</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 text-sm font-mono text-gray-600">
                                <?php echo htmlspecialchars($tx['document_control_id']); ?>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900"><?php echo htmlspecialchars(substr($tx['document_name'], 0, 30)); ?></div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600"><?php echo formatDate($tx['tx_created_at']); ?></td>
                            <td class="px-6 py-4 text-sm">
                                <div class="flex items-center gap-2">
                                    <a href="https://sepolia.etherscan.io/tx/<?php echo htmlspecialchars($tx['blockchain_tx_hash']); ?>" 
                                       target="_blank" 
                                       class="inline-flex items-center px-3 py-1 rounded-md text-xs font-medium bg-blue-100 text-blue-800 hover:bg-blue-200 transition-colors">
                                        <i class="fas fa-external-link-alt mr-1"></i>
                                        See on Blockchain
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <div class="border-t border-gray-200 px-6 py-3 flex items-center justify-between bg-white">
        <div class="text-sm text-gray-500">
            Showing <span id="showingStart">1</span>-<span id="showingEnd">25</span> of <span id="totalRows">0</span>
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
// Pagination variables
let currentPage = 1;
let filteredRows = [];

// Load saved preferences and state
function loadSavedState() {
    // Load row preference
    const savedRowsPerPage = localStorage.getItem('blockchain_rowsPerPage');
    if (savedRowsPerPage) {
        document.getElementById('rowsPerPage').value = savedRowsPerPage;
    }
    
    // Load current page
    const savedCurrentPage = localStorage.getItem('blockchain_currentPage');
    if (savedCurrentPage) {
        currentPage = parseInt(savedCurrentPage);
    }
    
    // Load search term
    const savedSearch = localStorage.getItem('blockchain_search') || '';
    document.getElementById('searchInput').value = savedSearch;
}

// Save current state to localStorage
function saveState() {
    localStorage.setItem('blockchain_rowsPerPage', document.getElementById('rowsPerPage').value);
    localStorage.setItem('blockchain_currentPage', currentPage.toString());
    localStorage.setItem('blockchain_search', document.getElementById('searchInput').value);
}

// Update rows per page
function updateRowsPerPage() {
    currentPage = 1; // Reset to first page when changing rows per page
    filterTable();
    saveState();
}

// Filter table based on search with pagination
function filterTable() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#blockchainTable tbody tr');
    
    filteredRows = [];
    
    rows.forEach(row => {
        // Skip the "No transactions found" row
        if (row.cells.length === 1 && row.cells[0].colSpan === 4) {
            row.style.display = 'none';
            return;
        }
        
        const text = row.textContent.toLowerCase();
        if (text.includes(searchTerm)) {
            filteredRows.push(row);
        }
        row.style.display = 'none';
    });
    
    // Reset to first page when filtering
    currentPage = 1;
    renderPagination();
    
    // Save state after filtering
    saveState();
    
    // Show "No transactions found" if no results
    if (filteredRows.length === 0) {
        rows.forEach(row => {
            if (row.cells.length === 1 && row.cells[0].colSpan === 4) {
                row.style.display = '';
            }
        });
    }
}

// Render pagination
function renderPagination() {
    const rowsPerPage = parseInt(document.getElementById('rowsPerPage').value);
    const totalRows = filteredRows.length;
    const totalPages = Math.ceil(totalRows / rowsPerPage) || 1;
    const start = (currentPage - 1) * rowsPerPage;
    const end = start + rowsPerPage;
    
    // Hide all filtered rows first
    filteredRows.forEach((row, index) => {
        row.style.display = index >= start && index < end ? '' : 'none';
    });
    
    // Update pagination info
    document.getElementById('showingStart').textContent = totalRows > 0 ? start + 1 : 0;
    document.getElementById('showingEnd').textContent = Math.min(end, totalRows);
    document.getElementById('totalRows').textContent = totalRows;
    document.getElementById('currentPage').textContent = currentPage;
    document.getElementById('totalPages').textContent = totalPages;
    
    // Update button states
    document.getElementById('prevBtn').disabled = currentPage === 1;
    document.getElementById('nextBtn').disabled = currentPage === totalPages || totalPages === 0;
}

// Navigation functions
function prevPage() {
    if (currentPage > 1) {
        currentPage--;
        renderPagination();
        saveState();
    }
}

function nextPage() {
    const totalPages = Math.ceil(filteredRows.length / parseInt(document.getElementById('rowsPerPage').value));
    if (currentPage < totalPages) {
        currentPage++;
        renderPagination();
        saveState();
    }
}

// Enhanced search function
function searchTransactions() {
    filterTable();
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Give table an ID for easier selection
    const table = document.querySelector('table');
    if (table) {
        table.id = 'blockchainTable';
    }
    
    // Load saved state
    loadSavedState();
    
    // Initial filter and render
    filterTable();
    
    // Add real-time search
    document.getElementById('searchInput').addEventListener('input', function() {
        currentPage = 1; // Reset to first page on search
        filterTable();
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
