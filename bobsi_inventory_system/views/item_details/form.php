<?php
// views/item_details/form.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

// Include the header
include_once '../../includes/header.php';

$item_id = null;
$stock_management_process = '';
$purchase_date = ''; // Stored as YYYY-MM-DD for form input type="date"
$category_id = '';
$duplicate_counter = ''; // Will be generated
$item_code = ''; // Will be generated
$serial_number = '';
$location = '';
$mac_address = '';
$product_id = '';
$tf = '';
$job_order_no = '';
$client = '';
$item_status = '';
$is_editing = false;
$form_title = 'Add New Item Detail';
$current_category_no = ''; // To display alongside category name

// Fetch all active categories for the dropdown
$categories = [];
$sql_categories = "SELECT id, category_no, name FROM item_categories WHERE is_archived = FALSE ORDER BY category_no ASC";
$result_categories = $conn->query($sql_categories);
if ($result_categories && $result_categories->num_rows > 0) {
    while ($cat = $result_categories->fetch_assoc()) {
        $categories[] = $cat;
    }
}

// Pre-defined dropdown options
$stock_management_options = ['Replenishment', 'Warehouse', 'Defective', 'Pullout'];
$item_status_options = ['in', 'out', 'for delivery'];

// Check if we are editing an existing item
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $item_id = $_GET['id'];
    $is_editing = true;
    $form_title = 'Edit Item Detail';

    $sql = "SELECT stock_management_process, purchase_date, category_id, duplicate_counter, item_code, serial_number, location, mac_address, product_id, tf, job_order_no, client, item_status
                FROM item_details WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $item_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $item = $result->fetch_assoc();
        $stock_management_process = htmlspecialchars($item['stock_management_process']);
        // Convert MMDDYY from DB to YYYY-MM-DD for date input
        $purchase_date = DateTime::createFromFormat('mdy', $item['purchase_date'])->format('Y-m-d');
        $category_id = htmlspecialchars($item['category_id']);
        $duplicate_counter = htmlspecialchars($item['duplicate_counter']);
        $item_code = htmlspecialchars($item['item_code']);
        $serial_number = htmlspecialchars($item['serial_number']);
        $location = htmlspecialchars($item['location']);
        $mac_address = htmlspecialchars($item['mac_address']);
        $product_id = htmlspecialchars($item['product_id']);
        $tf = htmlspecialchars($item['tf']);
        $job_order_no = htmlspecialchars($item['job_order_no']);
        $client = htmlspecialchars($item['client']);
        $item_status = htmlspecialchars($item['item_status']);

        // Get category_no for display
        $current_category_no = getCategoryNoById($conn, $category_id);

    } else {
        // Item not found, redirect to list with an error
        $_SESSION['message'] = "Item not found.";
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_details/list.php");
        exit();
    }
    $stmt->close();
}
// For new items, purchase_date can default to today
if (!$is_editing && empty($purchase_date)) {
    $purchase_date = date('Y-m-d');
}
?>

<h1 class="mb-4"><?php echo $form_title; ?></h1>

<div class="card shadow-sm">
    <div class="card-body">
        <form action="<?php echo BASE_URL; ?>actions/item_details_crud.php" method="POST">
            <?php if ($is_editing): ?>
                <input type="hidden" name="id" value="<?php echo $item_id; ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="original_item_code" value="<?php echo $item_code; ?>">
                <input type="hidden" name="original_stock_management_process" value="<?php echo $stock_management_process; ?>">
                <input type="hidden" name="original_purchase_date_mdy" value="<?php echo formatPurchaseDate($purchase_date); ?>">
                <input type="hidden" name="original_category_id" value="<?php echo $category_id; ?>">
                <input type="hidden" name="original_duplicate_counter" value="<?php echo $duplicate_counter; ?>">

            <?php else: ?>
                <input type="hidden" name="action" value="create">
                <div class="mb-3">
                    <label for="quantity" class="form-label">Quantity</label>
                    <input type="number" class="form-control" id="quantity" name="quantity" value="1" min="1">
                    <div class="form-text">Enter the number of identical items to add.</div>
                </div>
            <?php endif; ?>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="stock_management_process" class="form-label">Stock Management Process <span class="text-danger">*</span></label>
                    <select class="form-select" id="stock_management_process" name="stock_management_process" required>
                        <option value="">Select Process</option>
                        <?php foreach ($stock_management_options as $option): ?>
                            <option value="<?php echo htmlspecialchars($option); ?>"
                                <?php echo ($stock_management_process == $option) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($option); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="purchase_date" class="form-label">Purchase Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="purchase_date" name="purchase_date"
                               value="<?php echo $purchase_date; ?>" required>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="category_id" class="form-label">Category Code <span class="text-danger">*</span></label>
                    <select class="form-select" id="category_id" name="category_id" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['id']); ?>"
                                <?php echo ($category_id == $cat['id']) ? 'selected' : ''; ?>
                                data-category-no="<?php echo htmlspecialchars($cat['category_no']); ?>">
                                <?php echo htmlspecialchars($cat['name'] . ' (' . $cat['category_no'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="duplicate_counter" class="form-label">Duplicate Counter</label>
                    <input type="text" class="form-control" id="duplicate_counter" name="duplicate_counter"
                               value="<?php echo $duplicate_counter; ?>" readonly placeholder="Auto-generated">
                    <div class="form-text">Increments for duplicate entries of (Process, Date, Category).</div>
                </div>
            </div>

            <div class="mb-3">
                <label for="item_code" class="form-label">Item Code</label>
                <input type="text" class="form-control" id="item_code" name="item_code"
                           value="<?php echo $item_code; ?>" readonly placeholder="Auto-generated">
                <div class="form-text">Concatenation of (First letter of Process, Purchase Date MMDDYY, Category No., Duplicate Counter).</div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="serial_number" class="form-label">Serial Number</label>
                    <input type="text" class="form-control" id="serial_number" name="serial_number"
                               value="<?php echo $serial_number; ?>">
                </div>
                <div class="col-md-6">
                    <label for="location" class="form-label">Location</label>
                    <input type="text" class="form-control" id="location" name="location"
                               value="<?php echo $location; ?>">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="mac_address" class="form-label">MAC Address</label>
                    <input type="text" class="form-control" id="mac_address" name="mac_address"
                               value="<?php echo $mac_address; ?>">
                </div>
                <div class="col-md-6">
                    <label for="product_id" class="form-label">Product ID</label>
                    <input type="text" class="form-control" id="product_id" name="product_id"
                               value="<?php echo $product_id; ?>">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="tf" class="form-label">TF</label>
                    <input type="text" class="form-control" id="tf" name="tf"
                               value="<?php echo $tf; ?>">
                </div>
                <div class="col-md-6">
                    <label for="job_order_no" class="form-label">Job Order No.</label>
                    <input type="text" class="form-control" id="job_order_no" name="job_order_no"
                               value="<?php echo $job_order_no; ?>">
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-6">
                    <label for="client" class="form-label">Client</label>
                    <input type="text" class="form-control" id="client" name="client"
                               value="<?php echo $client; ?>">
                </div>
                <div class="col-md-6">
                    <label for="item_status" class="form-label">Item Status <span class="text-danger">*</span></label>
                    <select class="form-select" id="item_status" name="item_status" required>
                        <option value="">Select Status</option>
                        <?php foreach ($item_status_options as $option): ?>
                            <option value="<?php echo htmlspecialchars($option); ?>"
                                <?php echo ($item_status == $option) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(ucwords($option)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas <?php echo $is_editing ? 'fa-save' : 'fa-plus-circle'; ?>"></i>
                <?php echo $is_editing ? 'Save Changes' : 'Add Item(s)'; ?>
            </button>
            <a href="<?php echo BASE_URL; ?>views/item_details/list.php" class="btn btn-secondary"><i class="fas fa-times-circle"></i> Cancel</a>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const stockManagementProcess = document.getElementById('stock_management_process');
    const purchaseDate = document.getElementById('purchase_date');
    const categoryId = document.getElementById('category_id');
    const duplicateCounterField = document.getElementById('duplicate_counter');
    const itemCodeField = document.getElementById('item_code');
    const quantityField = document.getElementById('quantity');

    // These capture the original values for comparison in edit mode
    const isEditing = <?php echo json_encode($is_editing); ?>;
    const originalSmp = <?php echo json_encode($stock_management_process); ?>;
    const originalDateMdy = <?php echo json_encode(formatPurchaseDate($purchase_date)); ?>;
    const originalCategoryId = <?php echo json_encode($category_id); ?>;
    const originalDuplicateCounter = <?php echo json_encode($duplicate_counter); ?>;


    // Function to format date from YYYY-MM-DD to MMDDYY
    function formatToMMDDYY(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString + 'T00:00:00'); // Add T00:00:00 to avoid timezone issues
        if (isNaN(date.getTime())) return ''; // Invalid date
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        const year = String(date.getFullYear()).slice(-2);
        return month + day + year;
    }

    // Function to get category_no from selected option's data attribute
    function getSelectedCategoryNo() {
        const selectedOption = categoryId.options[categoryId.selectedIndex];
        return selectedOption ? selectedOption.getAttribute('data-category-no') : '';
    }

    // Function to generate the Item Code and fetch duplicate counter via AJAX
    async function generateCodes() {
        const smpFirstLetter = stockManagementProcess.value ? stockManagementProcess.value.charAt(0).toUpperCase() : '';
        const formattedDate = formatToMMDDYY(purchaseDate.value);
        const selectedCategoryId = categoryId.value;
        const selectedCategoryNo = getSelectedCategoryNo();

        if (smpFirstLetter && formattedDate && selectedCategoryId && selectedCategoryNo) {

            // Determine if the "defining" fields for the item code/duplicate counter have changed
            const hasDefiningFieldsChanged =
                (stockManagementProcess.value !== originalSmp ||
                 formattedDate !== originalDateMdy ||
                 selectedCategoryId !== originalCategoryId);

            let duplicateCounter = originalDuplicateCounter; // Start with original if editing

            // If it's a new item, or the defining fields have changed in edit mode, fetch new duplicate
            if (!isEditing || hasDefiningFieldsChanged) {
                const response = await fetch(`<?php echo BASE_URL; ?>actions/get_next_duplicate.php?smp=${encodeURIComponent(stockManagementProcess.value)}&date=${encodeURIComponent(formattedDate)}&category_id=${encodeURIComponent(selectedCategoryId)}`);
                const data = await response.json();
                duplicateCounter = data.next_duplicate;
            }

            const generatedItemCode = smpFirstLetter + formattedDate + selectedCategoryNo + duplicateCounter;

            duplicateCounterField.value = duplicateCounter;
            itemCodeField.value = generatedItemCode;
        } else {
            duplicateCounterField.value = '';
            itemCodeField.value = '';
        }
    }

    // Attach event listeners to the fields that influence Item Code generation
    stockManagementProcess.addEventListener('change', generateCodes);
    purchaseDate.addEventListener('change', generateCodes);
    categoryId.addEventListener('change', generateCodes);

    // Call generateCodes on page load, especially important for edit mode to ensure correct display
    generateCodes();
});
</script>

<?php
// Include the footer
include_once '../../includes/footer.php';
$conn->close(); // Close database connection
?>