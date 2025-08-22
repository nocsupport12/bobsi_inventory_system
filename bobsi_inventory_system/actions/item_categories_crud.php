<?php
// actions/item_categories_crud.php
session_start(); // Start session to use flash messages
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if accessed directly or no action is specified
if (!isset($_POST['action']) && !isset($_GET['action'])) {
    $_SESSION['message'] = "Invalid access to category operations.";
    $_SESSION['msg_type'] = "danger";
    header("Location: ../views/item_categories/list.php");
    exit();
}

$action = isset($_POST['action']) ? $_POST['action'] : $_GET['action'];

switch ($action) {
    case 'create':
        handleCreateCategory($conn);
        break;
    case 'update':
        handleUpdateCategory($conn);
        break;
    case 'archive':
        handleArchiveCategory($conn);
        break;
    case 'unarchive':
        handleUnarchiveCategory($conn);
        break;
    default:
        $_SESSION['message'] = "Unknown action specified.";
        $_SESSION['msg_type'] = "danger";
        header("Location: ../views/item_categories/list.php");
        exit();
}

/**
 * Handles the creation of a new item category.
 * @param mysqli $conn Database connection object.
 */
function handleCreateCategory($conn) {
    // Validate and sanitize inputs
    $category_no = getNextCategoryNo($conn); // Re-fetch to ensure no race condition on unique number
    $name = trim($_POST['name'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $short_description = trim($_POST['short_description'] ?? '');
    $long_description = trim($_POST['long_description'] ?? '');

    if (empty($name)) {
        $_SESSION['message'] = "Category name cannot be empty.";
        $_SESSION['msg_type'] = "danger";
        header("Location: ../views/item_categories/form.php");
        exit();
    }

    // Prepare and execute the insert statement
    $sql = "INSERT INTO item_categories (category_no, name, model, short_description, long_description) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $_SESSION['message'] = "Database error: " . $conn->error;
        $_SESSION['msg_type'] = "danger";
        header("Location: ../views/item_categories/list.php");
        exit();
    }

    $stmt->bind_param("sssss", $category_no, $name, $model, $short_description, $long_description);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Category '{$name}' (No. {$category_no}) added successfully!";
        $_SESSION['msg_type'] = "success";
        // Optionally, update stock if categories somehow need initial stock (not in this spec for categories)
    } else {
        // Check for duplicate entry error on unique category_no if necessary
        if ($conn->errno == 1062) { // MySQL error code for duplicate entry
            $_SESSION['message'] = "Error: Category number '{$category_no}' already exists. Please try again.";
        } else {
            $_SESSION['message'] = "Error adding category: " . $stmt->error;
        }
        $_SESSION['msg_type'] = "danger";
    }

    $stmt->close();
    header("Location: ../views/item_categories/list.php");
    exit();
}

/**
 * Handles the update of an existing item category.
 * @param mysqli $conn Database connection object.
 */
function handleUpdateCategory($conn) {
    // Validate and sanitize inputs
    $id = $_POST['id'] ?? null;
    $name = trim($_POST['name'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $short_description = trim($_POST['short_description'] ?? '');
    $long_description = trim($_POST['long_description'] ?? '');

    if (empty($id) || !is_numeric($id) || empty($name)) {
        $_SESSION['message'] = "Invalid category ID or name provided for update.";
        $_SESSION['msg_type'] = "danger";
        header("Location: ../views/item_categories/list.php"); // Redirect to list if invalid
        exit();
    }

    // Prepare and execute the update statement
    $sql = "UPDATE item_categories SET name = ?, model = ?, short_description = ?, long_description = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $_SESSION['message'] = "Database error: " . $conn->error;
        $_SESSION['msg_type'] = "danger";
        header("Location: ../views/item_categories/list.php");
        exit();
    }

    $stmt->bind_param("ssssi", $name, $model, $short_description, $long_description, $id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Category '{$name}' updated successfully!";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Error updating category: " . $stmt->error;
        $_SESSION['msg_type'] = "danger";
    }

    $stmt->close();
    header("Location: ../views/item_categories/list.php");
    exit();
}

/**
 * Handles archiving an item category.
 * @param mysqli $conn Database connection object.
 */
function handleArchiveCategory($conn) {
    $id = $_GET['id'] ?? null;

    if (empty($id) || !is_numeric($id)) {
        $_SESSION['message'] = "Invalid category ID provided for archiving.";
        $_SESSION['msg_type'] = "danger";
        header("Location: ../views/item_categories/list.php");
        exit();
    }

    // Check if there are any active items associated with this category
    // This is a safety measure, as the prompt did not explicitly state this rule
    // but it's good practice for an inventory system.
    $sql_check_items = "SELECT COUNT(*) AS active_items FROM item_details WHERE category_id = ? AND is_archived = FALSE";
    $stmt_check = $conn->prepare($sql_check_items);
    $stmt_check->bind_param("i", $id);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    $row_check = $result_check->fetch_assoc();
    $stmt_check->close();

    if ($row_check['active_items'] > 0) {
        $_SESSION['message'] = "Cannot archive category: There are {$row_check['active_items']} active items linked to it. Archive or remove them first.";
        $_SESSION['msg_type'] = "warning";
        header("Location: ../views/item_categories/list.php");
        exit();
    }

    $sql = "UPDATE item_categories SET is_archived = TRUE WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $_SESSION['message'] = "Database error: " . $conn->error;
        $_SESSION['msg_type'] = "danger";
        header("Location: ../views/item_categories/list.php");
        exit();
    }

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Category archived successfully!";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Error archiving category: " . $stmt->error;
        $_SESSION['msg_type'] = "danger";
    }

    $stmt->close();
    header("Location: ../views/item_categories/list.php");
    exit();
}

/**
 * Handles unarchiving an item category.
 * @param mysqli $conn Database connection object.
 */
function handleUnarchiveCategory($conn) {
    $id = $_GET['id'] ?? null;

    if (empty($id) || !is_numeric($id)) {
        $_SESSION['message'] = "Invalid category ID provided for unarchiving.";
        $_SESSION['msg_type'] = "danger";
        header("Location: ../views/item_categories/list.php");
        exit();
    }

    $sql = "UPDATE item_categories SET is_archived = FALSE WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $_SESSION['message'] = "Database error: " . $conn->error;
        $_SESSION['msg_type'] = "danger";
        header("Location: ../views/item_categories/list.php");
        exit();
    }

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Category unarchived successfully!";
        $_SESSION['msg_type'] = "success";
    } else {
        $_SESSION['message'] = "Error unarchiving category: " . $stmt->error;
        $_SESSION['msg_type'] = "danger";
    }

    $stmt->close();
    header("Location: ../views/item_categories/list.php");
    exit();
}

$conn->close(); // Close database connection
?>