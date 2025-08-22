<?php
// views/item_categories/form.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

// Include the header
include_once '../../includes/header.php';

$category_id = null;
$category_no = '';
$name = '';
$model = '';
$short_description = '';
$long_description = '';
$is_editing = false;
$form_title = 'Add New Item Category';

// Check if we are editing an existing category
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $category_id = $_GET['id'];
    $is_editing = true;
    $form_title = 'Edit Item Category';

    $sql = "SELECT category_no, name, model, short_description, long_description FROM item_categories WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $category = $result->fetch_assoc();
        $category_no = htmlspecialchars($category['category_no']);
        $name = htmlspecialchars($category['name']);
        $model = htmlspecialchars($category['model']);
        $short_description = htmlspecialchars($category['short_description']);
        $long_description = htmlspecialchars($category['long_description']);
    } else {
        // Category not found, redirect to list with an error
        $_SESSION['message'] = "Category not found.";
        $_SESSION['msg_type'] = "danger";
        header("Location: " . BASE_URL . "views/item_categories/list.php");
        exit();
    }
    $stmt->close();
} else {
    // For new categories, generate the next category_no
    $category_no = getNextCategoryNo($conn);
}
?>

<h1 class="mb-4"><?php echo $form_title; ?></h1>

<div class="card shadow-sm">
    <div class="card-body">
        <form action="<?php echo BASE_URL; ?>actions/item_categories_crud.php" method="POST">
            <?php if ($is_editing): ?>
                <input type="hidden" name="id" value="<?php echo $category_id; ?>">
                <input type="hidden" name="action" value="update">
            <?php else: ?>
                <input type="hidden" name="action" value="create">
            <?php endif; ?>

            <div class="mb-3">
                <label for="category_no" class="form-label">Category No. (3-digit auto-generated)</label>
                <input type="text" class="form-control" id="category_no" name="category_no"
                       value="<?php echo $category_no; ?>" readonly>
                <div class="form-text">This number is automatically generated.</div>
            </div>

            <div class="mb-3">
                <label for="name" class="form-label">Name <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="name" name="name"
                       value="<?php echo $name; ?>" required>
            </div>

            <div class="mb-3">
                <label for="model" class="form-label">Model</label>
                <input type="text" class="form-control" id="model" name="model"
                       value="<?php echo $model; ?>">
            </div>

            <div class="mb-3">
                <label for="short_description" class="form-label">Short Description</label>
                <textarea class="form-control" id="short_description" name="short_description" rows="3"><?php echo $short_description; ?></textarea>
            </div>

            <div class="mb-3">
                <label for="long_description" class="form-label">Long Description</label>
                <textarea class="form-control" id="long_description" name="long_description" rows="5"><?php echo $long_description; ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas <?php echo $is_editing ? 'fa-save' : 'fa-plus-circle'; ?>"></i>
                <?php echo $is_editing ? 'Save Changes' : 'Add Category'; ?>
            </button>
            <a href="<?php echo BASE_URL; ?>views/item_categories/list.php" class="btn btn-secondary"><i class="fas fa-times-circle"></i> Cancel</a>
        </form>
    </div>
</div>

<?php
// Include the footer
include_once '../../includes/footer.php';
$conn->close(); // Close database connection
?>