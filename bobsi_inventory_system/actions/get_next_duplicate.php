<?php
// actions/get_next_duplicate.php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if BASE_URL is defined, if not, define it (should be defined in header.php, but for direct access safety)
if (!defined('BASE_URL')) {
    // This is a fallback, actual BASE_URL should be defined in header.php and config.php should be sourced first
    define('BASE_URL', '/bobsi_inventory_system/');
}

header('Content-Type: application/json'); // Respond with JSON

$stock_management_process = $_GET['smp'] ?? '';
$purchase_date_mdy = $_GET['date'] ?? ''; // Expects MMDDYY from JS
$category_id = $_GET['category_id'] ?? '';

$next_duplicate = '01'; // Default if no existing matches

if (!empty($stock_management_process) && !empty($purchase_date_mdy) && !empty($category_id) && is_numeric($category_id)) {
    // Call the function to get the next duplicate counter
    $next_duplicate = getNextDuplicateCounter($conn, $stock_management_process, $purchase_date_mdy, $category_id);
}

echo json_encode(['next_duplicate' => $next_duplicate]);

$conn->close();
?>