<?php
// includes/functions.php

/**
 * Generates the next 3-digit category number (e.g., 001, 002).
 * Fetches the highest existing number from the database.
 * @param mysqli $conn Database connection object.
 * @return string The next 3-digit category number.
 */
function getNextCategoryNo($conn) {
    $sql = "SELECT MAX(CAST(category_no AS UNSIGNED)) AS max_no FROM item_categories";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $max_no = $row['max_no'];

    if ($max_no === null) {
        return '001'; // First category
    } else {
        $next_no = $max_no + 1;
        // Pad with leading zeros to ensure 3 digits
        return str_pad($next_no, 3, '0', STR_PAD_LEFT);
    }
}

/**
 * Formats a date string into MMDDYY.
 * Expects a date string compatible with strtotime().
 * @param string $date_string
 * @return string MMDDYY format
 */
function formatPurchaseDate($date_string) {
    if (empty($date_string)) {
        return '';
    }
    return date('mdy', strtotime($date_string));
}

/**
 * Calculates the stock for a given category based on 'in' items.
 * @param mysqli $conn Database connection object.
 * @param int $category_id The ID of the category.
 * @return int The calculated stock count.
 */
function calculateCategoryStock($conn, $category_id) {
    $sql = "SELECT COUNT(*) AS total_in_items
            FROM item_details
            WHERE category_id = ?
            AND item_status = 'in'
            AND is_archived = FALSE"; // Only count non-archived 'in' items

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    return $row['total_in_items'];
}

/**
 * Updates the 'stock' field in the item_categories table.
 * Call this function after any item_details CRUD operation that affects stock.
 * @param mysqli $conn Database connection object.
 * @param int $category_id The ID of the category to update.
 */
function updateCategoryStock($conn, $category_id) {
    $new_stock = calculateCategoryStock($conn, $category_id);

    $sql = "UPDATE item_categories SET stock = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $new_stock, $category_id);
    $stmt->execute();
    $stmt->close();
}

/**
 * Generates the Item Code based on provided details.
 * @param string $stock_mgmt_process_first_letter First letter of stock management process.
 * @param string $purchase_date_mmddyy Formatted purchase date.
 * @param string $category_no 3-digit category number.
 * @param string $duplicate_counter 2-digit duplicate counter.
 * @return string The generated Item Code.
 */
function generateItemCode($stock_mgmt_process_first_letter, $purchase_date_mmddyy, $category_no, $duplicate_counter) {
    return strtoupper(substr($stock_mgmt_process_first_letter, 0, 1)) . $purchase_date_mmddyy . $category_no . $duplicate_counter;
}

/**
 * Determines the next duplicate counter for item details.
 * @param mysqli $conn Database connection object.
 * @param string $stock_mgmt_process
 * @param string $purchase_date_mmddyy
 * @param int $category_id
 * @return string The next 2-digit duplicate counter.
 */
function getNextDuplicateCounter($conn, $stock_mgmt_process, $purchase_date_mmddyy, $category_id) {
    $sql = "SELECT MAX(CAST(duplicate_counter AS UNSIGNED)) AS max_duplicate
            FROM item_details
            WHERE stock_management_process = ?
            AND purchase_date = ?
            AND category_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $stock_mgmt_process, $purchase_date_mmddyy, $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    $max_duplicate = $row['max_duplicate'];

    if ($max_duplicate === null) {
        return '01'; // First instance of this combination
    } else {
        $next_duplicate = $max_duplicate + 1;
        return str_pad($next_duplicate, 2, '0', STR_PAD_LEFT);
    }
}

/**
 * Fetches the category_no from item_categories table based on category_id.
 * @param mysqli $conn Database connection object.
 * @param int $category_id
 * @return string The 3-digit category number or empty string if not found.
 */
function getCategoryNoById($conn, $category_id) {
    $sql = "SELECT category_no FROM item_categories WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $category = $result->fetch_assoc();
    $stmt->close();
    return $category ? $category['category_no'] : '';
}

?>