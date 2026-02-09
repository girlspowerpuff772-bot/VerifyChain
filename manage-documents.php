<?php
/**
 * Manage Documents
 * Redirect to appropriate page based on section
 */

// Redirect to new separate pages
$section = $_GET['section'] ?? 'upload';

if ($section === 'upload') {
    header('Location: ' . url('admin/upload-verify.php'));
    exit;
} else {
    header('Location: ' . url('admin/document-management.php'));
    exit;
}

