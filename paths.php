<?php
/**
 * Path Configuration
 * Centralized path management for the application
 */

// Base URL
// - Auto-detected when running under Apache (XAMPP) by comparing this project's
//   filesystem path to DOCUMENT_ROOT.
// - Can be overridden by setting an env var: BASE_URL=/your-folder
$baseUrl = getenv('BASE_URL') ?: '';
$baseUrl = trim($baseUrl);
if ($baseUrl !== '') {
    if ($baseUrl[0] !== '/') {
        $baseUrl = '/' . $baseUrl;
    }
    $baseUrl = rtrim($baseUrl, '/');
} else {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : null;
    $projectRoot = realpath(__DIR__ . '/..');

    if ($docRoot && $projectRoot) {
        $docRootNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
        $projectRootNorm = str_replace('\\', '/', $projectRoot);

        if (strpos($projectRootNorm, $docRootNorm) === 0) {
            $relative = substr($projectRootNorm, strlen($docRootNorm));
            $relative = '/' . trim($relative, '/');
            $baseUrl = ($relative === '/') ? '' : rtrim($relative, '/');
        }
    }
}

define('BASE_URL', $baseUrl);
define('BASE_PATH', __DIR__ . '/..');

// Asset paths
define('CSS_PATH', BASE_URL . '/frontend/css');
define('JS_PATH', BASE_URL . '/frontend/js');
define('IMG_PATH', BASE_URL . '/frontend');
define('UPLOADS_PATH', BASE_URL . '/uploads');

/**
 * Get asset URL
 */
function asset($path) {
    return BASE_URL . '/' . ltrim($path, '/');
}

/**
 * Get CSS URL
 */
function css($file) {
    return CSS_PATH . '/' . $file;
}

/**
 * Get JS URL
 */
function js($file) {
    return JS_PATH . '/' . $file;
}

/**
 * Get image URL
 */
function img($file) {
    return IMG_PATH . '/' . $file;
}

/**
 * Get upload URL
 */
function upload($file) {
    return UPLOADS_PATH . '/' . $file;
}

/**
 * Get page URL
 */
function url($path = '') {
    return BASE_URL . '/' . ltrim($path, '/');
}

