<?php
// tables.php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Include the header
include_once 'includes/header.php';
?>

<h1 class="mb-4">Manage Inventory Tables</h1>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h5 class="card-title">Item Categories</h5>
                <p class="card-text">Manage your inventory categories, models, and descriptions.</p>
                <a href="<?php echo BASE_URL; ?>views/item_categories/list.php" class="btn btn-primary">Go to Item Categories</a>
            </div>
        </div>
    </div>

    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-body text-center">
                <h5 class="card-title">Item Details</h5>
                <p class="card-text">Manage individual item entries, stock, locations, and status.</p>
                <a href="<?php echo BASE_URL; ?>views/item_details/list.php" class="btn btn-success">Go to Item Details</a>
            </div>
        </div>
    </div>
</div>

<?php
// Include the footer
include_once 'includes/footer.php';
$conn->close(); // Close database connection
?>