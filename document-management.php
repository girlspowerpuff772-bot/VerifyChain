<?php
/**
 * Admin Manage Documents - Base44 Design
 */

$pageTitle = 'VerifyChain - Manage Documents';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();

// Helper function to format file types
function formatFileType($fileType) {
    $fileType = strtolower($fileType);
    
    if (strpos($fileType, 'pdf') !== false) {
        return 'PDF Document';
    } elseif (strpos($fileType, 'doc') !== false && strpos($fileType, 'docx') !== false) {
        return 'Word Document';
    } elseif (strpos($fileType, 'doc') !== false) {
        return 'Word Document';
    } elseif (strpos($fileType, 'xls') !== false || strpos($fileType, 'xlsx') !== false) {
        return 'Excel Spreadsheet';
    } elseif (strpos($fileType, 'ppt') !== false || strpos($fileType, 'pptx') !== false) {
        return 'PowerPoint Presentation';
    } elseif (strpos($fileType, 'jpg') !== false || strpos($fileType, 'jpeg') !== false) {
        return 'JPEG Image';
    } elseif (strpos($fileType, 'png') !== false) {
        return 'PNG Image';
    } elseif (strpos($fileType, 'gif') !== false) {
        return 'GIF Image';
    } elseif (strpos($fileType, 'bmp') !== false) {
        return 'Bitmap Image';
    } elseif (strpos($fileType, 'svg') !== false) {
        return 'SVG Image';
    } elseif (strpos($fileType, 'webp') !== false) {
        return 'WebP Image';
    } elseif (strpos($fileType, 'text') !== false) {
        return 'Text File';
    } else {
        return 'Other File';
    }
}

// Helper function to remove file extension
function removeFileExtension($filename) {
    $lastDot = strrpos($filename, '.');
    if ($lastDot !== false) {
        return substr($filename, 0, $lastDot);
    }
    return $filename;
}

function truncateFilename($filename, $maxLength = 20) {
    $cleanName = removeFileExtension($filename);
    if (strlen($cleanName) > $maxLength) {
        return substr($cleanName, 0, $maxLength) . '...';
    }
    return $cleanName;
}

// Get all documents with filters
$search = $_GET['search'] ?? '';
$availability_filter = $_GET['availability'] ?? '';

$query = "SELECT d.*, COALESCE(d.document_category, d.category) AS category, a.username as uploaded_by_username, t.status as blockchain_status
    FROM documents d 
    LEFT JOIN admin a ON d.uploaded_by = a.id 
    LEFT JOIN transactions t ON d.id = t.document_id
    WHERE 1=1";

if ($search) {
    $query .= " AND (d.document_name LIKE :search OR d.document_control_id LIKE :search)";
}
if ($availability_filter) {
    $query .= " AND d.availability = :availability";
}

$query .= " ORDER BY d.upload_date DESC LIMIT 50";

$stmt = $pdo->prepare($query);
if ($search) $stmt->bindValue(':search', "%$search%");
if ($availability_filter) $stmt->bindValue(':availability', $availability_filter);
$stmt->execute();
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Success/Error Messages -->
<?php if (isset($_GET['success'])): ?>
    <div class="mb-4 p-3 rounded-lg bg-green-50 border border-green-200 text-green-700 flex items-center gap-2 text-sm">
        <i class="fas fa-check-circle"></i>
        <span><?php echo htmlspecialchars($_GET['success']); ?></span>
    </div>
<?php endif; ?>
<?php if (isset($_GET['error'])): ?>
    <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 flex items-center gap-2 text-sm">
        <i class="fas fa-exclamation-circle"></i>
        <span><?php echo htmlspecialchars($_GET['error']); ?></span>
    </div>
<?php endif; ?>

<!-- Page Header with Action Buttons -->
<div class="mb-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-gray-900 mb-1 flex items-center gap-2">
                <i class="fas fa-folder-open text-blue-600"></i>
                Manage Documents
            </h1>
            <p class="text-sm text-gray-500">Verify and manage all documents in the system</p>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="showAddDocumentModal()" 
                    class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm rounded-lg font-medium transition-colors flex items-center gap-2">
                <i class="fas fa-plus"></i>
                Add Document
            </button>
            <button onclick="showVerifyDocumentModal()" 
                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded-lg font-medium transition-colors flex items-center gap-2">
                <i class="fas fa-shield-check"></i>
                Verify Document
            </button>
        </div>
    </div>
</div>

<!-- Search and Filters -->
<div class="bg-white border border-gray-200 rounded-lg p-4 mb-6">
    <div class="flex flex-wrap items-center gap-4">
        <div class="flex-1 min-w-[200px]">
            <div class="relative">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" id="searchInput" value="<?php echo htmlspecialchars($search); ?>" 
                       class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors" 
                       placeholder="Search documents..." onkeyup="filterTable()">
            </div>
        </div>
        
        <div>
            <select id="availabilityFilter" onchange="checkFilters(); filterTable();" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors bg-white">
                <option value="">All Availability</option>
                <option value="public" <?php echo $availability_filter === 'public' ? 'selected' : ''; ?>>Public</option>
                <option value="private" <?php echo $availability_filter === 'private' ? 'selected' : ''; ?>>Private</option>
            </select>
        </div>
        
        <div>
            <select id="rowsPerPage" onchange="updateRowsPerPage()" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 bg-white">
                <option value="5">5 rows</option>
                <option value="10">10 rows</option>
                <option value="25" selected>25 rows</option>
                <option value="50">50 rows</option>
            </select>
        </div>
        
        <button type="button" id="clearFiltersBtn" onclick="clearFilters()" style="display: none;" class="px-4 py-2 border border-gray-300 hover:bg-gray-50 text-gray-700 rounded-lg font-medium transition-colors">
            <i class="fas fa-times mr-1"></i>Clear
        </button>
    </div>
</div>

<!-- Documents Table -->
<div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
    <div class="overflow-x-auto">
        <table id="documentsTable" class="w-full">
                    <thead>
                <tr class="bg-gray-50">
                    <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">Control ID</th>
                    <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3" style="width: 220px;">File Name</th>
                    <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">Upload Date</th>
                    <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">Category</th>
                    <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">Availability</th>
                    <th class="text-xs font-medium text-gray-500 uppercase text-left px-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                <?php if (count($documents) > 0): ?>
                            <?php foreach ($documents as $doc): 
                                // Check actual sync status from documents table
                                if ($doc['ipfs_synced'] && $doc['blockchain_synced']) {
                                    $docStatus = 'verified';
                                } elseif ($doc['ipfs_hash'] || $doc['blockchain_tx_hash']) {
                                    $docStatus = 'verified'; // Has hashes, consider verified
                                } else {
                                    $docStatus = 'pending';
                                }
                            ?>
                        <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors" data-availability="<?php echo htmlspecialchars($doc['availability'] ?? ''); ?>" data-status="<?php echo htmlspecialchars($docStatus); ?>">
                            <td class="px-4 py-3 text-sm font-mono text-gray-600"><?php echo htmlspecialchars(substr($doc['document_control_id'], 0, 12)); ?></td>
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                <span class="truncate-filename" title="<?php echo htmlspecialchars(removeFileExtension($doc['document_name'])); ?>">
                                    <?php echo htmlspecialchars(removeFileExtension($doc['document_name'])); ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600"><?php echo date('M d, Y', strtotime($doc['upload_date'])); ?></td>
                            <td class="px-4 py-3">
                                <select class="text-xs px-2.5 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white font-medium" 
                                        onchange="updateCategory(<?php echo $doc['id']; ?>, this.value)">
                                    <option value="" <?php echo empty($doc['category']) ? 'selected' : ''; ?>>-- Select Category --</option>
                                    <option value="Announcement" <?php echo $doc['category'] === 'Announcement' ? 'selected' : ''; ?>>📢 Announcement</option>
                                    <option value="Meeting" <?php echo $doc['category'] === 'Meeting' ? 'selected' : ''; ?>>🤝 Meeting</option>
                                    <option value="Routing Slip" <?php echo $doc['category'] === 'Routing Slip' ? 'selected' : ''; ?>>📋 Routing Slip</option>
                                    <option value="College Documents" <?php echo $doc['category'] === 'College Documents' ? 'selected' : ''; ?>>🎓 College Documents</option>
                                </select>
                            </td>
                            <td class="px-4 py-3">
                                <select class="text-xs px-2.5 py-1.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white font-medium" 
                                        onchange="updateAvailability(<?php echo $doc['id']; ?>, this.value)">
                                    <option value="public" <?php echo $doc['availability'] === 'public' ? 'selected' : ''; ?>>Public</option>
                                    <option value="private" <?php echo $doc['availability'] === 'private' ? 'selected' : ''; ?>>Private</option>
                                </select>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1">
                                    <button onclick="downloadDocument(<?php echo $doc['id']; ?>)" 
                                            class="p-2 text-green-600 hover:bg-green-50 rounded-lg transition-colors" 
                                            title="Download">
                                        <i class="fas fa-download text-sm"></i>
                                    </button>
                                </div>
                            </td>
                                </tr>
                            <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">No documents found</td>
                    </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
    </div>
    
    <!-- Pagination -->
    <div class="border-t border-gray-200 px-4 py-3 flex items-center justify-between">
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
let currentPage = 1;
function updateAvailability(docId, availability) {
    // Update document availability via API
    fetch('<?php echo url('api/update-document-availability.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            documentId: docId,
            availability: availability,
            userId: <?php echo $_SESSION['user_id']; ?>,
            userRole: 'admin'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success notification
            showNotification('Availability updated successfully', 'success');
        } else {
            showNotification('Failed to update: ' + (data.error || 'Unknown error'), 'error');
            // Reload to reset the dropdown
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error updating availability:', error);
        showNotification('Network error. Please try again.', 'error');
        location.reload();
    });
}

function updateCategory(docId, category) {
    fetch('<?php echo url('api/update-document-category.php'); ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            documentId: docId,
            category: category,
            userId: <?php echo $_SESSION['user_id']; ?>,
            userRole: 'admin'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification('Category updated successfully', 'success');
            // Update the select element visually without page reload
            const selectElement = document.querySelector(`select[onchange="updateCategory(${docId}, this.value)"]`);
            if (selectElement) {
                selectElement.value = category;
            }
        } else {
            showNotification('Failed to update: ' + (data.error || 'Unknown error'), 'error');
            // Don't reload the page on error, just show the error
        }
    })
    .catch(error => {
        console.error('Error updating category:', error);
        showNotification('Network error. Please try again.', 'error');
        // Don't reload the page on network error
    });
}


function downloadDocument(docId) {
    window.location.href = '<?php echo url('api/download-document.php?id='); ?>' + docId;
}

// Check if filters are active and show/hide clear button
function checkFilters() {
    const availability = document.getElementById('availabilityFilter').value;
    const clearBtn = document.getElementById('clearFiltersBtn');
    
    if (availability) {
        clearBtn.style.display = 'block';
    } else {
        clearBtn.style.display = 'none';
    }
}

// Clear all filters
function clearFilters() {
    document.getElementById('searchInput').value = '';
    document.getElementById('availabilityFilter').value = '';
    document.getElementById('clearFiltersBtn').style.display = 'none';
    currentPage = 1; // Reset to first page when clearing filters
    filterTable();
    saveState(); // Save state after clearing filters
}

// Filter table based on search and filters with pagination
let filteredRows = [];

// Load saved preferences and state
function loadSavedState() {
    // Load row preference
    const savedRowsPerPage = localStorage.getItem('documents_rowsPerPage');
    if (savedRowsPerPage) {
        document.getElementById('rowsPerPage').value = savedRowsPerPage;
    }
    
    // Load current page
    const savedCurrentPage = localStorage.getItem('documents_currentPage');
    if (savedCurrentPage) {
        currentPage = parseInt(savedCurrentPage);
    }
    
    // Load filters from URL parameters or localStorage
    const urlParams = new URLSearchParams(window.location.search);
    
    // Load search term
    const searchTerm = urlParams.get('search') || localStorage.getItem('documents_search') || '';
    document.getElementById('searchInput').value = searchTerm;
    
    // Load availability filter
    const availabilityFilter = urlParams.get('availability') || localStorage.getItem('documents_availability') || '';
    document.getElementById('availabilityFilter').value = availabilityFilter;
    
    // Update clear button visibility
    checkFilters();
}

// Save current state to localStorage and URL
function saveState() {
    // Save to localStorage
    localStorage.setItem('documents_rowsPerPage', document.getElementById('rowsPerPage').value);
    localStorage.setItem('documents_currentPage', currentPage.toString());
    localStorage.setItem('documents_search', document.getElementById('searchInput').value);
    localStorage.setItem('documents_availability', document.getElementById('availabilityFilter').value);
    
    // Update URL parameters without page reload
    const url = new URL(window.location);
    url.searchParams.set('search', document.getElementById('searchInput').value);
    url.searchParams.set('availability', document.getElementById('availabilityFilter').value);
    url.searchParams.set('page', currentPage.toString());
    url.searchParams.set('rows', document.getElementById('rowsPerPage').value);
    
    // Update browser history
    window.history.replaceState({}, '', url);
}

function loadRowPreference() {
    // This function is now integrated into loadSavedState()
    loadSavedState();
}

function filterTable() {
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();
    const availabilityFilter = document.getElementById('availabilityFilter').value;
    const rows = document.querySelectorAll('#documentsTable tbody tr');
    
    filteredRows = [];
    
    rows.forEach(row => {
        // Skip the "No documents found" row
        if (row.cells.length === 1 && row.cells[0].colSpan === 6) {
            row.style.display = 'none';
            return;
        }
        
        const controlId = row.cells[0]?.textContent.toLowerCase() || '';
        const docName = row.cells[1]?.textContent.toLowerCase() || '';
        const rowAvailability = row.getAttribute('data-availability') || '';
        
        const matchesSearch = !searchTerm || docName.includes(searchTerm) || controlId.includes(searchTerm);
        const matchesAvailability = !availabilityFilter || rowAvailability === availabilityFilter;
        
        if (matchesSearch && matchesAvailability) {
            filteredRows.push(row);
        }
        row.style.display = 'none';
    });
    
    // Reset to first page when filtering
    currentPage = 1;
    renderPagination();
    
    // Save state after filtering
    saveState();
    
    // Show "No documents found" if no results
    if (filteredRows.length === 0) {
        rows.forEach(row => {
            if (row.cells.length === 1 && row.cells[0].colSpan === 6) {
                row.style.display = '';
            }
        });
    }
}

function renderPagination() {
    const rowsPerPage = parseInt(document.getElementById('rowsPerPage').value);
    const totalRows = filteredRows.length;
    const totalPages = Math.ceil(totalRows / rowsPerPage) || 1;
    const start = (currentPage - 1) * rowsPerPage;
    const end = start + rowsPerPage;
    
    // Hide all filtered rows first
    filteredRows.forEach((row, index) => {
        row.style.display = (index >= start && index < end) ? '' : 'none';
    });
    
    // Update pagination info
    document.getElementById('showingStart').textContent = totalRows > 0 ? start + 1 : 0;
    document.getElementById('showingEnd').textContent = totalRows > 0 ? Math.min(end, totalRows) : 0;
    document.getElementById('totalRows').textContent = totalRows;
    document.getElementById('currentPage').textContent = currentPage;
    document.getElementById('totalPages').textContent = totalPages;
    
    // Update pagination buttons
    document.getElementById('prevBtn').disabled = currentPage <= 1 || totalRows === 0;
    document.getElementById('nextBtn').disabled = currentPage >= totalPages || totalRows === 0;
}

function prevPage() {
    if (currentPage > 1) {
        currentPage--;
        renderPagination();
        saveState(); // Save state after page change
    }
}

function nextPage() {
    const rowsPerPage = parseInt(document.getElementById('rowsPerPage').value);
    const totalPages = Math.ceil(filteredRows.length / rowsPerPage);
    if (currentPage < totalPages && filteredRows.length > 0) {
        currentPage++;
        renderPagination();
        saveState(); // Save state after page change
    }
}

function updateRowsPerPage() {
    localStorage.setItem('documents_rowsPerPage', document.getElementById('rowsPerPage').value);
    currentPage = 1; // Reset to first page when changing rows per page
    filterTable(); // This will populate filteredRows and then call renderPagination()
}

// Modal Management Functions
document.addEventListener('DOMContentLoaded', function() {
    console.log('Document Modals initialized - Ready for use');
    console.log('Add Document Modal ID:', document.getElementById('addDocumentModal') ? 'Found' : 'Not Found');
    console.log('Verify Document Modal ID:', document.getElementById('verifyDocumentModal') ? 'Found' : 'Not Found');
});

function showAddDocumentModal() {
    const modal = document.getElementById('addDocumentModal');
    if (!modal) {
        console.error('Add Document Modal not found in DOM');
        alert('Error: Add Document Modal not found');
        return;
    }
    
    // Ensure the modal is visible
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    modal.style.visibility = 'visible';
    modal.style.pointerEvents = 'auto';
    
    // Initialize upload functionality
    initializeModalUpload();
    
    console.log('✓ Add Document Modal opened successfully');
}

function closeAddDocumentModal() {
    const modal = document.getElementById('addDocumentModal');
    if (!modal) return;
    
    modal.classList.add('hidden');
    modal.style.display = 'none';
    modal.style.visibility = 'hidden';
    modal.style.pointerEvents = 'none';
    
    // Clear selection when closing
    clearModalFileSelection();
    
    console.log('Add Document Modal closed');
}

function showVerifyDocumentModal() {
    const modal = document.getElementById('verifyDocumentModal');
    if (!modal) {
        console.error('Verify Document Modal not found');
        alert('Error: Verify Document Modal not found');
        return;
    }
    
    // Ensure the modal is visible
    modal.classList.remove('hidden');
    modal.style.display = 'flex';
    modal.style.visibility = 'visible';
    modal.style.pointerEvents = 'auto';
    
    // Re-initialize event listeners to ensure they're attached
    initializeModalEventListeners();
    
    console.log('Verify Document Modal opened successfully');
}

function closeVerifyDocumentModal() {
    const modal = document.getElementById('verifyDocumentModal');
    if (!modal) return;
    
    modal.classList.add('hidden');
    modal.style.display = 'none';
    modal.style.visibility = 'hidden';
    modal.style.pointerEvents = 'none';
    
    // Clear verification results when closing
    const resultDisplay = document.getElementById('modalVerifyResults');
    if (resultDisplay) {
        resultDisplay.style.display = 'none';
    }
    
    const fileResults = document.getElementById('modalVerifyFileResults');
    if (fileResults) {
        fileResults.innerHTML = '';
    }
    
    // Clear file input
    const fileInput = document.getElementById('modalVerifyFileInput');
    if (fileInput) {
        fileInput.value = '';
    }
    
    console.log('Verify Document Modal closed');
}

// Add Document Upload Functionality
const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10MB
const ALLOWED_TYPES = {
    'application/pdf': 'PDF',
    'application/msword': 'DOC',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document': 'DOCX',
    'application/vnd.ms-excel': 'XLS',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet': 'XLSX',
    'application/vnd.ms-powerpoint': 'PPT',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation': 'PPTX',
    'image/jpeg': 'JPEG',
    'image/png': 'PNG',
    'image/gif': 'GIF',
    'text/plain': 'TXT'
};

let modalSelectedFiles = [];
let modalUploadStartTime = null;
let modalUploadTimer = null;

function initializeModalUpload() {
    const uploadArea = document.getElementById('modalUploadArea');
    const fileInput = document.getElementById('modalFileInput');
    
    // Setup drag and drop
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, preventDefaults, false);
    });
    
    ['dragenter', 'dragover'].forEach(eventName => {
        uploadArea.addEventListener(eventName, () => {
            uploadArea.classList.add('border-green-500', 'bg-green-50', 'scale-105');
        }, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, () => {
            uploadArea.classList.remove('border-green-500', 'bg-green-50', 'scale-105');
        }, false);
    });
    
    uploadArea.addEventListener('drop', handleModalDrop, false);
    fileInput.addEventListener('change', function() {
        showModalFileSelection(this.files);
    });
    
    function canEnableModalUpload() {
        const hasFile = modalSelectedFiles && modalSelectedFiles.length > 0;
        const hasTitle = document.getElementById('modalDocumentTitle').value.trim().length > 0;
        const hasAvailability = document.getElementById('modalAvailabilitySelect').value && document.getElementById('modalAvailabilitySelect').value.length > 0;
        const hasCategory = document.getElementById('modalDocumentCategory').value && document.getElementById('modalDocumentCategory').value.length > 0;
        
        // Additional validation for Routing Slip
        const category = document.getElementById('modalDocumentCategory').value;
        if (category === 'Routing Slip') {
            const hasFaculty = selectedFacultyMembers.length > 0;
            return hasFile && hasTitle && hasAvailability && hasCategory && hasFaculty;
        }
        
        return hasFile && hasTitle && hasAvailability && hasCategory;
    }
    
    // Availability select handler
    document.getElementById('modalAvailabilitySelect').addEventListener('change', function() {
        const uploadBtn = document.getElementById('modalUploadBtn');
        uploadBtn.disabled = !canEnableModalUpload();
    });
    
    // Document title handler
    document.getElementById('modalDocumentTitle').addEventListener('input', function() {
        const uploadBtn = document.getElementById('modalUploadBtn');
        uploadBtn.disabled = !canEnableModalUpload();
    });
    
    // Document category handler (REPLACE existing handler at line 656)
    document.getElementById('modalDocumentCategory').addEventListener('change', function() {
        const uploadBtn = document.getElementById('modalUploadBtn');
        const selectedCategory = this.value;
        const facultyAssignment = document.getElementById('modalFacultyAssignment');
        
        // Show faculty dropdown only for Routing Slip
        if (selectedCategory === 'Routing Slip') {
            facultyAssignment.style.display = 'block';
            facultyAssignment.classList.add('animate-fade-in');
        } else {
            facultyAssignment.style.display = 'none';
            // Clear faculty selection when hidden
            selectedFacultyMembers = [];
            document.getElementById('facultyMultiSelect').innerHTML = '<input type="text" id="facultySearchInput" placeholder="Search and select faculty by name..." autocomplete="off" class="flex-1 min-w-[120px] outline-none bg-transparent"><button type="button" id="facultyDoneButton" class="hidden px-3 py-1.5 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors duration-200 shadow-sm">Done</button>';
            document.getElementById('selectedFacultyIds').value = '[]';
        }
        
        uploadBtn.disabled = !canEnableModalUpload();
    });
    
    // Initialize faculty data
    loadFacultyMembers().then(() => {
        const searchInput = document.getElementById('facultySearchInput');
        const resultsContainer = document.getElementById('facultySearchResults');
        const doneButton = document.getElementById('facultyDoneButton');
        
        if (!searchInput || !resultsContainer) {
            console.warn('Faculty search elements not found, skipping event listeners setup');
            return;
        }
        
        // Done button click handler
        if (doneButton) {
            doneButton.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Set flag to indicate Done was clicked
                doneButtonClicked = true;
                
                // Hide search results
                resultsContainer.classList.add('hidden');
                // Clear search input
                searchInput.value = '';
                // Focus out to close the interface
                searchInput.blur();
                // Remove focus from any active elements
                document.activeElement.blur();
                
                // Reset flag after a short delay
                setTimeout(() => {
                    doneButtonClicked = false;
                }, 100);
            });
        }
        
        // Faculty search input handler (after faculty data is loaded)
        searchInput.addEventListener('input', function(e) {
            const query = e.target.value.trim();
            
            if (query.length === 0) {
                // Don't show results if Done button was just clicked
                if (doneButtonClicked) {
                    return;
                }
                // Show all faculty when input is empty but focused
                displaySearchResults(allFacultyMembers.slice(0, 10)); // Show first 10
                return;
            }
            
            const results = searchFaculty(query);
            displaySearchResults(results);
        });
        
        // Show all faculty when input is focused
        searchInput.addEventListener('focus', function() {
            // Don't show results if Done button was just clicked
            if (doneButtonClicked) {
                return;
            }
            
            if (this.value.trim().length === 0) {
                displaySearchResults(allFacultyMembers.slice(0, 10)); // Show first 10
            }
        });
        
        // Keyboard navigation for search
        searchInput.addEventListener('keydown', function(e) {
            const visibleResults = resultsContainer.querySelectorAll('.faculty-result-item:not([style*="display: none"])');
            
            if (e.key === 'Escape') {
                resultsContainer.classList.add('hidden');
                this.value = '';
            } else if (e.key === 'ArrowDown' && visibleResults.length > 0) {
                e.preventDefault();
                // Focus first result
                visibleResults[0].focus();
            }
        });
    });
    
    // Focus search input when clicking on multi-select container
    const facultyMultiSelect = document.getElementById('facultyMultiSelect');
    const facultySearchInput = document.getElementById('facultySearchInput');
    
    if (facultyMultiSelect && facultySearchInput) {
        facultyMultiSelect.addEventListener('click', function() {
            facultySearchInput.focus();
        });
    }
    
    // Hide dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const searchContainer = document.querySelector('.relative');
        const facultySearchResults = document.getElementById('facultySearchResults');
        if (searchContainer && facultySearchResults && !searchContainer.contains(e.target)) {
            facultySearchResults.classList.add('hidden');
        }
    });
}

// Faculty multi-select functionality
let selectedFacultyMembers = [];
let allFacultyMembers = [];
let doneButtonClicked = false; // Flag to track when Done button was clicked

// Fetch all faculty members on page load
async function loadFacultyMembers() {
    try {
        const response = await fetch('../api/get-faculty.php');
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        allFacultyMembers = await response.json();
        
        if (allFacultyMembers.length === 0) {
            console.warn('No faculty members found in database');
        }
    } catch (error) {
        console.error('Error loading faculty:', error);
        allFacultyMembers = [];
    }
}

// Search faculty by name or employee ID
function searchFaculty(query) {
    if (!query.trim()) {
        return [];
    }
    
    const lowerQuery = query.toLowerCase();
    const results = allFacultyMembers.filter(faculty => 
        faculty.first_name.toLowerCase().includes(lowerQuery) ||
        faculty.last_name.toLowerCase().includes(lowerQuery) ||
        faculty.employee_id.toLowerCase().includes(lowerQuery)
    );
    
    return results;
}

// Display search results in dropdown
function displaySearchResults(results) {
    const resultsContainer = document.getElementById('facultySearchResults');
    
    if (!resultsContainer) {
        console.warn('Faculty search results container not found');
        return;
    }
    
    if (results.length === 0) {
        resultsContainer.innerHTML = '<div class="p-3 text-gray-500 text-sm">No faculty found</div>';
        resultsContainer.classList.remove('hidden');
        return;
    }
    
    const resultsHtml = results.map(faculty => {
        const isSelected = selectedFacultyMembers.some(f => f.id === faculty.id);
        if (isSelected) return ''; // Don't show already selected faculty
        
        return `
            <div class="faculty-result-item px-4 py-3 hover:bg-green-50 cursor-pointer border-b border-gray-100 last:border-b-0 transition-colors duration-150"
                 onclick="addFaculty(${faculty.id})"
                 data-faculty-id="${faculty.id}">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="font-semibold text-gray-800">${faculty.last_name}, ${faculty.first_name}</div>
                    </div>
                    <i class="fas fa-plus text-green-500"></i>
                </div>
            </div>
        `;
    }).filter(html => html).join('');
    
    resultsContainer.innerHTML = resultsHtml;
    resultsContainer.classList.remove('hidden');
}

// Add faculty to selection
function addFaculty(facultyId) {
    const faculty = allFacultyMembers.find(f => f.id === facultyId);
    if (!faculty) return;
    
    // Check if already selected
    if (selectedFacultyMembers.some(f => f.id === facultyId)) {
        return;
    }
    
    selectedFacultyMembers.push(faculty);
    renderFacultyTag(faculty);
    updateSelectedFacultyInput();
    
    // Clear search and hide dropdown
    const searchInput = document.getElementById('facultySearchInput');
    const facultySearchResults = document.getElementById('facultySearchResults');
    
    if (searchInput) {
        searchInput.value = '';
    }
    if (facultySearchResults) {
        facultySearchResults.classList.add('hidden');
    }
    
    // Focus back to search input for continuous selection
    if (searchInput) {
        searchInput.focus();
    }
    
    // Update upload button state
    updateUploadButtonState();
}

// Remove faculty from selection
function removeFaculty(facultyId) {
    selectedFacultyMembers = selectedFacultyMembers.filter(f => f.id !== facultyId);
    
    // Remove tag from DOM
    const tagElement = document.querySelector(`[data-faculty-tag-id="${facultyId}"]`);
    if (tagElement) {
        tagElement.remove();
    }
    
    updateSelectedFacultyInput();
    updateUploadButtonState();
}

// Render faculty tag/chip
function renderFacultyTag(faculty) {
    const multiSelectContainer = document.getElementById('facultyMultiSelect');
    const searchInput = document.getElementById('facultySearchInput');
    
    if (!multiSelectContainer || !searchInput) {
        console.warn('Required elements for rendering faculty tag not found');
        return;
    }
    
    const tagHtml = `
        <div class="faculty-tag inline-flex items-center gap-2 px-3 py-1.5 bg-green-100 text-green-800 rounded-lg border border-green-300 animate-fade-in"
             data-faculty-tag-id="${faculty.id}">
            <span class="text-sm font-medium">${faculty.last_name}, ${faculty.first_name}</span>
            <button type="button" 
                    onclick="removeFaculty(${faculty.id})" 
                    class="text-green-600 hover:text-green-800 transition-colors duration-150 ml-1">
                <i class="fas fa-times"></i>
            </button>
        </div>
    `;
    
    // Insert tag before the search input
    searchInput.insertAdjacentHTML('beforebegin', tagHtml);
}

// Update hidden input with selected faculty IDs
function updateSelectedFacultyInput() {
    const facultyIds = selectedFacultyMembers.map(f => f.id);
    document.getElementById('selectedFacultyIds').value = JSON.stringify(facultyIds);
    
    // Update Done button visibility
    updateFacultyDoneButton();
}

// Update Done button visibility based on faculty selection
function updateFacultyDoneButton() {
    const doneButton = document.getElementById('facultyDoneButton');
    if (doneButton) {
        if (selectedFacultyMembers.length > 0) {
            doneButton.classList.remove('hidden');
        } else {
            doneButton.classList.add('hidden');
        }
    }
}

// Update upload button state
function updateUploadButtonState() {
    const uploadBtn = document.getElementById('modalUploadBtn');
    uploadBtn.disabled = !canEnableModalUpload();
}

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

function handleModalDrop(e) {
    const dt = e.dataTransfer;
    const files = dt.files;
    showModalFileSelection(files);
}

function validateModalFile(file) {
    const errors = [];
    
    if (file.size > MAX_FILE_SIZE) {
        errors.push(`File size (${formatBytes(file.size)}) exceeds 10MB limit`);
    }
    
    if (!ALLOWED_TYPES[file.type]) {
        errors.push(`File type not supported: ${file.type || 'Unknown'}`);
    }
    
    if (file.name.length > 255) {
        errors.push('Filename too long (max 255 characters)');
    }
    
    return errors;
}

function showModalFileSelection(files) {
    if (files.length === 0) return;
    
    const validationErrors = [];
    const validFiles = [];
    
    for (let file of files) {
        const errors = validateModalFile(file);
        if (errors.length > 0) {
            validationErrors.push(`${file.name}: ${errors.join(', ')}`);
        } else {
            validFiles.push(file);
        }
    }
    
    if (validationErrors.length > 0) {
        showModalValidationError(validationErrors);
        return;
    }
    
    modalSelectedFiles = validFiles;
    const fileSelectedSection = document.getElementById('modalFileSelectedSection');
    const fileName = document.getElementById('modalSelectedFileName');
    const fileSize = document.getElementById('modalSelectedFileSize');
    
    if (validFiles.length === 1) {
        fileName.textContent = validFiles[0].name;
        fileSize.textContent = formatBytes(validFiles[0].size);
        
        const fileNameWithoutExt = validFiles[0].name.substring(0, validFiles[0].name.lastIndexOf('.'));
        document.getElementById('modalDocumentTitle').value = fileNameWithoutExt;
    } else {
        fileName.textContent = validFiles.length + ' files selected';
        let totalSize = 0;
        for (let f of validFiles) totalSize += f.size;
        fileSize.textContent = formatBytes(totalSize) + ' total';
        
        document.getElementById('modalDocumentTitle').value = '';
    }
    
    fileSelectedSection.style.display = 'block';
    document.getElementById('modalAvailabilitySelect').value = '';
    document.getElementById('modalDocumentCategory').value = '';
    document.getElementById('modalUploadBtn').disabled = true;
    
    fileSelectedSection.classList.add('animate-fade-in');
}

function showModalValidationError(errors) {
    const resultsDiv = document.getElementById('modalUploadResults');
    const errorDiv = document.createElement('div');
    errorDiv.className = 'mb-4 p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg flex items-start gap-3 shadow-sm animate-fade-in';
    errorDiv.innerHTML = `
        <div class="flex-shrink-0">
            <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                <i class="fas fa-exclamation-triangle text-red-600"></i>
            </div>
        </div>
        <div class="flex-1">
            <h4 class="font-semibold text-red-900 mb-1">Validation Error</h4>
            <ul class="text-sm text-red-700 list-disc list-inside space-y-1">
                ${errors.map(error => `<li>${error}</li>`).join('')}
            </ul>
        </div>
        <button type="button" onclick="this.parentElement.parentElement.remove()" class="flex-shrink-0 text-red-400 hover:text-red-600 transition-colors">
            <i class="fas fa-times"></i>
        </button>
    `;
    resultsDiv.appendChild(errorDiv);
    
    setTimeout(() => {
        if (errorDiv.parentNode) {
            errorDiv.remove();
        }
    }, 10000);
}

function clearModalFileSelection() {
    modalSelectedFiles = [];
    document.getElementById('modalFileSelectedSection').style.display = 'none';
    document.getElementById('modalAvailabilitySelect').value = '';
    document.getElementById('modalDocumentTitle').value = '';
    document.getElementById('modalDocumentCategory').value = '';
    document.getElementById('modalFacultyAssignment').style.display = 'none';
    document.getElementById('modalUploadBtn').disabled = true;
    
    // Reset faculty selection
    selectedFacultyMembers = [];
    document.getElementById('facultyMultiSelect').innerHTML = '<input type="text" id="facultySearchInput" placeholder="Search and select faculty by name..." autocomplete="off" class="flex-1 min-w-[120px] outline-none bg-transparent"><button type="button" id="facultyDoneButton" class="hidden px-3 py-1.5 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors duration-200 shadow-sm">Done</button>';
    document.getElementById('selectedFacultyIds').value = '[]';
    const facultySearchResults = document.getElementById('facultySearchResults');
    if (facultySearchResults) {
        facultySearchResults.classList.add('hidden');
    }
    
    const validationErrors = document.getElementById('modalUploadResults').querySelectorAll('.bg-red-50');
    validationErrors.forEach(error => error.remove());
}

async function startModalUpload() {
    const availability = document.getElementById('modalAvailabilitySelect').value;
    const customFileName = document.getElementById('modalDocumentTitle').value;
    const category = document.getElementById('modalDocumentCategory').value ? document.getElementById('modalDocumentCategory').value.trim() : '';
    
    if (!availability) {
        showModalUploadError('Please select document availability before uploading.');
        return;
    }
    
    if (!customFileName) {
        showModalUploadError('Please enter a file name before uploading.');
        return;
    }
    
    if (!category) {
        showModalUploadError('Please select a document category before uploading.');
        return;
    }
    
    if (modalSelectedFiles.length === 0) {
        showModalUploadError('No files selected.');
        return;
    }
    
    document.getElementById('modalFileSelectedSection').style.display = 'none';
    
    modalUploadStartTime = Date.now();
    updateModalUploadTimer();
    
    for (let i = 0; i < modalSelectedFiles.length; i++) {
        await uploadModalFile(modalSelectedFiles[i], availability, customFileName, category);
    }
    
    if (modalUploadTimer) {
        clearInterval(modalUploadTimer);
        modalUploadTimer = null;
    }
    clearModalFileSelection();
}

function updateModalUploadTimer() {
    modalUploadTimer = setInterval(() => {
        if (modalUploadStartTime) {
            const elapsed = Math.floor((Date.now() - modalUploadStartTime) / 1000);
            document.getElementById('modalUploadTime').textContent = elapsed + 's';
        }
    }, 1000);
}

async function uploadModalFile(file, availability, customFileName, category = '') {
    const uploadProgress = document.getElementById('modalUploadProgress');
    const uploadSuccess = document.getElementById('modalUploadSuccess');
    
    uploadProgress.style.display = 'block';
    uploadSuccess.style.display = 'none';
    
    document.getElementById('modalUploadStatus').textContent = 'Uploading ' + file.name + '...';
    document.getElementById('modalUploadProgressBar').style.width = '0%';
    document.getElementById('modalUploadPercent').textContent = '0%';
    
    const fileExtension = file.name.substring(file.name.lastIndexOf('.'));
    const finalFileName = customFileName.includes('.') ? customFileName : customFileName;
    
    const formData = new FormData();
    formData.append('file', file);
    formData.append('userId', '<?php echo $_SESSION["user_id"]; ?>');
    formData.append('userRole', 'admin');
    formData.append('availability', availability);
    formData.append('customFileName', finalFileName);
    formData.append('originalExtension', fileExtension);
    if (category) {
        formData.append('category', category);
    }
    
    // Replace single faculty ID with array of IDs
    if (category === 'Routing Slip') {
        const selectedFacultyIds = document.getElementById('selectedFacultyIds').value;
        if (selectedFacultyIds) {
            formData.append('assignedFacultyIds', selectedFacultyIds); // Already JSON string
        }
    }
    
    try {
        const xhr = new XMLHttpRequest();
        
        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                document.getElementById('modalUploadProgressBar').style.width = percent + '%';
                document.getElementById('modalUploadPercent').textContent = percent + '%';
                document.getElementById('modalUploadSpeed').textContent = formatBytes(e.loaded) + ' / ' + formatBytes(e.total);
            }
        });
        
        xhr.addEventListener('load', () => {
            uploadProgress.style.display = 'none';
            
            if (xhr.status === 200) {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    uploadSuccess.style.display = 'block';
                    
                    // Show immediate toast notification for upload completion
                    const isQueued = response.queued || false;
                    toastNotification.success(
                        'Upload Complete!',
                        `File "${response.filename}" has been successfully uploaded${isQueued ? ' and queued for blockchain processing' : ' and processed'}.`,
                        {
                            duration: 4000,
                            actions: [
                                {
                                    text: 'View Details',
                                    onclick: 'document.getElementById("modalUploadSuccess").scrollIntoView({ behavior: "smooth" })'
                                }
                            ]
                        }
                    );
                    
                    let successHtml = 
                        'File: <strong>' + response.filename + '</strong><br>' +
                        'Control ID: <strong>' + response.documentControlId + '</strong><br>' +
                        'Size: ' + formatBytes(response.fileSize) + '<br>' +
                        'SHA-256: <code class="text-xs">' + response.sha256Hash.substring(0, 16) + '...</code>';
                    
                    if (response.queued) {
                        successHtml += '<br><div class="mt-2 p-2 bg-yellow-50 border border-yellow-200 rounded text-xs text-yellow-800"><i class="fas fa-clock"></i> ' + response.message + '</div>';
                    } else {
                        successHtml += '<br><div class="mt-2 p-2 bg-green-50 border border-green-200 rounded text-xs text-green-800"><i class="fas fa-check"></i> ' + response.message + '</div>';
                    }
                    
                    // Add confirmation button to success message
                    successHtml += '<br><button type="button" onclick="confirmUploadSuccess()" class="mt-4 w-full px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors flex items-center justify-center gap-2"><i class="fas fa-check"></i>OK, Got it!</button>';
                    
                    document.getElementById('modalUploadSuccessDetails').innerHTML = successHtml;
                    
                    // Add to results
                    const resultDiv = document.createElement('div');
                    const statusClass = response.queued ? 'yellow' : 'green';
                    const statusIcon = response.queued ? 'clock' : 'check-circle';
                    resultDiv.className = `p-3 bg-${statusClass}-50 border border-${statusClass}-200 rounded-lg text-sm mb-2`;
                    resultDiv.innerHTML = `
                        <div class="flex items-start gap-2 text-${statusClass}-700">
                            <i class="fas fa-${statusIcon} mt-0.5"></i>
                            <div>
                                <p class="font-semibold">${response.filename}</p>
                                <p class="text-xs">ID: ${response.documentControlId}</p>
                                <p class="text-xs"><i class="fas fa-info-circle"></i> ${response.message}</p>
                                ${response.queued ? '<p class="text-xs text-yellow-600"><i class="fas fa-clock"></i> Queued for sync when online</p>' : ''}
                            </div>
                        </div>
                    `;
                    document.getElementById('modalUploadResults').appendChild(resultDiv);
                    
                    // Remove automatic redirect - user must click confirmation button
                } else {
                    showModalUploadError(response.error || 'Upload failed');
                }
            } else if (xhr.status === 202) {
                // Accepted but queued (offline upload)
                uploadProgress.style.display = 'none';
                try {
                    const response = JSON.parse(xhr.responseText);
                    uploadSuccess.style.display = 'block';
                    
                    // Show toast notification for queued upload
                    toastNotification.info(
                        'Upload Queued!',
                        `File "${response.filename}" has been uploaded and queued for processing when the system is online.`,
                        {
                            duration: 5000,
                            actions: [
                                {
                                    text: 'View Details',
                                    onclick: 'document.getElementById("modalUploadSuccess").scrollIntoView({ behavior: "smooth" })'
                                }
                            ]
                        }
                    );
                    
                    let successHtml = 
                        'File: <strong>' + response.filename + '</strong><br>' +
                        'Control ID: <strong>' + response.documentControlId + '</strong><br>' +
                        'Size: ' + formatBytes(response.fileSize) + '<br>' +
                        'SHA-256: <code class="text-xs">' + response.sha256Hash.substring(0, 16) + '...</code>';
                    
                    successHtml += '<br><div class="mt-2 p-2 bg-yellow-50 border border-yellow-200 rounded text-xs text-yellow-800"><i class="fas fa-clock"></i> ' + response.message + '</div>';
                    
                    // Add confirmation button to success message
                    successHtml += '<br><button type="button" onclick="confirmUploadSuccess()" class="mt-4 w-full px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors flex items-center justify-center gap-2"><i class="fas fa-check"></i>OK, Got it!</button>';
                    
                    document.getElementById('modalUploadSuccessDetails').innerHTML = successHtml;
                    
                    // Add to results
                    const resultDiv = document.createElement('div');
                    resultDiv.className = 'p-3 bg-yellow-50 border border-yellow-200 rounded-lg text-sm mb-2';
                    resultDiv.innerHTML = `
                        <div class="flex items-start gap-2 text-yellow-700">
                            <i class="fas fa-clock mt-0.5"></i>
                            <div>
                                <p class="font-semibold">${response.filename}</p>
                                <p class="text-xs">ID: ${response.documentControlId}</p>
                                <p class="text-xs"><i class="fas fa-wifi-slash"></i> ${response.message}</p>
                            </div>
                        </div>
                    `;
                    document.getElementById('modalUploadResults').appendChild(resultDiv);
                } catch (e) {
                    showModalUploadError('Upload accepted but queued for later processing');
                }
            } else if (xhr.status === 409) {
                // Duplicate document detected
                try {
                    const response = JSON.parse(xhr.responseText);
                    showModalDuplicateWarning(response);
                } catch (e) {
                    showModalUploadError('Duplicate document detected');
                }
            } else {
                try {
                    const response = JSON.parse(xhr.responseText);
                    showModalUploadError(response.error || 'Upload failed with status ' + xhr.status);
                } catch (e) {
                    showModalUploadError('Upload failed with status ' + xhr.status);
                }
            }
        });
        
        xhr.addEventListener('error', () => {
            uploadProgress.style.display = 'none';
            showModalUploadError('Network error occurred during upload');
        });
        
        xhr.open('POST', '../api/upload.php');
        xhr.send(formData);
        
    } catch (error) {
        uploadProgress.style.display = 'none';
        showModalUploadError('Upload failed: ' + error.message);
    }
}

function confirmUploadSuccess() {
    // Close the modal first
    closeAddDocumentModal();
    
    // Show success toast notification with okay confirmation
    toastNotification.success(
        'Document Uploaded Successfully!',
        'Your document has been uploaded and is being processed. You can continue managing your documents.',
        {
            duration: 0, // Don't auto-dismiss
            actions: [
                {
                    text: 'OK, Got it!',
                    primary: true,
                    onclick: 'toastNotification.hide(this.closest(".toast-notification").dataset.toastId)'
                }
            ]
        }
    );
}

function showModalUploadError(message, isWarning = false) {
    const resultsDiv = document.getElementById('modalUploadResults');
    const errorDiv = document.createElement('div');
    const bgColor = isWarning ? 'yellow' : 'red';
    const textColor = isWarning ? 'yellow' : 'red';
    const icon = isWarning ? 'exclamation-triangle' : 'exclamation-circle';
    
    errorDiv.className = `p-4 bg-${bgColor}-50 border border-${bgColor}-200 text-${textColor}-800 rounded-lg flex items-start gap-3 shadow-sm animate-fade-in mb-2`;
    errorDiv.innerHTML = `
        <div class="flex-shrink-0">
            <div class="w-8 h-8 bg-${bgColor}-100 rounded-full flex items-center justify-center">
                <i class="fas fa-${icon} text-${bgColor}-600"></i>
            </div>
        </div>
        <div class="flex-1">
            <h4 class="font-semibold text-${bgColor}-900 mb-1">${isWarning ? 'Warning' : 'Upload Failed'}</h4>
            <p class="text-sm text-${bgColor}-700">${message}</p>
        </div>
        <button type="button" onclick="this.parentElement.parentElement.remove()" class="flex-shrink-0 text-${bgColor}-400 hover:text-${bgColor}-600 transition-colors">
            <i class="fas fa-times"></i>
        </button>
    `;
    resultsDiv.appendChild(errorDiv);
    
    // Auto-remove after 15 seconds for errors, 10 for warnings
    setTimeout(() => {
        if (errorDiv.parentNode) {
            errorDiv.remove();
        }
    }, isWarning ? 10000 : 15000);
}

function showModalDuplicateWarning(response) {
    const dup = response.duplicate || {};
    const resultsDiv = document.getElementById('modalUploadResults');
    const warnDiv = document.createElement('div');
    warnDiv.className = 'p-4 bg-yellow-50 border border-yellow-300 rounded-lg text-sm mb-2';
    warnDiv.innerHTML = `
        <div class="flex items-start gap-3 text-yellow-800">
            <i class="fas fa-copy text-xl text-yellow-600 mt-0.5"></i>
            <div class="flex-1">
                <p class="font-semibold text-yellow-900 mb-1">Duplicate Document Detected</p>
                <p class="text-xs mb-2">This file already exists in the system. Please select a different file.</p>
                <div class="bg-white border border-yellow-200 rounded p-2 text-xs space-y-2">
                    <div class="grid grid-cols-1 gap-1">
                        <p><strong>Document Control ID:</strong> <span class="font-mono">${dup.documentControlId || 'N/A'}</span></p>
                        <p><strong>Document Name:</strong> ${dup.documentName || 'N/A'}</p>
                        <p><strong>Upload Date:</strong> ${dup.uploadDate ? new Date(dup.uploadDate).toLocaleString() : 'N/A'}</p>
                        
                        ${dup.sha256Hash ? `
                        <div class="border-t border-yellow-200 pt-2 mt-2">
                            <p><strong>🔐 SHA-256 Hash:</strong></p>
                            <div class="bg-gray-100 border border-gray-300 rounded p-2 mt-1">
                                <code class="text-xs break-all">${dup.sha256Hash}</code>
                            </div>
                        </div>
                        ` : ''}
                        
                        ${dup.ipfsHash ? `
                        <div class="border-t border-yellow-200 pt-2 mt-2">
                            <p><strong>🌐 IPFS CID:</strong></p>
                            <div class="bg-gray-100 border border-gray-300 rounded p-2 mt-1">
                                <code class="text-xs break-all">${dup.ipfsHash}</code>
                            </div>
                        </div>
                        ` : ''}
                        
                        ${dup.blockchainTxHash ? `
                        <div class="border-t border-yellow-200 pt-2 mt-2">
                            <p><strong>⛓️ Blockchain Transaction:</strong></p>
                            <div class="bg-gray-100 border border-gray-300 rounded p-2 mt-1">
                                <a href="https://sepolia.etherscan.io/tx/${dup.blockchainTxHash}" target="_blank" class="text-blue-600 hover:underline text-xs break-all">
                                    ${dup.blockchainTxHash}
                                </a>
                            </div>
                        </div>
                        ` : ''}
                    </div>
                </div>
                <button type="button" onclick="this.closest('.mb-2').remove();" class="mt-3 px-4 py-1.5 bg-yellow-600 hover:bg-yellow-700 text-white rounded text-xs font-medium transition-colors">
                    Okay
                </button>
            </div>
        </div>
    `;
    resultsDiv.appendChild(warnDiv);
}

// Verify Document Functionality

function clearModalVerifyHash() {
    const el = document.getElementById('modalVerifyHash');
    if (el) el.value = '';
}

function performModalVerification(hash) {
    // Validate hash format
    if (!isValidHashFormat(hash)) {
        showModalVerifyError('Invalid hash format. Please enter a valid SHA-256 hash or IPFS CID.');
        return;
    }
    
    // Show loading state
    const resultsDiv = document.getElementById('modalVerifyResults');
    const contentDiv = document.getElementById('modalVerifyContent');
    
    resultsDiv.style.display = 'block';
    contentDiv.innerHTML = `
        <div class="text-center py-6">
            <div class="animate-spin w-8 h-8 border-2 border-green-500 border-t-transparent rounded-full mx-auto mb-3"></div>
            <p class="text-sm text-gray-600">Searching for document...</p>
        </div>
    `;
    
    // Call API to lookup by hash or IPFS CID
    fetch('http://localhost:3001/api/documents/lookup?hash=' + encodeURIComponent(hash))
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.found) {
            contentDiv.innerHTML = `
                <div class="text-center">
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-check-circle text-2xl text-green-600"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Document Verified ✓</h3>
                    <p class="text-sm text-gray-600 mb-4">This document exists in the system and is authentic.</p>
                    <div class="text-left bg-white border border-gray-200 rounded-lg p-4 text-sm space-y-2">
                        <div class="grid grid-cols-1 gap-2">
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-600">Control ID:</span>
                                <span class="font-mono text-xs">${data.documentControlId}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-600">Name:</span>
                                <span class="truncate ml-2">${data.documentName}</span>
                            </div>
                            <div class="flex justify-between items-start">
                                <span class="font-medium text-gray-600">SHA-256:</span>
                                <code class="text-xs bg-gray-100 px-1 rounded ml-2">${data.sha256Hash || 'N/A'}</code>
                            </div>
                            <div class="flex justify-between items-start">
                                <span class="font-medium text-gray-600">IPFS:</span>
                                <code class="text-xs bg-gray-100 px-1 rounded ml-2">${data.ipfsHash || 'N/A'}</code>
                            </div>
                            <div class="flex justify-between items-start">
                                <span class="font-medium text-gray-600">Blockchain TX:</span>
                                ${data.transactionHash ? 
                                    `<a href="https://sepolia.etherscan.io/tx/${data.transactionHash}" target="_blank" class="text-blue-600 hover:underline text-xs font-mono ml-2">${data.transactionHash.substring(0, 20)}...</a>` : 
                                    '<span class="text-gray-500 text-xs ml-2">N/A</span>'
                                }
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-600">Upload Date:</span>
                                <span class="text-gray-900">${new Date(data.uploadDate).toLocaleString()}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="font-medium text-gray-600">Status:</span>
                                <span class="text-green-600 font-medium">✓ Verified</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        } else {
            contentDiv.innerHTML = `
                <div class="text-center">
                    <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-times-circle text-2xl text-red-600"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Document Not Found</h3>
                    <p class="text-sm text-gray-600 mb-4">This document hash does not exist in the blockchain records.</p>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 text-sm text-yellow-800">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        This could mean the document was never uploaded, has been tampered with, or the hash is incorrect.
                    </div>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Verification error:', error);
        contentDiv.innerHTML = `
            <div class="text-center">
                <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-exclamation-triangle text-2xl text-red-600"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Verification Failed</h3>
                <p class="text-sm text-gray-600 mb-4">Unable to verify document at this time.</p>
                <div class="bg-red-50 border border-red-200 rounded-lg p-3 text-sm text-red-800">
                    <i class="fas fa-wifi mr-2"></i>
                    Please check your connection and try again.
                </div>
            </div>
        `;
    });
}

// Hash validation function
function isValidHashFormat(hash) {
    const sha256Regex = /^[a-fA-F0-9]{64}$/;
    const ipfsRegex = /^[Qm][a-zA-Z0-9]{44}$/;
    return sha256Regex.test(hash) || ipfsRegex.test(hash);
}

// Show verification error
function showModalVerifyError(message) {
    const resultsDiv = document.getElementById('modalVerifyResults');
    const contentDiv = document.getElementById('modalVerifyContent');
    
    resultsDiv.style.display = 'block';
    contentDiv.innerHTML = `
        <div class="p-4 bg-red-50 border border-red-200 rounded-lg">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h4 class="font-semibold text-red-900 mb-1">Verification Error</h4>
                    <p class="text-sm text-red-700">${message}</p>
                </div>
            </div>
        </div>
    `;
}

// File verification

async function verifyModalFile(file) {
    // Validate file
    const errors = validateModalFile(file);
    if (errors.length > 0) {
        showModalVerifyFileError(errors);
        document.getElementById('modalVerifyFileInput').value = ''; // Clear the input
        return;
    }
    
    const resultsDiv = document.getElementById('modalVerifyFileResults');
    resultsDiv.innerHTML = `
        <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg shadow-sm animate-fade-in">
            <div class="flex items-center gap-3 text-blue-700">
                <div class="animate-spin">
                    <i class="fas fa-spinner text-blue-600"></i>
                </div>
                <div class="flex-1">
                    <p class="font-medium">Verifying <strong>${file.name}</strong> against blockchain...</p>
                    <p class="text-xs text-blue-600 mt-1">Computing hash and checking integrity</p>
                </div>
            </div>
        </div>
    `;
    
    const formData = new FormData();
    formData.append('file', file);
    formData.append('userId', '<?php echo $_SESSION["user_id"]; ?>');
    formData.append('userRole', 'admin');
    
    try {
        console.log('Starting file verification for:', file.name);
        
        const response = await fetch('../api/verify.php', {
            method: 'POST',
            body: formData
        });
        
        console.log('Verification response status:', response.status);
        console.log('Verification response ok:', response.ok);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        const data = await response.json();
        console.log('Verification response data:', data);
        
        if (data.success) {
            if (data.isValid) {
                // Determine verification level and styling
                const verificationLevel = data.verificationLevel || 'database_only';
                const confidence = data.confidence || 0;
                const verifiedSources = data.verifiedSources || 1;
                const totalSources = data.totalSources || 1;
                
                // Build verification badge
                let verificationBadge = '';
                if (verificationLevel === 'comprehensive') {
                    verificationBadge = `
                        <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 border border-green-200">
                            <i class="fas fa-shield-check mr-1"></i>
                            Comprehensive Verification (${confidence}%)
                        </div>
                    `;
                } else {
                    verificationBadge = `
                        <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 border border-yellow-200">
                            <i class="fas fa-database mr-1"></i>
                            Database Only (${confidence}%)
                        </div>
                    `;
                }
                
                // Build source verification indicators
                let sourceIndicators = `
                    <div class="flex items-center gap-2 text-xs">
                        <span class="text-gray-600">Sources:</span>
                        <div class="flex items-center gap-1">
                            <div class="w-2 h-2 rounded-full ${data.verification?.database?.verified ? 'bg-green-500' : 'bg-gray-300'}" title="Database"></div>
                            <div class="w-2 h-2 rounded-full ${data.verification?.ipfs?.verified ? 'bg-green-500' : 'bg-gray-300'}" title="IPFS"></div>
                            <div class="w-2 h-2 rounded-full ${data.verification?.blockchain?.verified ? 'bg-green-500' : 'bg-gray-300'}" title="Blockchain"></div>
                        </div>
                        <span class="text-gray-500">(${verifiedSources}/${totalSources})</span>
                    </div>
                `;
                
                resultsDiv.innerHTML = `
                    <div class="p-4 bg-green-50 border border-green-200 rounded-lg shadow-sm animate-fade-in">
                        <div class="flex items-start gap-3">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-shield-check text-green-600"></i>
                                </div>
                            </div>
                            <div class="flex-1">
                                <div class="flex items-center gap-2 mb-2">
                                    <h4 class="font-semibold text-green-900">✓ Document Verified Successfully</h4>
                                    ${verificationBadge}
                                </div>
                                <p class="text-sm text-green-700 mb-3">${data.message}</p>
                                ${sourceIndicators}
                                
                                <div class="bg-white border border-green-200 rounded-lg p-3 text-sm space-y-2 mt-3">
                                    <div class="grid grid-cols-1 gap-2">
                                        <div class="flex justify-between">
                                            <span class="font-medium text-gray-600">File Name:</span>
                                            <span class="text-gray-900">${data.fileName || file.name}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="font-medium text-gray-600">Control ID:</span>
                                            <span class="font-mono text-xs text-gray-900">${data.documentControlId || 'N/A'}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="font-medium text-gray-600">SHA-256:</span>
                                            <span class="font-mono text-xs text-gray-900">${data.sha256Hash ? data.sha256Hash.substring(0, 16) + '...' : 'N/A'}</span>
                                        </div>
                                        <div class="flex justify-between">
                                            <span class="font-medium text-gray-600">Upload Date:</span>
                                            <span class="text-gray-900">${data.uploadDate ? new Date(data.uploadDate).toLocaleString() : 'Unknown'}</span>
                                        </div>
                                        
                                        <!-- IPFS Verification Details -->
                                        ${data.ipfsVerification ? `
                                        <div class="border-t border-green-100 pt-2 mt-2">
                                            <div class="flex items-center justify-between">
                                                <span class="font-medium text-gray-600">
                                                    ${data.ipfsVerification.verified ? 
                                                        '<i class="fas fa-check-circle text-green-500"></i> IPFS Verified' : 
                                                        '<i class="fas fa-exclamation-triangle text-yellow-500"></i> IPFS Not Accessible'
                                                    }
                                                </span>
                                                ${data.ipfsVerification.fileSize ? '<span class="text-xs text-gray-500">' + formatBytes(data.ipfsVerification.fileSize) + '</span>' : ''}
                                            </div>
                                            ${data.ipfsVerification.verified && data.ipfsHash ? `
                                                <div class="mt-1">
                                                    <a href="${data.ipfsVerification.ipfsUrl}" target="_blank" class="text-xs text-blue-600 hover:underline">
                                                        View on IPFS →
                                                    </a>
                                                </div>
                                            ` : ''}
                                        </div>
                                        ` : ''}
                                        
                                        <!-- Blockchain Verification Details -->
                                        ${data.blockchainVerification ? `
                                        <div class="border-t border-green-100 pt-2 mt-2">
                                            <div class="flex items-center justify-between">
                                                <span class="font-medium text-gray-600">
                                                    ${data.blockchainVerification.verified ? 
                                                        '<i class="fas fa-check-circle text-green-500"></i> Blockchain Verified' : 
                                                        '<i class="fas fa-exclamation-triangle text-yellow-500"></i> Transaction Not Found'
                                                    }
                                                </span>
                                                ${data.blockchainVerification.blockConfirmations ? '<span class="text-xs text-gray-500">' + data.blockchainVerification.blockConfirmations + '</span>' : ''}
                                            </div>
                                            ${data.blockchainVerification.verified && data.blockchainTxHash ? `
                                                <div class="mt-1">
                                                    <a href="${data.blockchainVerification.etherscanUrl}" target="_blank" class="text-xs text-blue-600 hover:underline">
                                                        View Transaction on Etherscan →
                                                    </a>
                                                </div>
                                            ` : ''}
                                        </div>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            } else {
                resultsDiv.innerHTML = `
                    <div class="p-4 bg-red-50 border border-red-200 rounded-lg shadow-sm animate-fade-in">
                        <div class="flex items-start gap-3">
                            <div class="flex-shrink-0">
                                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-times-circle text-red-600"></i>
                                </div>
                            </div>
                            <div class="flex-1">
                                <h4 class="font-semibold text-red-900 mb-2">✗ Verification Failed</h4>
                                <p class="text-sm text-red-700 mb-3">${data.message || 'File does not match any blockchain records'}</p>
                                <div class="bg-white border border-red-200 rounded-lg p-3 text-sm">
                                    <p class="text-gray-600">This could mean:</p>
                                    <ul class="list-disc list-inside mt-1 text-gray-600">
                                        <li>The file was never uploaded to the system</li>
                                        <li>The file has been modified since upload</li>
                                        <li>The file hash does not match blockchain records</li>
                                    </ul>
                                    ${data.computedHash ? `<p class="mt-2 text-xs"><strong>Computed Hash:</strong> <code class="bg-gray-100 px-1">${data.computedHash.substring(0, 16)}...</code></p>` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }
        } else {
            throw new Error(data.error || data.message || 'Verification failed');
        }
        
    } catch (error) {
        console.error('File verification error:', error);
        resultsDiv.innerHTML = `
            <div class="p-4 bg-red-50 border border-red-200 rounded-lg shadow-sm animate-fade-in">
                <div class="flex items-start gap-3">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-red-600"></i>
                        </div>
                    </div>
                    <div class="flex-1">
                        <h4 class="font-semibold text-red-900 mb-2">Verification Error</h4>
                        <p class="text-sm text-red-700 mb-2">Unable to verify file at this time.</p>
                        <div class="bg-white border border-red-200 rounded p-2 text-xs text-red-600">
                            <p><strong>Error Details:</strong> ${error.message}</p>
                            <p class="mt-1">Please check your connection and try again.</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
    }
}

// Show file verification error
function showModalVerifyFileError(errors) {
    const resultsDiv = document.getElementById('modalVerifyFileResults');
    resultsDiv.innerHTML = `
        <div class="p-4 bg-red-50 border border-red-200 rounded-lg shadow-sm animate-fade-in">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <h4 class="font-semibold text-red-900 mb-1">File Validation Error</h4>
                    <ul class="text-sm text-red-700 list-disc list-inside space-y-1">
                        ${errors.map(error => `<li>${error}</li>`).join('')}
                    </ul>
                </div>
            </div>
        </div>
    `;
}

// Utility function
function formatBytes(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadSavedState(); // Load all saved state including filters, pagination, etc.
    
    // Initialize filteredRows with all document rows on page load
    const rows = document.querySelectorAll('#documentsTable tbody tr');
    filteredRows = [];
    
    rows.forEach(row => {
        // Skip the "No documents found" row
        if (row.cells.length === 1 && row.cells[0].colSpan === 6) {
            return;
        }
        filteredRows.push(row);
    });
    
    // Apply filters and render pagination
    filterTable();
    
    // Initialize modal event listeners
    initializeModalEventListeners();
});

// Initialize modal event listeners
function initializeModalEventListeners() {
    // File verification input
    const verifyFileInput = document.getElementById('modalVerifyFileInput');
    if (verifyFileInput) {
        verifyFileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                verifyModalFile(file);
            }
        });
    }
}

// Toast Notification System
class ToastNotification {
    constructor() {
        this.container = document.getElementById('toastContainer');
        this.toasts = new Map();
        this.toastId = 0;
    }

    show(options) {
        const {
            type = 'success',
            title = '',
            message = '',
            duration = 5000,
            actions = [],
            showProgress = true,
            closable = true
        } = options;

        const id = ++this.toastId;
        const toast = this.createToast(id, type, title, message, duration, actions, showProgress, closable);
        
        this.container.appendChild(toast);
        this.toasts.set(id, toast);

        // Trigger entrance animation
        requestAnimationFrame(() => {
            toast.classList.add('show');
        });

        // Auto-dismiss if duration is set
        if (duration > 0) {
            this.startProgress(toast, duration);
            setTimeout(() => {
                this.hide(id);
            }, duration);
        }

        return id;
    }

    hide(id) {
        const toast = this.toasts.get(id);
        if (!toast) return;

        toast.classList.add('hide');
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
            this.toasts.delete(id);
        }, 300);
    }

    createToast(id, type, title, message, duration, actions, showProgress, closable) {
        const toast = document.createElement('div');
        toast.className = `toast-notification toast-${type}`;
        toast.dataset.toastId = id;

        const iconMap = {
            success: 'fa-check',
            error: 'fa-exclamation-triangle',
            info: 'fa-info-circle'
        };

        let actionsHtml = '';
        if (actions.length > 0) {
            actionsHtml = `
                <div class="toast-actions">
                    ${actions.map(action => `
                        <button class="toast-btn ${action.primary ? 'toast-btn-primary' : ''}" 
                                onclick="${action.onclick}">
                            ${action.text}
                        </button>
                    `).join('')}
                </div>
            `;
        }

        toast.innerHTML = `
            <div class="toast-content">
                <div class="toast-icon">
                    <i class="fas ${iconMap[type]}"></i>
                </div>
                <div class="toast-message">
                    ${title ? `<div class="toast-title">${title}</div>` : ''}
                    <div class="toast-description">${message}</div>
                    ${actionsHtml}
                </div>
                ${closable ? `
                    <button class="toast-close" onclick="toastNotification.hide(${id})">
                        <i class="fas fa-times"></i>
                    </button>
                ` : ''}
            </div>
            ${showProgress && duration > 0 ? '<div class="toast-progress"></div>' : ''}
        `;

        return toast;
    }

    startProgress(toast, duration) {
        const progressBar = toast.querySelector('.toast-progress');
        if (!progressBar) return;

        progressBar.style.transition = `width ${duration}ms linear`;
        progressBar.style.width = '0%';
        
        // Force reflow
        progressBar.offsetHeight;
        
        progressBar.style.width = '100%';
    }

    success(title, message, options = {}) {
        return this.show({ type: 'success', title, message, ...options });
    }

    error(title, message, options = {}) {
        return this.show({ type: 'error', title, message, duration: 0, ...options });
    }

    info(title, message, options = {}) {
        return this.show({ type: 'info', title, message, ...options });
    }

    // Clear all toasts
    clear() {
        this.toasts.forEach((toast, id) => {
            this.hide(id);
        });
    }
}

// Global toast notification instance
const toastNotification = new ToastNotification();

// Enhanced showNotification function to use toast notifications
function showNotification(message, type = 'info', title = null, options = {}) {
    const toastTitle = title || (type === 'success' ? 'Success' : type === 'error' ? 'Error' : 'Info');
    
    if (type === 'success') {
        return toastNotification.success(toastTitle, message, options);
    } else if (type === 'error') {
        return toastNotification.error(toastTitle, message, options);
    } else {
        return toastNotification.info(toastTitle, message, options);
    }
}
</script>

<!-- Toast Notification Container -->
<div id="toastContainer" class="fixed top-4 right-4 z-50 space-y-2 pointer-events-none">
    <!-- Toast notifications will be dynamically added here -->
</div>

<style>
/* Toast Notification Styles */
.toast-notification {
    min-width: 320px;
    max-width: 400px;
    padding: 16px 20px;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1), 0 4px 10px rgba(0, 0, 0, 0.05);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    pointer-events: auto;
    transform: translateX(100%);
    opacity: 0;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.toast-notification.show {
    transform: translateX(0);
    opacity: 1;
}

.toast-notification.hide {
    transform: translateX(100%);
    opacity: 0;
}

.toast-success {
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: white;
}

.toast-error {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    color: white;
}

.toast-info {
    background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    color: white;
}

.toast-content {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.toast-icon {
    flex-shrink: 0;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
}

.toast-message {
    flex: 1;
    min-width: 0;
}

.toast-title {
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 4px;
    line-height: 1.2;
}

.toast-description {
    font-size: 13px;
    opacity: 0.9;
    line-height: 1.4;
}

.toast-close {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    cursor: pointer;
    transition: all 0.2s;
    font-size: 12px;
}

.toast-close:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: scale(1.1);
}

.toast-progress {
    position: absolute;
    bottom: 0;
    left: 0;
    height: 3px;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 0 0 12px 12px;
    transition: width linear;
}

.toast-actions {
    margin-top: 12px;
    display: flex;
    gap: 8px;
}

.toast-btn {
    padding: 6px 12px;
    border-radius: 6px;
    border: 1px solid rgba(255, 255, 255, 0.3);
    background: rgba(255, 255, 255, 0.2);
    color: white;
    font-size: 12px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.2s;
}

.toast-btn:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: translateY(-1px);
}

.toast-btn-primary {
    background: rgba(255, 255, 255, 0.9);
    color: #059669;
}

.toast-btn-primary:hover {
    background: white;
}

/* Animation for slide-in effect */
@keyframes slideInRight {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

@keyframes slideOutRight {
    from {
        transform: translateX(0);
        opacity: 1;
    }
    to {
        transform: translateX(100%);
        opacity: 0;
    }
}

.toast-notification.entering {
    animation: slideInRight 0.3s cubic-bezier(0.4, 0, 0.2, 1) forwards;
}

.toast-notification.exiting {
    animation: slideOutRight 0.3s cubic-bezier(0.4, 0, 0.2, 1) forwards;
}

/* Modal visibility control */
.hidden {
    display: none !important;
    visibility: hidden !important;
}

/* Ensure modals are visible when hidden class is removed */
#addDocumentModal:not(.hidden),
#verifyDocumentModal:not(.hidden) {
    display: flex !important;
    visibility: visible !important;
}

/* Modal container styles */
#addDocumentModal.hidden,
#verifyDocumentModal.hidden {
    pointer-events: none;
}

#addDocumentModal:not(.hidden),
#verifyDocumentModal:not(.hidden) {
    pointer-events: auto;
    z-index: 50;
}

/* Ensure modal backdrop is visible */
#addDocumentModal:not(.hidden) .fixed.inset-0.bg-black\/50,
#verifyDocumentModal:not(.hidden) .fixed.inset-0.bg-black\/50 {
    display: block;
}

/* Animation for modal entrance */
@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: scale(0.95);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

#addDocumentModal:not(.hidden),
#verifyDocumentModal:not(.hidden) {
    animation: modalSlideIn 0.2s ease-out;
}

/* Fade in animation for general use */
@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

.animate-fade-in {
    animation: fadeIn 0.3s ease-out;
}
</style>

<!-- Add Document Modal -->
<!-- Add Document Modal -->
<div id="addDocumentModal" class="hidden fixed inset-0 z-50 overflow-y-auto flex items-center justify-center" style="display: none;">
    <div class="flex items-center justify-center min-h-screen px-4 w-full">
        <div class="fixed inset-0 bg-black/50 transition-opacity" onclick="closeAddDocumentModal()"></div>
        
        <div class="relative bg-white rounded-xl max-w-4xl w-full shadow-2xl transform transition-all max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-green-500 to-green-600 px-8 py-6">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center">
                        <i class="fas fa-cloud-upload-alt text-white text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <h2 class="text-2xl font-bold text-white">Add Document</h2>
                        <p class="text-green-100 text-sm mt-1">Securely upload documents to the blockchain network</p>
                    </div>
                    <button onclick="closeAddDocumentModal()" class="text-white/80 hover:text-white transition-colors p-2 hover:bg-white/20 rounded-lg">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <!-- Modal Body -->
            <div class="p-8">
                <!-- Upload Area -->
                <div id="modalUploadArea" 
                     class="border-3 border-dashed border-green-300 rounded-2xl p-12 text-center cursor-pointer transition-all duration-300 hover:border-green-500 hover:bg-gradient-to-br hover:from-green-50 hover:to-emerald-50 hover:shadow-xl transform hover:scale-[1.02]"
                     onclick="document.getElementById('modalFileInput').click()">
                    <div class="w-20 h-20 bg-gradient-to-br from-green-100 to-emerald-100 rounded-2xl flex items-center justify-center mx-auto mb-6 transition-all duration-300 hover:shadow-lg">
                        <i class="fas fa-cloud-upload-alt text-4xl text-green-600"></i>
                    </div>
                    <p class="text-xl font-bold text-gray-900 mb-3">
                        Drop documents here to upload
                    </p>
                    <p class="text-gray-600 mb-6 text-lg">
                        or click to browse from your computer
                    </p>
                    <input type="file" id="modalFileInput" multiple style="display: none;" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.txt">
                    <button type="button" class="px-8 py-4 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 text-white rounded-xl font-semibold transition-all duration-300 text-base hover:shadow-xl transform hover:-translate-y-1" onclick="event.stopPropagation(); document.getElementById('modalFileInput').click();">
                        <i class="fas fa-folder-open mr-3"></i>
                        Select Documents
                    </button>
                    <div class="mt-6 space-y-2">
                        <p class="text-sm text-gray-500 font-medium">Maximum file size: <span class="text-green-600 font-bold">10MB</span></p>
                        <p class="text-sm text-gray-500">Supported formats: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG, GIF, TXT</p>
                    </div>
                </div>
                
                <!-- File Selected Section -->
                <div id="modalFileSelectedSection" style="display: none;" class="mt-6" onclick="event.stopPropagation();">
                    <div class="bg-gradient-to-br from-green-50 to-emerald-50 border-2 border-green-200 rounded-2xl p-6 shadow-xl">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-14 h-14 bg-gradient-to-br from-green-500 to-emerald-600 rounded-xl flex items-center justify-center flex-shrink-0 shadow-lg">
                                <i class="fas fa-file text-white text-xl"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-lg font-bold text-gray-900 truncate" id="modalSelectedFileName">File selected</h4>
                                <p class="text-sm text-gray-600 font-medium" id="modalSelectedFileSize">0 KB</p>
                            </div>
                            <button type="button" onclick="clearModalFileSelection()" class="p-3 text-gray-400 hover:text-red-500 transition-all duration-300 hover:bg-red-50 rounded-xl shadow-md hover:shadow-lg" title="Remove file">
                                <i class="fas fa-times text-lg"></i>
                            </button>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-edit text-green-500"></i>
                                Document Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="modalDocumentTitle" onclick="event.stopPropagation();" placeholder="Enter document name (e.g., 'Thesis-Chapter-1')" 
                                   class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 bg-white font-semibold text-base transition-all duration-300 shadow-sm hover:shadow-md" 
                                   maxlength="255">
                            <p class="text-sm text-gray-500 mt-2">Provide a descriptive name for the document</p>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-tags text-green-500"></i>
                                Document Category <span class="text-red-500">*</span>
                            </label>
                            <select id="modalDocumentCategory" required onclick="event.stopPropagation();" class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 bg-white font-semibold text-base transition-all duration-300 shadow-sm hover:shadow-md">
                                <option value="" disabled selected>-- Select Category --</option>
                                <option value="Announcement">Announcement</option>
                                <option value="Meeting">Meeting</option>
                                <option value="Routing Slip">Routing Slip</option>
                                <option value="College Documents">College Documents</option>
                            </select>
                            <p class="text-sm text-gray-500 mt-2">Select the category for this document (required)</p>
                        </div>
                        
                        <!-- Faculty Assignment (shown only for Routing Slip) -->
                        <div id="modalFacultyAssignment" style="display: none;" class="mb-6">
                            <label class="block text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-user-tie text-green-500"></i>
                                Assign to Faculty <span class="text-red-500">*</span>
                            </label>
                            
                            <!-- Multi-Select Faculty Input with Tags -->
                            <div class="relative">
                                <div id="facultyMultiSelect" class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 bg-white font-semibold text-base transition-all duration-300 shadow-sm hover:shadow-md min-h-[48px] flex flex-wrap gap-2 items-center cursor-text">
                                    <!-- Selected faculty tags will appear here -->
                                    <input type="text" 
                                           id="facultySearchInput" 
                                           placeholder="Search and select faculty by name..."
                                           autocomplete="off"
                                           class="flex-1 min-w-[120px] outline-none bg-transparent">
                                    <button type="button" 
                                            id="facultyDoneButton" 
                                            class="hidden px-3 py-1.5 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition-colors duration-200 shadow-sm">
                                        Done
                                    </button>
                                </div>
                                
                                <!-- Dropdown Results -->
                                <div id="facultySearchResults" 
                                     class="hidden absolute z-10 w-full mt-2 bg-white border-2 border-gray-200 rounded-xl shadow-xl max-h-60 overflow-y-auto">
                                    <!-- Search results will be dynamically inserted here -->
                                </div>
                            </div>
                            
                            <p class="text-sm text-gray-500 mt-2">
                                Search and select multiple faculty members for this routing slip
                            </p>
                            
                            <!-- Hidden input to store selected faculty IDs as JSON array -->
                            <input type="hidden" id="selectedFacultyIds" value="[]">
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-eye text-green-500"></i>
                                Access Permissions <span class="text-red-500">*</span>
                            </label>
                            <select id="modalAvailabilitySelect" onclick="event.stopPropagation();" class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:ring-2 focus:ring-green-500 focus:border-green-500 bg-white font-semibold text-base transition-all duration-300 shadow-sm hover:shadow-md">
                                <option value="" disabled selected>-- Select Availability --</option>
                                <option value="public">Public</option>
                                <option value="private">Private</option>
                            </select>
                            <p class="text-sm text-gray-500 mt-2">Define who can access this document</p>
                        </div>
                        
                        <button type="button" id="modalUploadBtn" onclick="startModalUpload()" disabled class="w-full px-6 py-4 bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 disabled:from-gray-400 disabled:to-gray-500 text-white rounded-xl font-bold transition-all duration-300 text-base hover:shadow-xl transform hover:-translate-y-1 disabled:transform-none disabled:cursor-not-allowed">
                            <i class="fas fa-cloud-upload-alt mr-3"></i>
                            Upload Document
                        </button>
                    </div>
                </div>
                
                <!-- Upload Progress -->
                <div id="modalUploadProgress" style="display: none;" class="mt-6">
                    <div class="bg-gradient-to-br from-green-50 to-emerald-50 border-2 border-green-200 rounded-2xl p-6 shadow-xl">
                        <div class="flex items-center gap-4 mb-4">
                            <div class="animate-spin">
                                <div class="w-10 h-10 border-3 border-green-500 border-t-transparent rounded-full"></div>
                            </div>
                            <div class="flex-1">
                                <h4 class="text-lg font-bold text-gray-900">Processing Document...</h4>
                                <p class="text-sm text-gray-600" id="modalUploadStatus">Preparing upload...</p>
                            </div>
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-bold bg-green-100 text-green-700 border border-green-300" id="modalUploadTime">0s</span>
                        </div>
                        
                        <div class="w-full bg-gray-200 rounded-full h-3 mb-3 overflow-hidden shadow-inner">
                            <div class="bg-gradient-to-r from-green-500 to-emerald-600 h-3 rounded-full transition-all duration-500 ease-out shadow-lg" id="modalUploadProgressBar" style="width: 0%;"></div>
                        </div>
                        
                        <div class="flex justify-between text-sm text-gray-600 font-medium">
                            <span id="modalUploadPercent" class="text-green-600 font-bold">0%</span>
                            <span><span id="modalUploadSpeed" class="text-gray-700">0 KB/s</span> | <span id="modalUploadRemaining" class="text-gray-500">Calculating...</span></span>
                        </div>
                    </div>
                </div>
                
                <!-- Upload Success -->
                <div id="modalUploadSuccess" style="display: none;" class="mt-6">
                    <div class="p-6 bg-gradient-to-br from-emerald-50 to-green-50 border-2 border-emerald-200 text-emerald-800 rounded-2xl shadow-xl animate-fade-in">
                        <div class="flex items-start gap-4">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-emerald-100 rounded-full flex items-center justify-center shadow-lg">
                                    <i class="fas fa-check text-emerald-600 text-xl"></i>
                                </div>
                            </div>
                            <div class="flex-1">
                                <h4 class="font-bold text-emerald-900 mb-2 text-xl">Upload Completed Successfully!</h4>
                                <div id="modalUploadSuccessDetails" class="mt-3 text-sm text-emerald-700 space-y-2"></div>
                                <div id="modalUploadConfirmButton" class="mt-4"></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div id="modalUploadResults" class="mt-6"></div>
            </div>
        </div>
    </div>
</div>

<!-- Verify Document Modal -->
<div id="verifyDocumentModal" class="hidden fixed inset-0 z-50 overflow-y-auto flex items-center justify-center" style="display: none;">
    <div class="flex items-center justify-center min-h-screen px-4 w-full">
        <div class="fixed inset-0 bg-black/50 transition-opacity" onclick="closeVerifyDocumentModal()"></div>
        
        <div class="relative bg-white rounded-xl max-w-3xl w-full shadow-2xl transform transition-all max-h-[90vh] overflow-y-auto">
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-8 py-6">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center">
                        <i class="fas fa-shield-check text-white text-xl"></i>
                    </div>
                    <div class="flex-1">
                        <h2 class="text-2xl font-bold text-white">Verify Document</h2>
                        <p class="text-blue-100 text-sm mt-1">Verify document integrity using blockchain technology</p>
                    </div>
                    <button onclick="closeVerifyDocumentModal()" class="text-white/80 hover:text-white transition-colors p-2 hover:bg-white/20 rounded-lg">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
            </div>
            
            <!-- Modal Body -->
            <div class="p-8">
                <!-- Verify Results -->
                <div id="modalVerifyResults" style="display: none;" class="mb-8">
                    <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border-2 border-blue-200 rounded-2xl p-6 shadow-xl animate-fade-in">
                        <div id="modalVerifyContent"></div>
                    </div>
                </div>
                
                <!-- Verify by File Upload -->
                <div class="mt-8 pt-8 border-t-2 border-gray-200">
                    <h4 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-3">
                        <div class="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center">
                            <i class="fas fa-file-upload text-white text-sm"></i>
                        </div>
                        Verify by File Upload
                    </h4>
                    
                    <div class="border-3 border-dashed border-blue-300 rounded-2xl p-10 text-center cursor-pointer transition-all duration-300 hover:border-blue-500 hover:bg-gradient-to-br hover:from-blue-50 hover:to-indigo-50 hover:shadow-xl transform hover:scale-[1.02]"
                         id="modalVerifyFileArea"
                         onclick="document.getElementById('modalVerifyFileInput').click()">
                        <div class="w-16 h-16 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-2xl flex items-center justify-center mx-auto mb-4 transition-all duration-300 hover:shadow-lg">
                            <i class="fas fa-file-check text-3xl text-blue-600"></i>
                        </div>
                        <p class="text-lg font-bold text-gray-900 mb-3">
                            Upload file to verify integrity
                        </p>
                        <p class="text-gray-600 mb-6">
                            System will compute hash and verify against blockchain
                        </p>
                        <input type="file" id="modalVerifyFileInput" style="display: none;" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.txt">
                        <button type="button" class="px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl font-semibold transition-all duration-300 text-base hover:shadow-xl transform hover:-translate-y-1" onclick="event.stopPropagation(); document.getElementById('modalVerifyFileInput').click();">
                            <i class="fas fa-upload mr-3"></i>
                            Select File to Verify
                        </button>
                        <p class="text-sm text-gray-500 mt-4">Supported file types only</p>
                    </div>
                    
                    <div id="modalVerifyFileResults" class="mt-6"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
