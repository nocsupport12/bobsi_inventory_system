<?php
// actions/dashboard_data.php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$response = [
    'status' => 'success',
    'message' => 'Data fetched successfully.',
    'data' => []
];

// --- 1. Fetch Recently Added Items Data for the Graph ---
try {
    $sql_recent_items = "
        SELECT 
            ic.name AS category_name,
            MONTH(STR_TO_DATE(id.purchase_date, '%m%d%y')) AS purchase_month,
            YEAR(STR_TO_DATE(id.purchase_date, '%m%d%y')) AS purchase_year,
            COUNT(*) AS item_count
        FROM item_details id
        JOIN item_categories ic ON id.category_id = ic.id
        WHERE STR_TO_DATE(id.purchase_date, '%m%d%y') >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        AND ic.is_archived = 0  -- 🆕 Filter out archived categories
        GROUP BY category_name, purchase_year, purchase_month
        ORDER BY purchase_year DESC, purchase_month DESC, category_name ASC
    ";
    $stmt_recent_items = $conn->prepare($sql_recent_items);
    $stmt_recent_items->execute();
    $result_recent_items = $stmt_recent_items->get_result();

    $recent_items_data = [];
    while ($row = $result_recent_items->fetch_assoc()) {
        $recent_items_data[] = $row;
    }
    $response['data']['recent_items_graph'] = $recent_items_data;
    $stmt_recent_items->close();

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = "Error fetching graph data: " . $e->getMessage();
    echo json_encode($response);
    exit();
}
// --- 2. Fetch All Categories and their Stock Counts ---
try {
    $sql_categories = "
        SELECT
            id,
            name,
            stock
        FROM item_categories
        WHERE is_archived = 0 -- 🆕 Filter out archived categories
        ORDER BY name ASC
    ";
    $stmt_categories = $conn->prepare($sql_categories);
    $stmt_categories->execute();
    $result_categories = $stmt_categories->get_result();

    $categories_list = [];
    while ($row = $result_categories->fetch_assoc()) {
        $categories_list[] = $row;
    }
    $response['data']['categories_list'] = $categories_list;
    $stmt_categories->close();

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = "Error fetching categories list: " . $e->getMessage();
    echo json_encode($response);
    exit();
}

// --- 3. Fetch Low Stock Items for Warnings ---
try {
    $sql_low_stock = "
        SELECT 
            name,
            stock
        FROM item_categories
        WHERE stock <= 3 -- 🆕 Change warning threshold to 3
        AND is_archived = 0  -- 🆕 Filter out archived categories
        ORDER BY stock ASC, name ASC
    ";
    $stmt_low_stock = $conn->prepare($sql_low_stock);
    $stmt_low_stock->execute();
    $result_low_stock = $stmt_low_stock->get_result();

    $low_stock_items = [];
    while ($row = $result_low_stock->fetch_assoc()) {
        $low_stock_items[] = $row;
    }
    $response['data']['low_stock_items'] = $low_stock_items;
    $stmt_low_stock->close();

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = "Error fetching low stock data: " . $e->getMessage();
    echo json_encode($response);
    exit();
}

$conn->close();

echo json_encode($response);
?>