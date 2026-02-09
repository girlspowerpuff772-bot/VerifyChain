<?php
/**
 * Upload & Verify Documents - Base44 Design
 */

$pageTitle = 'VerifyChain';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
?>

<!-- Enhanced Success Message -->
<?php if (isset($_GET['success'])): ?>
    <div id="successAlert" class="mb-6 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-start gap-3 shadow-lg animate-fade-in backdrop-blur-sm">
        <div class="flex-shrink-0">
            <div class="w-10 h-10 bg-emerald-100 rounded-full flex items-center justify-center">
                <i class="fas fa-check text-emerald-600 text-lg"></i>
            </div>
        </div>
        <div class="flex-1">
            <h4 class="font-semibold text-emerald-900 mb-1 text-lg">Operation Successful</h4>
            <p class="text-sm text-emerald-700"><?php echo htmlspecialchars($_GET['success']); ?></p>
        </div>
        <button type="button" onclick="this.parentElement.parentElement.remove()" class="flex-shrink-0 text-emerald-400 hover:text-emerald-600 transition-colors p-2 hover:bg-emerald-100 rounded-lg">
            <i class="fas fa-times"></i>
        </button>
    </div>
<?php endif; ?>

<!-- Enhanced Error Message -->
<?php if (isset($_GET['error'])): ?>
    <div id="errorAlert" class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-xl flex items-start gap-3 shadow-lg animate-fade-in backdrop-blur-sm">
        <div class="flex-shrink-0">
            <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                <i class="fas fa-exclamation-triangle text-red-600 text-lg"></i>
            </div>
        </div>
        <div class="flex-1">
            <h4 class="font-semibold text-red-900 mb-1 text-lg">System Error</h4>
            <p class="text-sm text-red-700"><?php echo htmlspecialchars($_GET['error']); ?></p>
        </div>
        <button type="button" onclick="this.parentElement.parentElement.remove()" class="flex-shrink-0 text-red-400 hover:text-red-600 transition-colors p-2 hover:bg-red-100 rounded-lg">
            <i class="fas fa-times"></i>
        </button>
    </div>
<?php endif; ?>

<!-- Page Header with Toggle -->
<div class="mb-8">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-start gap-6 mb-6">
        <!-- Mode Toggle Button -->
        <div class="flex bg-gray-100 rounded-xl p-1 shadow-inner">
            <button id="uploadModeBtn" onclick="switchMode('upload')" class="mode-toggle-btn px-6 py-3 rounded-lg font-semibold text-sm transition-all duration-300 bg-white text-blue-600 shadow-md">
                <i class="fas fa-cloud-upload-alt mr-2"></i>
                Upload Document
            </button>
            <button id="verifyModeBtn" onclick="switchMode('verify')" class="mode-toggle-btn px-6 py-3 rounded-lg font-semibold text-sm transition-all duration-300 text-gray-500 hover:text-gray-700">
                <i class="fas fa-shield-check mr-2"></i>
                Verify Document
            </button>
        </div>
    </div>
    
    <!-- Status Bar -->
    <div class="bg-gradient-to-r from-blue-50 to-indigo-50 border border-blue-200 rounded-xl p-4 shadow-sm">
        <div class="flex flex-wrap items-center gap-6 text-sm">
            <div class="flex items-center gap-2">
                <div class="w-3 h-3 bg-emerald-500 rounded-full animate-pulse"></div>
                <span class="text-gray-700 font-medium">System Status:</span>
                <span class="text-emerald-600 font-semibold">Online</span>
            </div>
            <div class="flex items-center gap-2">
                <i class="fas fa-link text-blue-500"></i>
                <span class="text-gray-700 font-medium">Blockchain:</span>
                <span class="text-blue-600 font-semibold">Connected</span>
            </div>
            <div class="flex items-center gap-2">
                <i class="fas fa-network-wired text-indigo-500"></i>
                <span class="text-gray-700 font-medium">IPFS:</span>
                <span class="text-indigo-600 font-semibold">Active</span>
            </div>
        </div>
    </div>
</div>

<!-- Main Content Container -->
<div class="max-w-7xl mx-auto">
    <!-- Upload Section -->
    <div id="uploadSection" class="mode-section">
        <div class="bg-white border border-gray-200 rounded-2xl shadow-xl overflow-hidden">
            <!-- Section Header -->
            <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-8 py-6">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center">
                        <i class="fas fa-cloud-upload-alt text-white text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-white">Document Upload Portal</h2>
                        <p class="text-blue-100 text-sm mt-1">Securely upload documents to the blockchain network</p>
                    </div>
                </div>
            </div>
            <div class="p-8">
                <!-- Upload Area with Enhanced Feedback -->
                <div id="uploadArea" 
                     class="border-3 border-dashed border-blue-300 rounded-2xl p-12 text-center cursor-pointer transition-all duration-300 hover:border-blue-500 hover:bg-gradient-to-br hover:from-blue-50 hover:to-indigo-50 hover:shadow-xl transform hover:scale-[1.02]"
                     onclick="document.getElementById('fileInput').click()">
                    <div class="w-20 h-20 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-2xl flex items-center justify-center mx-auto mb-6 transition-all duration-300 hover:shadow-lg">
                        <i class="fas fa-cloud-upload-alt text-4xl text-blue-600"></i>
                    </div>
                    <p class="text-xl font-bold text-gray-900 mb-3">
                        Drop documents here to upload
                    </p>
                    <p class="text-gray-600 mb-6 text-lg">
                        or click to browse from your computer
                    </p>
                    <input type="file" id="fileInput" multiple style="display: none;" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.txt">
                    <button type="button" class="px-8 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white rounded-xl font-semibold transition-all duration-300 text-base hover:shadow-xl transform hover:-translate-y-1" onclick="event.stopPropagation(); document.getElementById('fileInput').click();">
                        <i class="fas fa-folder-open mr-3"></i>
                        Select Documents
                    </button>
                    <div class="mt-6 space-y-2">
                        <p class="text-sm text-gray-500 font-medium">Maximum file size: <span class="text-blue-600 font-bold">10MB</span></p>
                        <p class="text-sm text-gray-500">Supported formats: PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, JPG, PNG, GIF, TXT</p>
                    </div>
                </div>
                
                <!-- Enhanced File Selected Section -->
                <div id="fileSelectedSection" style="display: none;" class="mt-6" onclick="event.stopPropagation();">
                    <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border-2 border-blue-200 rounded-2xl p-6 shadow-xl" onclick="event.stopPropagation();">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-xl flex items-center justify-center flex-shrink-0 shadow-lg">
                                <i class="fas fa-file text-white text-xl"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="text-lg font-bold text-gray-900 truncate" id="selectedFileName">File selected</h4>
                                <p class="text-sm text-gray-600 font-medium" id="selectedFileSize">0 KB</p>
                            </div>
                            <button type="button" onclick="clearFileSelection()" class="p-3 text-gray-400 hover:text-red-500 transition-all duration-300 hover:bg-red-50 rounded-xl shadow-md hover:shadow-lg" title="Remove file">
                                <i class="fas fa-times text-lg"></i>
                            </button>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-edit text-blue-500"></i>
                                Document Name <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="documentTitle" onclick="event.stopPropagation();" placeholder="Enter document name (e.g., 'Thesis-Chapter-1')" 
                                   class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white font-semibold text-base transition-all duration-300 shadow-sm hover:shadow-md" 
                                   maxlength="255">
                            <p class="text-sm text-gray-500 mt-2">Provide a descriptive name for the document</p>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                                <i class="fas fa-eye text-blue-500"></i>
                                Access Permissions <span class="text-red-500">*</span>
                            </label>
                            <select id="availabilitySelect" onclick="event.stopPropagation();" class="w-full px-4 py-3 border-2 border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 bg-white font-semibold text-base transition-all duration-300 shadow-sm hover:shadow-md">
                                <option value="" disabled selected>-- Select Availability --</option>
                                <option value="public">🌐 Public</option>
                                <option value="private">🔒 Private</option>
                            </select>
                            <p class="text-sm text-gray-500 mt-2">Define who can access this document</p>
                        </div>
                        
                        <button type="button" id="uploadBtn" onclick="startUpload()" disabled class="w-full px-6 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 disabled:from-gray-400 disabled:to-gray-500 text-white rounded-xl font-bold transition-all duration-300 text-base hover:shadow-xl transform hover:-translate-y-1 disabled:transform-none disabled:cursor-not-allowed">
                            <i class="fas fa-cloud-upload-alt mr-3"></i>
                            Upload Document
                        </button>
                    </div>
                </div>
                
                <!-- Enhanced Upload Progress -->
                <div id="uploadProgress" style="display: none;" class="mt-6">
                    <div class="bg-gradient-to-br from-blue-50 to-indigo-50 border-2 border-blue-200 rounded-2xl p-6 shadow-xl">
                        <div class="flex items-center gap-4 mb-4">
                            <div class="animate-spin">
                                <div class="w-10 h-10 border-3 border-blue-500 border-t-transparent rounded-full"></div>
                            </div>
                            <div class="flex-1">
                                <h4 class="text-lg font-bold text-gray-900">Processing Document...</h4>
                                <p class="text-sm text-gray-600" id="uploadStatus">Preparing upload...</p>
                            </div>
                            <span class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-bold bg-blue-100 text-blue-700 border border-blue-300" id="uploadTime">0s</span>
                        </div>
                        
                        <div class="w-full bg-gray-200 rounded-full h-3 mb-3 overflow-hidden shadow-inner">
                            <div class="bg-gradient-to-r from-blue-500 to-indigo-600 h-3 rounded-full transition-all duration-500 ease-out shadow-lg" id="uploadProgressBar" style="width: 0%;"></div>
                        </div>
                        
                        <div class="flex justify-between text-sm text-gray-600 font-medium">
                            <span id="uploadPercent" class="text-blue-600 font-bold">0%</span>
                            <span><span id="uploadSpeed" class="text-gray-700">0 KB/s</span> | <span id="uploadRemaining" class="text-gray-500">Calculating...</span></span>
                        </div>
                        
                        <!-- Upload Steps Indicator -->
                        <div class="mt-4 pt-4 border-t border-blue-200">
                            <div class="flex items-center justify-between text-sm">
                                <div class="flex items-center gap-2" id="step1">
                                    <div class="w-6 h-6 bg-blue-500 rounded-full flex items-center justify-center">
                                        <i class="fas fa-check text-white text-xs"></i>
                                    </div>
                                    <span class="text-blue-600 font-semibold">Upload</span>
                                </div>
                                <div class="flex items-center gap-2" id="step2">
                                    <div class="w-6 h-6 bg-gray-300 rounded-full flex items-center justify-center">
                                        <i class="fas fa-circle text-white text-xs"></i>
                                    </div>
                                    <span class="text-gray-400">IPFS</span>
                                </div>
                                <div class="flex items-center gap-2" id="step3">
                                    <div class="w-6 h-6 bg-gray-300 rounded-full flex items-center justify-center">
                                        <i class="fas fa-circle text-white text-xs"></i>
                                    </div>
                                    <span class="text-gray-400">Blockchain</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Enhanced Upload Success -->
                <div id="uploadSuccess" style="display: none;" class="mt-6">
                    <div class="p-6 bg-gradient-to-br from-emerald-50 to-green-50 border-2 border-emerald-200 text-emerald-800 rounded-2xl shadow-xl animate-fade-in">
                        <div class="flex items-start gap-4">
                            <div class="flex-shrink-0">
                                <div class="w-12 h-12 bg-emerald-100 rounded-full flex items-center justify-center shadow-lg">
                                    <i class="fas fa-check text-emerald-600 text-xl"></i>
                                </div>
                            </div>
                            <div class="flex-1">
                                <h4 class="font-bold text-emerald-900 mb-2 text-xl">Upload Completed Successfully!</h4>
                                <div id="uploadSuccessDetails" class="mt-3 text-sm text-emerald-700 space-y-2"></div>
                            </div>
                            <button type="button" onclick="this.parentElement.parentElement.style.display='none'" class="flex-shrink-0 text-emerald-400 hover:text-emerald-600 transition-colors p-2 hover:bg-emerald-100 rounded-lg">
                                <i class="fas fa-times text-lg"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div id="uploadResults" class="mt-6"></div>
                
                <!-- Blockchain Process Info -->
                <div class="mt-8 p-6 bg-gradient-to-br from-gray-50 to-blue-50 border border-gray-200 rounded-2xl shadow-lg">
                    <h4 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-3">
                        <div class="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center">
                            <i class="fas fa-info-circle text-white text-sm"></i>
                        </div>
                        Secure Upload Process
                    </h4>
                    <div class="space-y-4">
                        <div class="flex gap-4">
                            <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white text-sm font-bold flex-shrink-0 shadow-lg">1</div>
                            <div class="flex-1">
                                <p class="text-base font-bold text-gray-900">Secure Upload</p>
                                <p class="text-sm text-gray-600">Document is encrypted and uploaded to secure servers</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white text-sm font-bold flex-shrink-0 shadow-lg">2</div>
                            <div class="flex-1">
                                <p class="text-base font-bold text-gray-900">IPFS Storage</p>
                                <p class="text-sm text-gray-600">File is distributed across the IPFS network for redundancy</p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="w-8 h-8 rounded-full bg-purple-500 flex items-center justify-center text-white text-sm font-bold flex-shrink-0 shadow-lg">3</div>
                            <div class="flex-1">
                                <p class="text-base font-bold text-gray-900">Blockchain Verification</p>
                                <p class="text-sm text-gray-600">Document hash is permanently recorded on the blockchain</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Verify Section -->
    <div id="verifySection" class="mode-section" style="display: none;">
        <div class="bg-white border border-gray-200 rounded-2xl shadow-xl overflow-hidden">
            <!-- Section Header -->
            <div class="bg-gradient-to-r from-emerald-500 to-emerald-600 px-8 py-6">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-white/20 backdrop-blur-sm rounded-xl flex items-center justify-center">
                        <i class="fas fa-shield-check text-white text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-2xl font-bold text-white">Document Verification Portal</h2>
                        <p class="text-emerald-100 text-sm mt-1">Verify document integrity using blockchain technology</p>
                    </div>
                </div>
            </div>
            <div class="p-8">
                
                <!-- Enhanced Verify Form -->
                <form id="verifyForm" class="mb-8">
                    <div class="mb-6">
                        <label class="block text-base font-bold text-gray-800 mb-3 flex items-center gap-2">
                            <i class="fas fa-fingerprint text-emerald-500"></i>
                            Document Hash or IPFS CID
                        </label>
                        <div class="relative">
                            <input type="text" 
                                   class="w-full px-4 py-3 pr-12 border-2 border-gray-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all duration-300 font-mono text-base shadow-sm hover:shadow-md"
                                   id="verifyHash" 
                                   placeholder="Enter SHA-256 hash or IPFS CID"
                                   required>
                            <button type="button" onclick="clearVerifyHash()" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors p-2 hover:bg-gray-100 rounded-lg">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <small class="text-sm text-gray-500 mt-2 block">
                            Enter the document hash to verify its authenticity and integrity
                        </small>
                    </div>
                    
                    <button type="submit" class="w-full px-6 py-4 bg-gradient-to-r from-emerald-600 to-green-600 hover:from-emerald-700 hover:to-green-700 text-white rounded-xl font-bold transition-all duration-300 text-base hover:shadow-xl transform hover:-translate-y-1">
                        <i class="fas fa-search mr-3"></i>
                        Verify Document
                    </button>
                </form>
                
                <!-- Enhanced Verify Results -->
                <div id="verifyResults" style="display: none;" class="mb-8">
                    <div class="bg-gradient-to-br from-emerald-50 to-green-50 border-2 border-emerald-200 rounded-2xl p-6 shadow-xl animate-fade-in">
                        <div id="verifyContent"></div>
                    </div>
                </div>
                
                <!-- Alternative: Upload File to Verify -->
                <div class="mt-8 pt-8 border-t-2 border-gray-200">
                    <h4 class="text-lg font-bold text-gray-900 mb-4 flex items-center gap-3">
                        <div class="w-8 h-8 bg-emerald-500 rounded-lg flex items-center justify-center">
                            <i class="fas fa-file-upload text-white text-sm"></i>
                        </div>
                        Verify by File Upload
                    </h4>
                    
                    <div class="border-3 border-dashed border-emerald-300 rounded-2xl p-10 text-center cursor-pointer transition-all duration-300 hover:border-emerald-500 hover:bg-gradient-to-br hover:from-emerald-50 hover:to-green-50 hover:shadow-xl transform hover:scale-[1.02]"
                         id="verifyFileArea"
                         onclick="document.getElementById('verifyFileInput').click()">
                        <div class="w-16 h-16 bg-gradient-to-br from-emerald-100 to-green-100 rounded-2xl flex items-center justify-center mx-auto mb-4 transition-all duration-300 hover:shadow-lg">
                            <i class="fas fa-file-check text-3xl text-emerald-600"></i>
                        </div>
                        <p class="text-lg font-bold text-gray-900 mb-3">
                            Upload file to verify integrity
                        </p>
                        <p class="text-gray-600 mb-6">
                            System will compute hash and verify against blockchain
                        </p>
                        <input type="file" id="verifyFileInput" style="display: none;" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.txt">
                        <button type="button" class="px-8 py-4 bg-gradient-to-r from-emerald-600 to-green-600 hover:from-emerald-700 hover:to-green-700 text-white rounded-xl font-semibold transition-all duration-300 text-base hover:shadow-xl transform hover:-translate-y-1" onclick="event.stopPropagation(); document.getElementById('verifyFileInput').click();">
                            <i class="fas fa-upload mr-3"></i>
                            Select File to Verify
                        </button>
                        <p class="text-sm text-gray-500 mt-4">Supported file types only</p>
                    </div>
                    
                    <div id="verifyFileResults" class="mt-6"></div>
                </div>
                
                <!-- Verification Info -->
                <div class="mt-8 p-6 bg-gradient-to-br from-blue-50 to-emerald-50 border border-blue-200 rounded-2xl shadow-lg">
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 bg-blue-500 rounded-lg flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-info-circle text-white text-sm"></i>
                        </div>
                        <div class="text-sm text-blue-800">
                            <p class="font-bold text-base mb-2">How Verification Works</p>
                            <p class="text-gray-700 leading-relaxed">The system computes the file's SHA-256 hash and cross-references it with blockchain records to ensure the document hasn't been tampered with since upload. This provides cryptographic proof of document integrity.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Mode Toggle Functionality
function switchMode(mode) {
    const uploadSection = document.getElementById('uploadSection');
    const verifySection = document.getElementById('verifySection');
    const uploadBtn = document.getElementById('uploadModeBtn');
    const verifyBtn = document.getElementById('verifyModeBtn');
    
    if (mode === 'upload') {
        // Hide verify section
        verifySection.style.opacity = '0';
        verifySection.style.transform = 'translateY(20px)';
        setTimeout(() => {
            verifySection.style.display = 'none';
        }, 300);
        
        // Show upload section
        uploadSection.style.display = 'block';
        uploadSection.style.opacity = '0';
        uploadSection.style.transform = 'translateY(20px)';
        
        // Trigger animation
        setTimeout(() => {
            uploadSection.style.opacity = '1';
            uploadSection.style.transform = 'translateY(0)';
        }, 10);
        
        // Update button styles
        uploadBtn.className = 'mode-toggle-btn px-6 py-3 rounded-lg font-semibold text-sm transition-all duration-300 bg-white text-blue-600 shadow-md';
        verifyBtn.className = 'mode-toggle-btn px-6 py-3 rounded-lg font-semibold text-sm transition-all duration-300 text-gray-500 hover:text-gray-700';
    } else {
        // Hide upload section
        uploadSection.style.opacity = '0';
        uploadSection.style.transform = 'translateY(20px)';
        setTimeout(() => {
            uploadSection.style.display = 'none';
        }, 300);
        
        // Show verify section
        verifySection.style.display = 'block';
        verifySection.style.opacity = '0';
        verifySection.style.transform = 'translateY(20px)';
        
        // Trigger animation
        setTimeout(() => {
            verifySection.style.opacity = '1';
            verifySection.style.transform = 'translateY(0)';
        }, 10);
        
        // Update button styles
        uploadBtn.className = 'mode-toggle-btn px-6 py-3 rounded-lg font-semibold text-sm transition-all duration-300 text-gray-500 hover:text-gray-700';
        verifyBtn.className = 'mode-toggle-btn px-6 py-3 rounded-lg font-semibold text-sm transition-all duration-300 bg-white text-emerald-600 shadow-md';
    }
}

// Enhanced Upload functionality with better error handling
const uploadArea = document.getElementById('uploadArea');
const fileInput = document.getElementById('fileInput');
const uploadProgress = document.getElementById('uploadProgress');
const uploadSuccess = document.getElementById('uploadSuccess');
const uploadResults = document.getElementById('uploadResults');

// File validation constants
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

// Enhanced drag and drop handlers with visual feedback
['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    uploadArea.addEventListener(eventName, preventDefaults, false);
});

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

['dragenter', 'dragover'].forEach(eventName => {
    uploadArea.addEventListener(eventName, () => {
        uploadArea.classList.add('border-blue-500', 'bg-blue-50', 'scale-105');
        uploadArea.classList.remove('border-gray-300');
    }, false);
});

['dragleave', 'drop'].forEach(eventName => {
    uploadArea.addEventListener(eventName, () => {
        uploadArea.classList.remove('border-blue-500', 'bg-blue-50', 'scale-105');
        uploadArea.classList.add('border-gray-300');
    }, false);
});

uploadArea.addEventListener('drop', handleDrop, false);

function handleDrop(e) {
    const dt = e.dataTransfer;
    const files = dt.files;
    handleFiles(files);
}

fileInput.addEventListener('change', function() {
    showFileSelection(this.files);
});

// Availability select change handler with validation
document.getElementById('availabilitySelect').addEventListener('change', function() {
    const uploadBtn = document.getElementById('uploadBtn');
    uploadBtn.disabled = !this.value;
    
    if (this.value) {
        uploadBtn.classList.remove('disabled:bg-gray-300');
        uploadBtn.classList.add('hover:bg-blue-700');
    } else {
        uploadBtn.classList.add('disabled:bg-gray-300');
        uploadBtn.classList.remove('hover:bg-blue-700');
    }
});

let selectedFiles = [];
let uploadStartTime = null;
let uploadTimer = null;

// Enhanced file validation
function validateFile(file) {
    const errors = [];
    
    // Check file size
    if (file.size > MAX_FILE_SIZE) {
        errors.push(`File size (${formatBytes(file.size)}) exceeds 10MB limit`);
    }
    
    // Check file type
    if (!ALLOWED_TYPES[file.type]) {
        errors.push(`File type not supported: ${file.type || 'Unknown'}`);
    }
    
    // Check filename length
    if (file.name.length > 255) {
        errors.push('Filename too long (max 255 characters)');
    }
    
    return errors;
}

function showFileSelection(files) {
    if (files.length === 0) return;
    
    // Validate all files
    const validationErrors = [];
    const validFiles = [];
    
    for (let file of files) {
        const errors = validateFile(file);
        if (errors.length > 0) {
            validationErrors.push(`${file.name}: ${errors.join(', ')}`);
        } else {
            validFiles.push(file);
        }
    }
    
    // Show validation errors if any
    if (validationErrors.length > 0) {
        showValidationError(validationErrors);
        return;
    }
    
    selectedFiles = validFiles;
    const fileSelectedSection = document.getElementById('fileSelectedSection');
    const fileName = document.getElementById('selectedFileName');
    const fileSize = document.getElementById('selectedFileSize');
    
    if (validFiles.length === 1) {
        fileName.textContent = validFiles[0].name;
        fileSize.textContent = formatBytes(validFiles[0].size);
        
        // Auto-populate the filename field with the original filename (without extension)
        const fileNameWithoutExt = validFiles[0].name.substring(0, validFiles[0].name.lastIndexOf('.'));
        document.getElementById('documentTitle').value = fileNameWithoutExt;
    } else {
        fileName.textContent = validFiles.length + ' files selected';
        let totalSize = 0;
        for (let f of validFiles) totalSize += f.size;
        fileSize.textContent = formatBytes(totalSize) + ' total';
        
        // Clear filename field for multiple files
        document.getElementById('documentTitle').value = '';
    }
    
    fileSelectedSection.style.display = 'block';
    document.getElementById('availabilitySelect').value = '';
    document.getElementById('uploadBtn').disabled = true;
    
    // Animate the appearance
    fileSelectedSection.classList.add('animate-fade-in');
}

function showValidationError(errors) {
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
    uploadResults.appendChild(errorDiv);
    
    // Auto-remove after 10 seconds
    setTimeout(() => {
        if (errorDiv.parentNode) {
            errorDiv.remove();
        }
    }, 10000);
}

function clearFileSelection() {
    selectedFiles = [];
    const fileSelectedSection = document.getElementById('fileSelectedSection');
    fileSelectedSection.style.display = 'none';
    
    // Clear form fields
    document.getElementById('availabilitySelect').value = '';
    document.getElementById('documentTitle').value = '';
    document.getElementById('uploadBtn').disabled = true;
    
    // Clear any existing validation errors
    const validationErrors = uploadResults.querySelectorAll('.bg-red-50');
    validationErrors.forEach(error => error.remove());
}

async function startUpload() {
    const availability = document.getElementById('availabilitySelect').value;
    const customFileName = document.getElementById('documentTitle').value;
    
    if (!availability) {
        showUploadError('Please select document availability before uploading.');
        return;
    }
    
    if (!customFileName) {
        showUploadError('Please enter a file name before uploading.');
        return;
    }
    
    if (selectedFiles.length === 0) {
        showUploadError('No files selected.');
        return;
    }
    
    document.getElementById('fileSelectedSection').style.display = 'none';
    
    // Start upload timer
    uploadStartTime = Date.now();
    updateUploadTimer();
    
    for (let i = 0; i < selectedFiles.length; i++) {
        await uploadFile(selectedFiles[i], availability, customFileName);
        
        // Update progress steps
        updateUploadSteps(i + 1, selectedFiles.length);
    }
    
    // Clear timer and selection after upload
    if (uploadTimer) {
        clearInterval(uploadTimer);
        uploadTimer = null;
    }
    clearFileSelection();
}

function updateUploadTimer() {
    uploadTimer = setInterval(() => {
        if (uploadStartTime) {
            const elapsed = Math.floor((Date.now() - uploadStartTime) / 1000);
            document.getElementById('uploadTime').textContent = elapsed + 's';
        }
    }, 1000);
}

function updateUploadSteps(current, total) {
    const progress = (current / total) * 100;
    
    // Update step indicators
    if (progress >= 33) {
        document.getElementById('step2').innerHTML = '<i class="fas fa-circle text-blue-500 text-xs"></i><span class="text-gray-600">IPFS</span>';
    }
    if (progress >= 66) {
        document.getElementById('step3').innerHTML = '<i class="fas fa-circle text-blue-500 text-xs"></i><span class="text-gray-600">Blockchain</span>';
    }
}

async function handleFiles(files) {
    if (files.length === 0) return;
    showFileSelection(files);
}

async function uploadFile(file, availability, customFileName) {
    // Show progress
    uploadProgress.style.display = 'block';
    uploadSuccess.style.display = 'none';
    
    document.getElementById('uploadStatus').textContent = 'Uploading ' + file.name + '...';
    document.getElementById('uploadProgressBar').style.width = '0%';
    document.getElementById('uploadPercent').textContent = '0%';
    
    // Get file extension and add it to custom filename if not present
    const fileExtension = file.name.substring(file.name.lastIndexOf('.'));
    const finalFileName = customFileName.includes('.') ? customFileName : customFileName; // Don't add extension automatically
    
    const formData = new FormData();
    formData.append('file', file);
    formData.append('userId', '<?php echo $_SESSION["user_id"]; ?>');
    formData.append('userRole', 'admin');
    formData.append('availability', availability);
    formData.append('customFileName', finalFileName);
    formData.append('originalExtension', fileExtension); // Send extension separately
    
    try {
        const xhr = new XMLHttpRequest();
        
        // Track upload progress
        xhr.upload.addEventListener('progress', (e) => {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                document.getElementById('uploadProgressBar').style.width = percent + '%';
                document.getElementById('uploadPercent').textContent = percent + '%';
                document.getElementById('uploadSpeed').textContent = formatBytes(e.loaded) + ' / ' + formatBytes(e.total);
            }
        });
        
        // Handle completion
        xhr.addEventListener('load', () => {
            uploadProgress.style.display = 'none';
            
            if (xhr.status === 200) {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    // Show success toast
                    showToast(
                        'Upload Successful!',
                        `Document "${response.filename}" uploaded successfully. Control ID: ${response.documentControlId}`,
                        'success'
                    );
                    
                    uploadSuccess.style.display = 'block';
                    let successHtml = 
                        'File: <strong>' + response.filename + '</strong><br>' +
                        'Control ID: <strong>' + response.documentControlId + '</strong><br>' +
                        'Size: ' + formatBytes(response.fileSize) + '<br>' +
                        'SHA-256: <code class="text-xs">' + response.sha256Hash.substring(0, 16) + '...</code>';
                    
                    // Handle queued uploads
                    if (response.queued) {
                        successHtml += '<br><div class="mt-2 p-2 bg-yellow-50 border border-yellow-200 rounded text-xs text-yellow-800"><i class="fas fa-clock"></i> ' + response.message + '</div>';
                    } else {
                        successHtml += '<br><div class="mt-2 p-2 bg-green-50 border border-green-200 rounded text-xs text-green-800"><i class="fas fa-check"></i> ' + response.message + '</div>';
                    }
                    
                    document.getElementById('uploadSuccessDetails').innerHTML = successHtml;
                    
                    // Redirect to dashboard with success message after 2 seconds
                    setTimeout(() => {
                        const successType = response.queued ? 'queued' : 'uploaded';
                        window.location.href = 'dashboard.php?success=' + successType;
                    }, 2000);
                    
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
                    uploadResults.appendChild(resultDiv);
                } else {
                    showUploadError(response.error || 'Upload failed');
                }
            } else if (xhr.status === 202) {
                // Accepted but queued (offline upload)
                uploadProgress.style.display = 'none';
                try {
                    const response = JSON.parse(xhr.responseText);
                    uploadSuccess.style.display = 'block';
                    let successHtml = 
                        'File: <strong>' + response.filename + '</strong><br>' +
                        'Control ID: <strong>' + response.documentControlId + '</strong><br>' +
                        'Size: ' + formatBytes(response.fileSize) + '<br>' +
                        'SHA-256: <code class="text-xs">' + response.sha256Hash.substring(0, 16) + '...</code>';
                    
                    successHtml += '<br><div class="mt-2 p-2 bg-yellow-50 border border-yellow-200 rounded text-xs text-yellow-800"><i class="fas fa-clock"></i> ' + response.message + '</div>';
                    
                    document.getElementById('uploadSuccessDetails').innerHTML = successHtml;
                    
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
                    uploadResults.appendChild(resultDiv);
                } catch (e) {
                    showUploadError('Upload accepted but queued for later processing');
                }
            } else if (xhr.status === 200) {
                const response = JSON.parse(xhr.responseText);
                if (!response.success && response.error && response.error.includes('offline')) {
                    // Handle offline error specifically
                    showToast('Cannot Upload Offline', response.error || 'Please check your internet connection', 'error');
                    showUploadError(response.error || 'Cannot upload while offline');
                } else if (response.success) {
                    // This is handled in the success block above
                    return;
                } else {
                    showUploadError(response.error || 'Upload failed');
                }
            } else if (xhr.status === 409) {
                // Duplicate document detected
                try {
                    const response = JSON.parse(xhr.responseText);
                    showDuplicateWarning(response);
                } catch (e) {
                    showUploadError('Duplicate document detected');
                }
            } else {
                try {
                    const response = JSON.parse(xhr.responseText);
                    showUploadError(response.error || 'Upload failed with status ' + xhr.status);
                } catch (e) {
                    showUploadError('Upload failed with status ' + xhr.status);
                }
            }
        });
        
        xhr.addEventListener('error', () => {
            uploadProgress.style.display = 'none';
            showUploadError('Network error occurred during upload');
        });
        
        // Use PHP backend with offline support
        xhr.open('POST', '../api/upload.php');
        xhr.send(formData);
        
    } catch (error) {
        uploadProgress.style.display = 'none';
        showUploadError('Upload error: ' + error.message);
    }
}

/**
 * Show toast notification
 */
function showToast(title, message, type = 'info') {
    // Create toast container if it doesn't exist
    let toastContainer = document.getElementById('toastContainer');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'toastContainer';
        toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
        toastContainer.style.zIndex = '1050';
        document.body.appendChild(toastContainer);
    }

    // Create toast element
    const toastId = 'toast-' + Date.now();
    const toastHtml = `
        <div id="${toastId}" class="toast align-items-center text-white bg-${type === 'success' ? 'success' : type === 'error' ? 'danger' : 'primary'} border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <strong>${title}</strong><br>
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;

    // Add toast to container
    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    const toastElement = document.getElementById(toastId);

    // Initialize and show toast
    const toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: type === 'error' ? 5000 : 3000 // Errors stay longer
    });
    
    toast.show();

    // Remove toast element after it's hidden
    toastElement.addEventListener('hidden.bs.toast', () => {
        toastElement.remove();
    });
}

function showUploadError(message, isWarning = false) {
    // Show toast notification
    showToast(
        isWarning ? 'Upload Warning' : 'Upload Failed',
        message,
        isWarning ? 'warning' : 'error'
    );
    
    // Also show traditional alert for detailed info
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
    uploadResults.appendChild(errorDiv);
    
    // Auto-remove after 15 seconds for errors, 10 for warnings
    setTimeout(() => {
        if (errorDiv.parentNode) {
            errorDiv.remove();
        }
    }, isWarning ? 10000 : 15000);
}

function showDuplicateWarning(response) {
    const dup = response.duplicate || {};
    const warnDiv = document.createElement('div');
    warnDiv.className = 'p-4 bg-yellow-50 border border-yellow-300 rounded-lg text-sm mb-2';
    warnDiv.innerHTML = `
        <div class="flex items-start gap-3 text-yellow-800">
            <i class="fas fa-copy text-xl text-yellow-600 mt-0.5"></i>
            <div class="flex-1">
                <p class="font-semibold text-yellow-900 mb-1">Duplicate Document</p>
                <p class="text-xs mb-2">This file already exists in the system. Please select a different file.</p>
                <div class="bg-white border border-yellow-200 rounded p-2 text-xs space-y-1">
                    <p><strong>ID:</strong> ${dup.documentControlId || 'N/A'}</p>
                    <p><strong>Name:</strong> ${dup.documentName || 'N/A'}</p>
                    ${dup.ipfsHash ? '<p><strong>IPFS:</strong> <code>' + dup.ipfsHash.substring(0, 20) + '...</code></p>' : ''}
                </div>
                <button type="button" onclick="this.closest('.mb-2').remove();" class="mt-3 px-4 py-1.5 bg-yellow-600 hover:bg-yellow-700 text-white rounded text-xs font-medium transition-colors">
                    Okay
                </button>
            </div>
        </div>
    `;
    uploadResults.appendChild(warnDiv);
}

// Enhanced verify by hash/CID with better error handling
document.getElementById('verifyForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const hash = document.getElementById('verifyHash').value.trim();
    
    if (!hash) {
        showVerifyError('Please enter a document hash or IPFS CID');
        return;
    }
    
    // Validate hash format
    if (!isValidHashFormat(hash)) {
        showVerifyError('Invalid hash format. Please enter a valid SHA-256 hash or IPFS CID.');
        return;
    }
    
    const verifyResults = document.getElementById('verifyResults');
    const verifyContent = document.getElementById('verifyContent');
    
    verifyResults.style.display = 'block';
    verifyContent.innerHTML = `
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
            verifyContent.innerHTML = `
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
                                <span class="text-xs ml-2">${data.uploadDate || 'N/A'}</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        } else {
            verifyContent.innerHTML = `
                <div class="text-center">
                    <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-times-circle text-2xl text-red-600"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 mb-2">Document Not Found</h3>
                    <p class="text-sm text-gray-600 mb-4">No document found with this hash or CID in the system.</p>
                    <div class="text-left bg-white border border-gray-200 rounded-lg p-3 text-xs font-mono text-gray-600">
                        <div class="font-medium mb-1">Searched for:</div>
                        <div class="break-all bg-gray-50 p-2 rounded">${hash}</div>
                    </div>
                </div>
            `;
        }
    })
    .catch(error => {
        verifyContent.innerHTML = `
            <div class="text-center">
                <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-exclamation-triangle text-2xl text-yellow-600"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-900 mb-2">Verification Error</h3>
                <p class="text-sm text-gray-600 mb-4">${error.message || 'Failed to connect to verification service'}</p>
                <div class="text-left bg-white border border-gray-200 rounded-lg p-3 text-xs font-mono text-gray-600">
                    <div class="font-medium mb-1">Hash:</div>
                    <div class="break-all bg-gray-50 p-2 rounded">${hash}</div>
                </div>
            </div>
        `;
    });
});

// Hash validation helper
function isValidHashFormat(hash) {
    // SHA-256 hash (64 hex characters) or IPFS CID (starts with Qm or bafy)
    const sha256Regex = /^[a-fA-F0-9]{64}$/;
    const ipfsRegex = /^(Qm[1-9A-HJ-NP-Za-km-z]{44}|b[a-z2-7]{58}|z[1-9A-HJ-NP-Za-km-z]{48})$/;
    return sha256Regex.test(hash) || ipfsRegex.test(hash);
}

// Clear verify hash function
function clearVerifyHash() {
    document.getElementById('verifyHash').value = '';
    document.getElementById('verifyResults').style.display = 'none';
}

// Show verify error
function showVerifyError(message) {
    const verifyResults = document.getElementById('verifyResults');
    const verifyContent = document.getElementById('verifyContent');
    
    verifyResults.style.display = 'block';
    verifyContent.innerHTML = `
        <div class="p-4 bg-red-50 border border-red-200 text-red-800 rounded-lg flex items-start gap-3">
            <div class="flex-shrink-0">
                <div class="w-8 h-8 bg-red-100 rounded-full flex items-center justify-center">
                    <i class="fas fa-exclamation-circle text-red-600"></i>
                </div>
            </div>
            <div class="flex-1">
                <h4 class="font-semibold text-red-900 mb-1">Verification Error</h4>
                <p class="text-sm text-red-700">${message}</p>
            </div>
        </div>
    `;
}

// Enhanced verify file upload with better validation and UI
document.getElementById('verifyFileInput').addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    
    // Validate file
    const errors = validateFile(file);
    if (errors.length > 0) {
        showVerifyFileError(errors);
        this.value = ''; // Clear the input
        return;
    }
    
    const resultsDiv = document.getElementById('verifyFileResults');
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
    
    // Try Node.js backend first, fallback to PHP endpoint
    const backendUrl = 'http://localhost:3001/api/verify';
    const phpUrl = '../api/verify.php';
    
    // Function to try verification with a specific endpoint
    const tryVerify = async (url, endpointName) => {
        try {
            const response = await fetch(url, {
                method: 'POST',
                body: formData
            });
            
            if (!response.ok) {
                // If Node.js backend is not available, try PHP fallback
                if (endpointName === 'nodejs' && response.status >= 500) {
                    console.warn('Node.js backend unavailable, trying PHP endpoint...');
                    return await tryVerify(phpUrl, 'php');
                }
                throw new Error(`Server responded with status ${response.status}`);
            }
            
            const data = await response.json();
            return { success: true, data, endpoint: endpointName };
        } catch (error) {
            // If Node.js fails, try PHP fallback
            if (endpointName === 'nodejs') {
                console.warn('Node.js backend error, trying PHP endpoint...', error);
                return await tryVerify(phpUrl, 'php');
            }
            throw error;
        }
    };
    
    tryVerify(backendUrl, 'nodejs')
    .then(({ data, endpoint }) => {
        // Log which endpoint was used
        if (endpoint === 'php') {
            console.info('Using PHP verification endpoint (Node.js backend unavailable)');
        }
        
        // Handle response - check for both success and isValid fields
        const isValid = data.isValid !== undefined ? data.isValid : (data.success && data.isValid !== false);
        const message = data.message || 'Verification completed';
        
        if (isValid) {
            resultsDiv.innerHTML = `
                <div class="p-4 bg-green-50 border border-green-200 rounded-lg shadow-sm animate-fade-in">
                    <div class="flex items-start gap-3">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-shield-check text-green-600"></i>
                            </div>
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-green-800 text-base mb-2">Document Verified ✓</p>
                            <p class="text-green-700 mb-1"><strong>File:</strong> ${file.name}</p>
                            <p class="text-green-700 mb-3">${message}</p>
                            <div class="bg-white border border-green-200 rounded-lg p-3 space-y-2">
                                <div class="grid grid-cols-1 gap-2 text-sm">
                                    ${data.documentControlId ? `
                                        <div class="flex justify-between items-center">
                                            <span class="font-medium text-gray-600">Document ID:</span>
                                            <span class="font-mono text-xs ml-2">${data.documentControlId}</span>
                                        </div>
                                    ` : ''}
                                    <div class="flex justify-between items-center">
                                        <span class="font-medium text-gray-600">SHA-256:</span>
                                        <code class="text-xs bg-gray-100 px-2 py-1 rounded font-mono ml-2 break-all">${data.computedHash || data.sha256Hash || 'N/A'}</code>
                                    </div>
                                    ${(data.cid || data.ipfsHash) ? `
                                        <div class="flex justify-between items-center">
                                            <span class="font-medium text-gray-600">IPFS:</span>
                                            <code class="text-xs bg-gray-100 px-2 py-1 rounded font-mono ml-2 break-all">${data.cid || data.ipfsHash}</code>
                                        </div>
                                    ` : ''}
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">On Blockchain:</span>
                                        <span class="ml-2">${(data.onBlockchain !== undefined ? data.onBlockchain : (data.blockchain_tx_hash || data.transactionHash)) ? '<span class="text-green-600 font-medium">Yes ✓</span>' : '<span class="text-gray-500">No</span>'}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="font-medium text-gray-600">On IPFS:</span>
                                        <span class="ml-2">${(data.onIPFS !== undefined ? data.onIPFS : (data.ipfsHash || data.cid)) ? '<span class="text-green-600 font-medium">Yes ✓</span>' : '<span class="text-gray-500">No</span>'}</span>
                                    </div>
                                    ${data.transactionHash ? `
                                        <div class="flex justify-between items-center">
                                            <span class="font-medium text-gray-600">Transaction:</span>
                                            <a href="https://sepolia.etherscan.io/tx/${data.transactionHash}" target="_blank" class="text-blue-600 hover:underline text-xs font-mono ml-2 break-all">${data.transactionHash.substring(0, 20)}...</a>
                                        </div>
                                    ` : ''}
                                </div>
                                
                                <!-- Hash Comparison Section -->
                                ${data.hash_comparison ? `
                                    <div class="col-span-2 mt-4 p-4 bg-indigo-50 border border-indigo-200 rounded-lg">
                                        <div class="flex items-center gap-2 mb-3">
                                            <i class="fas fa-fingerprint text-indigo-600"></i>
                                            <h4 class="font-semibold text-indigo-900">Hash Integrity Verification</h4>
                                            <span class="ml-auto px-2 py-1 bg-indigo-100 text-indigo-700 text-xs font-semibold rounded-full">
                                                Source of Truth: Blockchain
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-3 gap-3 text-sm mb-3">
                                            <div class="text-center">
                                                <div class="font-medium text-gray-700 mb-1">Database</div>
                                                <code class="text-xs bg-gray-100 px-2 py-1 rounded font-mono break-all">${data.hash_comparison.database_hash || 'N/A'}</code>
                                                <div class="mt-1">
                                                    ${data.hash_comparison.matches?.database?.matches_majority ? 
                                                        '<span class="text-green-600"><i class="fas fa-check-circle"></i> Match</span>' : 
                                                        '<span class="text-red-600"><i class="fas fa-times-circle"></i> Mismatch</span>'}
                                                </div>
                                            </div>
                                            <div class="text-center">
                                                <div class="font-medium text-gray-700 mb-1">Blockchain</div>
                                                <code class="text-xs bg-gray-100 px-2 py-1 rounded font-mono break-all">${data.hash_comparison.blockchain_hash || 'N/A'}</code>
                                                <div class="mt-1">
                                                    <span class="text-indigo-600"><i class="fas fa-shield-alt"></i> Source of Truth</span>
                                                </div>
                                            </div>
                                            <div class="text-center">
                                                <div class="font-medium text-gray-700 mb-1">IPFS Computed</div>
                                                <code class="text-xs bg-gray-100 px-2 py-1 rounded font-mono break-all">${data.hash_comparison.ipfs_computed_hash || 'N/A'}</code>
                                                <div class="mt-1">
                                                    ${data.hash_comparison.matches?.ipfs?.matches_majority ? 
                                                        '<span class="text-green-600"><i class="fas fa-check-circle"></i> Match</span>' : 
                                                        '<span class="text-red-600"><i class="fas fa-times-circle"></i> Mismatch</span>'}
                                                </div>
                                            </div>
                                        </div>
                                        
                                        ${data.hash_comparison.tampering_detected ? `
                                            <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded-lg">
                                                <div class="flex items-start gap-2">
                                                    <i class="fas fa-exclamation-triangle text-red-600 mt-0.5"></i>
                                                    <div>
                                                        <div class="font-semibold text-red-800">⚠️ Tampering Detected</div>
                                                        <div class="text-sm text-red-700">
                                                            Hash mismatch detected in: <span class="font-mono font-semibold">${data.hash_comparison.tampering_location}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                        ` : `
                                            <div class="mt-3 p-3 bg-green-50 border border-green-200 rounded-lg">
                                                <div class="flex items-center gap-2">
                                                    <i class="fas fa-check-circle text-green-600"></i>
                                                    <div class="text-sm text-green-800">
                                                        All hashes match - Document integrity verified
                                                    </div>
                                                </div>
                                            </div>
                                        `}
                                    </div>
                                ` : ''}
                            </div>
                            <div class="mt-3 p-2 bg-blue-50 border border-blue-200 rounded text-xs text-blue-700">
                                <i class="fas fa-info-circle"></i> A notification has been sent to your account about this verification.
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
                                <i class="fas fa-exclamation-triangle text-red-600"></i>
                            </div>
                        </div>
                        <div class="flex-1">
                            <p class="font-semibold text-red-800 text-base mb-2">Verification Failed ✗</p>
                            <p class="text-red-700 mb-1"><strong>File:</strong> ${file.name}</p>
                            <p class="text-red-700 mb-3">${message}</p>
                            <div class="bg-white border border-red-200 rounded-lg p-3 space-y-2">
                                <div class="flex justify-between items-center">
                                    <span class="font-medium text-gray-600">Computed Hash:</span>
                                    <code class="text-xs bg-gray-100 px-2 py-1 rounded font-mono ml-2 break-all">${data.computedHash || data.sha256Hash || 'N/A'}</code>
                                </div>
                                ${data.error ? `
                                    <div class="mt-2 p-2 bg-red-50 border border-red-200 rounded text-xs text-red-600">
                                        <strong>Error:</strong> ${data.error}
                                    </div>
                                ` : ''}
                            </div>
                            <div class="mt-3 p-2 bg-yellow-50 border border-yellow-200 rounded text-xs text-yellow-700">
                                <i class="fas fa-exclamation-triangle"></i> A notification has been sent to your account about this verification failure.
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }
    })
    .catch(error => {
        console.error('Verification error:', error);
        resultsDiv.innerHTML = `
            <div class="p-4 bg-red-50 border border-red-200 rounded-lg shadow-sm animate-fade-in">
                <div class="flex items-start gap-3">
                    <div class="flex-shrink-0">
                        <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-exclamation-circle text-red-600"></i>
                        </div>
                    </div>
                    <div class="flex-1">
                        <p class="font-semibold text-red-800 text-base mb-2">Verification Error</p>
                        <p class="text-red-700 mb-1"><strong>File:</strong> ${file.name}</p>
                        <p class="text-red-700 mb-2">${error.message || 'Failed to connect to verification service'}</p>
                        <div class="bg-white border border-red-200 rounded-lg p-3 mt-3">
                            <p class="text-xs text-gray-600 mb-2"><strong>Possible causes:</strong></p>
                            <ul class="text-xs text-gray-600 list-disc list-inside space-y-1">
                                <li>Backend service is not running</li>
                                <li>Network connectivity issues</li>
                                <li>Server is temporarily unavailable</li>
                            </ul>
                        </div>
                        <p class="text-xs text-red-600 mt-3">A notification has been sent to your account about this error. Please try again or contact support if the problem persists.</p>
                    </div>
                </div>
            </div>
        `;
        
        // Create error notification for admin
        const formData = new FormData();
        formData.append('userId', '<?php echo $_SESSION["user_id"]; ?>');
        formData.append('userRole', 'admin');
        formData.append('action', 'verification_error');
        formData.append('message', `Verification error for file "${file.name}": ${error.message || 'Unknown error'}`);
        
        // Try to notify backend about the error (don't wait for response)
        fetch('../api/verify.php', {
            method: 'POST',
            body: formData
        }).catch(() => {
            // Ignore notification errors
        });
    });
});

// Show verify file error
function showVerifyFileError(errors) {
    const resultsDiv = document.getElementById('verifyFileResults');
    resultsDiv.innerHTML = `
        <div class="p-4 bg-red-50 border border-red-200 rounded-lg shadow-sm animate-fade-in">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0">
                    <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                </div>
                <div class="flex-1">
                    <p class="font-semibold text-red-800 text-base mb-2">File Validation Error</p>
                    <ul class="text-sm text-red-700 list-disc list-inside space-y-1">
                        ${errors.map(error => `<li>${error}</li>`).join('')}
                    </ul>
                </div>
            </div>
        </div>
    `;
}

function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

// Add CSS animations and transitions
const style = document.createElement('style');
style.textContent = `
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes slideIn {
        from { opacity: 0; transform: translateX(-20px); }
        to { opacity: 1; transform: translateX(0); }
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.5; }
    }
    
    @keyframes shimmer {
        0% { background-position: -200% 0; }
        100% { background-position: 200% 0; }
    }
    
    .animate-fade-in {
        animation: fadeIn 0.5s ease-out;
    }
    
    .animate-slide-in {
        animation: slideIn 0.3s ease-out;
    }
    
    .animate-pulse {
        animation: pulse 2s infinite;
    }
    
    .mode-section {
        transition: opacity 0.3s ease, transform 0.3s ease;
    }
    
    .mode-toggle-btn {
        position: relative;
        overflow: hidden;
    }
    
    .mode-toggle-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.5s;
    }
    
    .mode-toggle-btn:hover::before {
        left: 100%;
    }
    
    .border-3 {
        border-width: 3px;
    }
    
    .border-t-2 {
        border-top-width: 2px;
    }
    
    .shadow-xl {
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    }
    
    .shadow-lg {
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }
    
    .backdrop-blur-sm {
        backdrop-filter: blur(4px);
    }
    
    .scale-105 {
        transform: scale(1.05);
    }
    
    .hover\:scale-105:hover {
        transform: scale(1.05);
    }
    
    .transform {
        transform: translateX(0) translateY(0);
    }
    
    .hover\:-translate-y-1:hover {
        transform: translateY(-0.25rem);
    }
    
    .disabled\:transform-none:disabled {
        transform: none !important;
    }
    
    .border-t {
        border-top-width: 1px;
    }
    
    .border-gray-200 {
        border-color: rgb(229 231 235);
    }
    
    .bg-gray-50 {
        background-color: rgb(249 250 251);
    }
    
    .bg-gray-100 {
        background-color: rgb(243 244 246);
    }
    
    .text-gray-400 {
        color: rgb(156 163 175);
    }
    
    .text-gray-500 {
        color: rgb(107 114 128);
    }
    
    .text-gray-600 {
        color: rgb(75 85 99);
    }
    
    .text-gray-700 {
        color: rgb(55 65 81);
    }
    
    .text-gray-900 {
        color: rgb(17 24 39);
    }
    
    .shadow-sm {
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    }
    
    .overflow-hidden {
        overflow: hidden;
    }
    
    .ease-out {
        transition-timing-function: cubic-bezier(0, 0, 0.2, 1);
    }
    
    .duration-200 {
        transition-duration: 200ms;
    }
    
    .duration-300 {
        transition-duration: 300ms;
    }
    
    .duration-500 {
        transition-duration: 500ms;
    }
    
    .grid-cols-1 {
        grid-template-columns: repeat(1, minmax(0, 1fr));
    }
    
    .gap-2 {
        gap: 0.5rem;
    }
    
    .space-y-2 > :not([hidden]) ~ :not([hidden]) {
        margin-top: 0.5rem;
    }
    
    .space-y-1 > :not([hidden]) ~ :not([hidden]) {
        margin-top: 0.25rem;
    }
    
    .list-disc {
        list-style-type: disc;
    }
    
    .list-inside {
        list-style-position: inside;
    }
    
    .rounded {
        border-radius: 0.25rem;
    }
    
    .rounded-xl {
        border-radius: 0.75rem;
    }
    
    .rounded-2xl {
        border-radius: 1rem;
    }
    
    .font-mono {
        font-family: ui-monospace, SFMono-Regular, "SF Mono", Consolas, "Liberation Mono", Menlo, monospace;
    }
    
    .bg-gradient-to-r {
        background-image: linear-gradient(to right, var(--tw-gradient-stops));
    }
    
    .bg-gradient-to-br {
        background-image: linear-gradient(to bottom right, var(--tw-gradient-stops));
    }
    
    .from-blue-500 {
        --tw-gradient-from: #3b82f6;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to, rgb(59 130 246 / 0));
    }
    
    .to-blue-600 {
        --tw-gradient-to: #2563eb;
    }
    
    .from-indigo-600 {
        --tw-gradient-from: #4f46e5;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to, rgb(79 70 229 / 0));
    }
    
    .to-indigo-600 {
        --tw-gradient-to: #4f46e5;
    }
    
    .from-emerald-500 {
        --tw-gradient-from: #10b981;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to, rgb(16 185 129 / 0));
    }
    
    .to-emerald-600 {
        --tw-gradient-to: #059669;
    }
    
    .from-green-600 {
        --tw-gradient-from: #16a34a;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to, rgb(22 163 74 / 0));
    }
    
    .to-green-600 {
        --tw-gradient-to: #16a34a;
    }
    
    .from-blue-600 {
        --tw-gradient-from: #2563eb;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to, rgb(37 99 235 / 0));
    }
    
    .from-emerald-600 {
        --tw-gradient-from: #059669;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to, rgb(5 150 105 / 0));
    }
    
    .to-green-700 {
        --tw-gradient-to: #15803d;
    }
    
    .to-emerald-700 {
        --tw-gradient-to: #047857;
    }
    
    .to-blue-700 {
        --tw-gradient-to: #1d4ed8;
    }
    
    .to-indigo-700 {
        --tw-gradient-to: #4338ca;
    }
    
    .from-blue-100 {
        --tw-gradient-from: #dbeafe;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to, rgb(219 234 254 / 0));
    }
    
    .to-indigo-100 {
        --tw-gradient-to: #e0e7ff;
    }
    
    .from-emerald-100 {
        --tw-gradient-from: #d1fae5;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to, rgb(209 250 229 / 0));
    }
    
    .to-green-100 {
        --tw-gradient-to: #dcfce7;
    }
    
    .from-gray-50 {
        --tw-gradient-from: #f9fafb;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to, rgb(249 250 251 / 0));
    }
    
    .to-blue-50 {
        --tw-gradient-to: #eff6ff;
    }
    
    .to-emerald-50 {
        --tw-gradient-to: #ecfdf5;
    }
    
    .from-emerald-50 {
        --tw-gradient-from: #ecfdf5;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to, rgb(236 253 245 / 0));
    }
    
    .shadow-inner {
        box-shadow: inset 0 2px 4px 0 rgba(0, 0, 0, 0.06);
    }
    
    .max-w-7xl {
        max-width: 80rem;
    }
    
    .mx-auto {
        margin-left: auto;
        margin-right: auto;
    }
    
    .leading-relaxed {
        line-height: 1.625;
    }
`;
document.head.appendChild(style);
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
