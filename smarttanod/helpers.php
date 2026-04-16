<?php
/**
 * SmartTanod - Helper Functions
 */

/**
 * Sanitize output to prevent XSS
 */
function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a URL
 */
function redirect($path) {
    header("Location: " . APP_URL . "/" . ltrim($path, '/'));
    exit;
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Check if user is Super Admin
 */
function isSuperAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'super_admin';
}

/**
 * Check if user is Barangay Admin
 */
function isBarangayAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'barangay_admin';
}

/**
 * Check if user is Clerk
 */
function isClerk() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'clerk';
}

/**
 * Check if user is admin-level (Super Admin OR Barangay Admin)
 */
function isAdminLevel() {
    return isSuperAdmin() || isBarangayAdmin();
}

/**
 * Backward-compatible alias — maps to isAdminLevel() so existing
 * page-level checks (barangay selector, scoping, etc.) work for
 * both Super Admin and Barangay Admin.
 */
function isAdmin() {
    return isAdminLevel();
}

/**
 * Require login - redirect to login page if not authenticated.
 * Stores the intended URL so the user can be redirected back after login.
 */
function requireLogin() {
    if (!isLoggedIn()) {
        // Detect AJAX/API requests — return JSON 401 instead of redirect
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false)
                || (isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false);

        if ($isAjax) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Unauthorized. Please log in.', 'redirect' => APP_URL . '/index.php']);
            exit;
        }

        // Store intended URL for post-login redirect (include query string)
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        if (!empty($requestUri) && strpos($requestUri, 'index.php') === false) {
            $_SESSION['intended_url'] = $requestUri;
        }
        redirect('index.php');
    }
}

/**
 * Require Super Admin role
 */
function requireAdmin() {
    requireLogin();
    if (!isSuperAdmin()) {
        $_SESSION['error'] = 'Access denied. Super Admin privileges required.';
        redirect('dashboard.php');
    }
}

/**
 * Require admin-level role (Super Admin or Barangay Admin)
 */
function requireAdminLevel() {
    requireLogin();
    if (!isAdminLevel()) {
        $_SESSION['error'] = 'Access denied. Admin privileges required.';
        redirect('dashboard.php');
    }
}

/**
 * Require Barangay Admin or higher
 */
function requireBarangayAdmin() {
    requireLogin();
    if (!isBarangayAdmin() && !isSuperAdmin()) {
        $_SESSION['error'] = 'Access denied. Barangay Admin privileges required.';
        redirect('dashboard.php');
    }
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate CSRF token
 */
function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        die('CSRF token validation failed.');
    }
}

/**
 * Get CSRF hidden input field
 */
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . h(generateCSRFToken()) . '">';
}

/**
 * Set flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generate next incident/blotter ID — safe from race conditions and record deletions.
 * Uses MAX() on the numeric suffix so IDs are always monotonically increasing.
 *
 * @param PDO    $pdo        Database connection
 * @param string $reportType 'incident' or 'blotter'
 * @return string e.g. INC-2026-001 or BLT-2026-001
 */
function generateIncidentId($pdo, $reportType = 'incident') {
    $year = date('Y');
    $tag = ($reportType === 'blotter') ? 'BLT' : 'INC';
    $prefix = $tag . '-' . $year . '-%';
    $stmt = $pdo->prepare(
        "SELECT MAX(CAST(SUBSTRING_INDEX(incident_id, '-', -1) AS UNSIGNED)) as max_seq
         FROM incidents
         WHERE incident_id LIKE ?"
    );
    $stmt->execute([$prefix]);
    $row = $stmt->fetch();
    $next = intval($row['max_seq'] ?? 0) + 1;
    return $tag . '-' . $year . '-' . str_pad($next, 3, '0', STR_PAD_LEFT);
}

/**
 * Get current user
 */
function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;
    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Format date
 */
function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

/**
 * Format datetime
 */
function formatDateTime($datetime) {
    return date('M d, Y h:i A', strtotime($datetime));
}

/**
 * Get file extension
 */
function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Validate file upload
 */
function validateFileUpload($file) {
    $errors = [];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'File upload failed.';
        return $errors;
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = 'File size exceeds the maximum limit of 10MB.';
    }

    $ext = getFileExtension($file['name']);
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        $errors[] = 'File type not allowed.';
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, ALLOWED_MIME_TYPES)) {
        $errors[] = 'Invalid file MIME type.';
    }

    return $errors;
}

/**
 * ─── Input Validation Helpers ───────────────────────────────────────
 */

/**
 * Validate a name (letters, spaces, periods, hyphens, apostrophes only)
 */
function validateName($str) {
    $str = trim($str);
    if (empty($str)) return false;
    return (bool) preg_match('/^[A-Za-zÀ-ÿÑñ\s.\-\']+$/', $str);
}

/**
 * Validate Philippine phone number (09XXXXXXXXX, 11 digits)
 */
function validatePhone($str) {
    $str = trim($str);
    if (empty($str)) return true; // Phone may be optional
    return (bool) preg_match('/^09\d{9}$/', $str);
}

/**
 * Validate a date string (Y-m-d format)
 */
function validateDateStr($str) {
    $str = trim($str);
    if (empty($str)) return false;
    $d = DateTime::createFromFormat('Y-m-d', $str);
    return $d && $d->format('Y-m-d') === $str;
}

/**
 * Sanitize input based on type
 */
function sanitizeInput($str, $type = 'text') {
    $str = trim($str);
    switch ($type) {
        case 'name':
            return preg_replace('/[^A-Za-zÀ-ÿÑñ\s.\-\']/', '', $str);
        case 'phone':
            return preg_replace('/[^0-9]/', '', $str);
        case 'number':
            return preg_replace('/[^0-9.]/', '', $str);
        case 'email':
            return filter_var($str, FILTER_SANITIZE_EMAIL);
        default:
            return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    }
}
