<?php
/**
 * ============================================
 * ERP-AI-PHP - Database Configuration
 * ============================================
 * This file handles the database connection
 * for the ERP system using MySQLi.
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'erp-ai-php_db');

// Site Configuration
define('SITE_NAME', 'ERP-AI-PHP');
define('SITE_URL', 'http://localhost/erp-ai-php');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Create database connection
 * @return mysqli|false Database connection object or false on failure
 */
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        die("Database connection failed: " . $conn->connect_error);
    }
    
    // Set charset to utf8mb4
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

/**
 * Check if user is logged in
 * @return bool True if logged in, false otherwise
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if user has specific role
 * @param string $role Role to check (admin, manager, staff)
 * @return bool True if user has the role, false otherwise
 */
function hasRole($role) {
    if (!isLoggedIn()) {
        return false;
    }
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Check if user is admin
 * @return bool True if admin, false otherwise
 */
function isAdmin() {
    return hasRole('admin');
}

/**
 * Redirect to login page if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Redirect if user doesn't have required role
 * @param string $requiredRole Required role to access the page
 */
function requireRole($requiredRole) {
    requireLogin();
    if (!hasRole($requiredRole)) {
        $_SESSION['error'] = 'You do not have permission to access this page.';
        header('Location: index.php');
        exit();
    }
}

/**
 * Sanitize user input
 * @param mysqli $conn Database connection
 * @param string $input Input to sanitize
 * @return string Sanitized input
 */
function sanitizeInput($conn, $input) {
    return mysqli_real_escape_string($conn, trim($input));
}

/**
 * Format currency
 * @param float $amount Amount to format
 * @return string Formatted currency string
 */
function formatCurrency($amount) {
    return '$' . number_format($amount, 2);
}

/**
 * Format date
 * @param string $date Date string to format
 * @param string $format Date format (default: Y-m-d)
 * @return string Formatted date string
 */
function formatDate($date, $format = 'Y-m-d') {
    return date($format, strtotime($date));
}

/**
 * Set flash message
 * @param string $type Message type (success, error, warning, info)
 * @param string $message Message content
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_' . $type] = $message;
}

/**
 * Get and clear flash message
 * @param string $type Message type
 * @return string|null Message content or null if not set
 */
function getFlashMessage($type) {
    if (isset($_SESSION['flash_' . $type])) {
        $message = $_SESSION['flash_' . $type];
        unset($_SESSION['flash_' . $type]);
        return $message;
    }
    return null;
}

/**
 * Display alert message
 * @param string $type Alert type (success, danger, warning, info)
 * @param string $message Message content
 * @return string HTML for alert
 */
function displayAlert($type, $message) {
    return '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">
                ' . htmlspecialchars($message) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
}

// Get database connection
$conn = getDBConnection();
?>
