<?php
/**
 * Redirect: Faculty Documents view moved to Faculty Uploads.
 */
require_once __DIR__ . '/../includes/functions.php';
header('Location: ' . url('admin/faculty-uploads.php'));
exit;
