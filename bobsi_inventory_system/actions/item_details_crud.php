<?php
// actions/item_details_crud.php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if BASE_URL is defined, if not, define it (should be defined in header.php, but for direct access safety)
if (!defined('BASE_URL')) {
    // This is a fallback, actual BASE_URL should be defined in header.php and config.php should be sourced first
    define('BASE_URL', '/bobsi_inventory_system/');
}


if (!isset($_POST['action']) && !isset($_GET['action'])) {
    $_SESSION['message'] = "Invalid access to item details operations.";
    $_SESSION['msg_type'] = "danger";
    header("Location: " . BASE_URL . "views/item_details/list.php");
    exit();
}

$action = isset($_POST['action']) ? $_POST['action'] : $_GET['action'];

switch ($action) {
    case 'create':
        handleCreateItemDetail($conn);
        break;
    case 'update':
        handleUpdateItemDetail($conn);
        break;
    case 'archive':
        handleArchiveItemDetail($conn);
        break;
    case 'unarchive':
        handleUnarchiveItemDetail($conn);
        break;
    default:
        $_SESSION['message'] = "Unknown action specified.";
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
}

/**
 * Handles the creation of a new item detail.
 * @param mysqli $conn Database connection object.
 */
function handleCreateItemDetail($conn) {
    $stock_management_process = trim($_POST['stock_management_process'] ?? '');
    $purchase_date_input = trim($_POST['purchase_date'] ?? ''); // YYYY-MM-DD format
    $category_id = trim($_POST['category_id'] ?? '');
    $serial_number = trim($_POST['serial_number'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $mac_address = trim($_POST['mac_address'] ?? '');
    $product_id = trim($_POST['product_id'] ?? '');
    $tf = trim($_POST['tf'] ?? '');
    $job_order_no = trim($_POST['job_order_no'] ?? '');
    $client = trim($_POST['client'] ?? '');
    $item_status = trim($_POST['item_status'] ?? '');

    // Retrieve the quantity from the form
    $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

    // Input validation (remains the same)
    if (empty($stock_management_process) || empty($purchase_date_input) || empty($category_id) || empty($item_status)) {
        $_SESSION['message'] = "Required fields (Stock Management Process, Purchase Date, Category, Item Status) cannot be empty.";
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/form.php");
        exit();
    }

    for ($i = 0; $i < $quantity; $i++) {
        // Format purchase date to MMDDYY (inside the loop for consistency)
        $purchase_date_mdy = formatPurchaseDate($purchase_date_input);

        // Get the 3-digit category_no from item_categories table
        $category_no_3digit = getCategoryNoById($conn, $category_id);
        if (empty($category_no_3digit)) {
            $_SESSION['message'] = "Invalid category selected.";
            $_SESSION['msg_type'] = "danger";
            header("Location: " . BASE_URL . "views/item_details/form.php");
            exit();
        }

        // Determine the next duplicate counter for this combination
        $duplicate_counter = getNextDuplicateCounter($conn, $stock_management_process, $purchase_date_mdy, $category_id);

        // Generate the final item code
        $item_code = generateItemCode(
            substr($stock_management_process, 0, 1),
            $purchase_date_mdy,
            $category_no_3digit,
            $duplicate_counter
        );

        // Check if the generated item_code already exists (highly unlikely with duplicate counter, but good check)
        $sql_check_code = "SELECT COUNT(*) FROM item_details WHERE item_code = ?";
        $stmt_check_code = $conn->prepare($sql_check_code);
        if ($stmt_check_code === false) {
            $_SESSION['message'] = "Database error (check code prepare): " . $conn->error;
            $_SESSION['msg_type'] = "danger";
            header("Location: " . BASE_URL . "views/item_details/list.php");
            exit();
        }
        $stmt_check_code->bind_param("s", $item_code);
        $stmt_check_code->execute();
        $stmt_check_code->bind_result($count);
        $stmt_check_code->fetch();
        $stmt_check_code->close();

        if ($count > 0) {
            $_SESSION['message'] = "Generated Item Code '{$item_code}' already exists. This might indicate a logic error or a rare race condition. Please try again or contact support.";
            $_SESSION['msg_type'] = "danger";
            header("Location: " . BASE_URL . "views/item_details/form.php");
            exit();
        }

        // Insert into database
        $sql = "INSERT INTO item_details (stock_management_process, purchase_date, category_id, duplicate_counter, item_code, serial_number, location, mac_address, product_id, tf, job_order_no, client, item_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt === false) {
            $_SESSION['message'] = "Database error: " . $conn->error;
            $_SESSION['msg_type'] = "danger";
            header("Location: " . BASE_URL . "views/item_details/list.php");
            exit();
        }

        $stmt->bind_param("ssissssssssss",
            $stock_management_process, $purchase_date_mdy, $category_id, $duplicate_counter, $item_code,
            $serial_number, $location, $mac_address, $product_id, $tf, $job_order_no, $client, $item_status
        );

        if ($stmt->execute()) {
            // Success message will be set after the loop
            updateCategoryStock($conn, $category_id); // Update stock count for the category for each item
        } else {
            $_SESSION['message'] = "Error adding item(s): " . $stmt->error;
            $_SESSION['msg_type'] = "danger";
            // If one fails, you might want to stop or handle differently
            break;
        }

        $stmt->close();
    }

    if (empty($_SESSION['message']) || $_SESSION['msg_type'] != 'danger') {
        $_SESSION['message'] = ($quantity > 1 ? "{$quantity} items added successfully!" : "Item added successfully!");
        $_SESSION['msg_type'] = "success";
    }

    header("Location: " . BASE_URL . "views/item_details/list.php");
    exit();
}

/**
 * Handles the update of an existing item detail.
 * @param mysqli $conn Database connection object.
 */
function handleUpdateItemDetail($conn) {
    $item_id = $_POST['id'] ?? null;
    $stock_management_process = trim($_POST['stock_management_process'] ?? '');
    $purchase_date_input = trim($_POST['purchase_date'] ?? '');
    $category_id = trim($_POST['category_id'] ?? '');
    $serial_number = trim($_POST['serial_number'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $mac_address = trim($_POST['mac_address'] ?? '');
    $product_id = trim($_POST['product_id'] ?? '');
    $tf = trim($_POST['tf'] ?? '');
    $job_order_no = trim($_POST['job_order_no'] ?? '');
    $client = trim($_POST['client'] ?? '');
    $item_status = trim($_POST['item_status'] ?? '');

    // Original values from hidden fields for re-evaluation of duplicate/item code
    $original_stock_management_process = $_POST['original_stock_management_process'] ?? '';
    $original_purchase_date_mdy = $_POST['original_purchase_date_mdy'] ?? '';
    $original_category_id = $_POST['original_category_id'] ?? '';
    $original_duplicate_counter = $_POST['original_duplicate_counter'] ?? '';
    $original_item_code = $_POST['original_item_code'] ?? '';


    if (empty($item_id) || !is_numeric($item_id) || empty($stock_management_process) || empty($purchase_date_input) || empty($category_id) || empty($item_status)) {
        $_SESSION['message'] = "Invalid item ID or required fields empty for update.";
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
    }

    // Format purchase date to MMDDYY
    $purchase_date_mdy = formatPurchaseDate($purchase_date_input);

    // Get the 3-digit category_no for new values
    $new_category_no_3digit = getCategoryNoById($conn, $category_id);
    if (empty($new_category_no_3digit)) {
        $_SESSION['message'] = "Invalid category selected for update.";
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
    }

    $duplicate_counter = $original_duplicate_counter;
    $item_code = $original_item_code;

    // Logic to re-calculate duplicate counter and item code ONLY if defining fields change
    $defining_fields_changed =
        ($stock_management_process !== $original_stock_management_process ||
         $purchase_date_mdy !== $original_purchase_date_mdy ||
         $category_id !== $original_category_id);

    if ($defining_fields_changed) {
        // If defining fields change, we need to get a new duplicate counter for the new combination
        $duplicate_counter = getNextDuplicateCounter($conn, $stock_management_process, $purchase_date_mdy, $category_id);
        $item_code = generateItemCode(
            substr($stock_management_process, 0, 1),
            $purchase_date_mdy,
            $new_category_no_3digit,
            $duplicate_counter
        );

        // Before updating, ensure the newly generated item_code is unique (excluding the current item itself)
        $sql_check_code = "SELECT COUNT(*) FROM item_details WHERE item_code = ? AND id != ?";
        $stmt_check_code = $conn->prepare($sql_check_code);
        if ($stmt_check_code === false) {
            $_SESSION['message'] = "Database error (check code prepare): " . $conn->error;
            $_SESSION['msg_type'] = "danger";
            header("Location: " . BASE_URL . "views/item_details/list.php");
            exit();
        }
        $stmt_check_code->bind_param("si", $item_code, $item_id);
        $stmt_check_code->execute();
        $stmt_check_code->bind_result($count);
        $stmt_check_code->fetch();
        $stmt_check_code->close();

        if ($count > 0) {
            $_SESSION['message'] = "The new Item Code '{$item_code}' generated for this combination already exists. Please adjust values to generate a unique code.";
            $_SESSION['msg_type'] = "danger";
            header("Location: " . BASE_URL . "views/item_details/form.php?id=" . $item_id);
            exit();
        }
    }


    // Update query
    $sql = "UPDATE item_details SET
                stock_management_process = ?,
                purchase_date = ?,
                category_id = ?,
                duplicate_counter = ?,
                item_code = ?,
                serial_number = ?,
                location = ?,
                mac_address = ?,
                product_id = ?,
                tf = ?,
                job_order_no = ?,
                client = ?,
                item_status = ?
            WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $_SESSION['message'] = "Database error: " . $conn->error;
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
    }

    $stmt->bind_param("ssissssssssssi",
        $stock_management_process, $purchase_date_mdy, $category_id, $duplicate_counter, $item_code,
        $serial_number, $location, $mac_address, $product_id, $tf, $job_order_no, $client, $item_status, $item_id
    );

    if ($stmt->execute()) {
        $_SESSION['message'] = "Item '{$item_code}' updated successfully!";
        $_SESSION['msg_type'] = "success";
        // Always update stock for both old and new categories if categories changed
        updateCategoryStock($conn, $original_category_id); // Update old category's stock
        if ($original_category_id != $category_id) {
            updateCategoryStock($conn, $category_id); // Update new category's stock
        }
    } else {
        $_SESSION['message'] = "Error updating item: " . $stmt->error;
        $_SESSION['msg_type'] = "danger";
    }

    $stmt->close();
    header("Location: " . BASE_URL . "views/item_details/list.php");
    exit();
}

/**
 * Handles archiving an item detail.
 * @param mysqli $conn Database connection object.
 */
function handleArchiveItemDetail($conn) {
    $id = $_GET['id'] ?? null;

    if (empty($id) || !is_numeric($id)) {
        $_SESSION['message'] = "Invalid item ID provided for archiving.";
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
    }

    // Get category ID to update stock later
    $sql_get_cat = "SELECT category_id FROM item_details WHERE id = ?";
    $stmt_get_cat = $conn->prepare($sql_get_cat);
    if ($stmt_get_cat === false) {
        $_SESSION['message'] = "Database error (get category prepare): " . $conn->error;
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
    }
    $stmt_get_cat->bind_param("i", $id);
    $stmt_get_cat->execute();
    $result_get_cat = $stmt_get_cat->get_result();
    $item = $result_get_cat->fetch_assoc();
    $stmt_get_cat->close();

    $category_id = $item['category_id'] ?? null;


    $sql = "UPDATE item_details SET is_archived = TRUE WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $_SESSION['message'] = "Database error: " . $conn->error;
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
    }

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Item archived successfully!";
        $_SESSION['msg_type'] = "success";
        if ($category_id) {
            updateCategoryStock($conn, $category_id); // Update stock count for the category
        }
    } else {
        $_SESSION['message'] = "Error archiving item: " . $stmt->error;
        $_SESSION['msg_type'] = "danger";
    }

    $stmt->close();
    header("Location: " . BASE_URL . "views/item_details/list.php");
    exit();
}

/**
 * Handles unarchiving an item detail.
 * @param mysqli $conn Database connection object.
 */
function handleUnarchiveItemDetail($conn) {
    $id = $_GET['id'] ?? null;

    if (empty($id) || !is_numeric($id)) {
        $_SESSION['message'] = "Invalid item ID provided for unarchiving.";
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
    }

    // Get category ID to update stock later
    $sql_get_cat = "SELECT category_id FROM item_details WHERE id = ?";
    $stmt_get_cat = $conn->prepare($sql_get_cat);
    if ($stmt_get_cat === false) {
        $_SESSION['message'] = "Database error (get category prepare): " . $conn->error;
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
    }
    $stmt_get_cat->bind_param("i", $id);
    $stmt_get_cat->execute();
    $result_get_cat = $stmt_get_cat->get_result();
    $item = $result_get_cat->fetch_assoc();
    $stmt_get_cat->close();

    $category_id = $item['category_id'] ?? null;


    $sql = "UPDATE item_details SET is_archived = FALSE WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $_SESSION['message'] = "Database error: " . $conn->error;
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
    }

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Item unarchived successfully!";
        $_SESSION['msg_type'] = "success";
        if ($category_id) {
            updateCategoryStock($conn, $category_id); // Update stock count for the category
        }
    } else {
        $_SESSION['message'] = "Error unarchiving item: " . $stmt->error;
        $_SESSION['msg_type'] = "danger";
    }

    $stmt->close();
    header("Location: " . BASE_URL . "views/item_details/list.php");
    exit();
}

$conn->close(); // Close database connection
?>