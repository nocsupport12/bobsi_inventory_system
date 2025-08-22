<?php
// views/item_categories/list.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

// Include the header
include_once '../../includes/header.php';

$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = $conn->real_escape_string($_GET['search']);
}

// Determine if we are showing archived items
$show_archived = isset($_GET['show_archived']) && $_GET['show_archived'] == 'true';

// Base SQL query
$sql = "SELECT id, category_no, name, model, stock, short_description, is_archived FROM item_categories WHERE 1=1";

if (!$show_archived) {
    $sql .= " AND is_archived = FALSE";
}

if (!empty($search_query)) {
    $sql .= " AND (category_no LIKE '%$search_query%' OR name LIKE '%$search_query%' OR model LIKE '%$search_query%' OR short_description LIKE '%$search_query%')";
}

$sql .= " ORDER BY category_no ASC";

$result = $conn->query($sql);
?>

<h1 class="mb-4">Item Categories</h1>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="<?php echo BASE_URL; ?>views/item_categories/form.php" class="btn btn-primary">Add New Category</a>
            <form class="d-flex" method="GET" action="<?php echo BASE_URL; ?>views/item_categories/list.php">
                <input type="search" name="search" class="form-control me-2" placeholder="Search categories..." value="<?php echo htmlspecialchars($search_query); ?>">
                <button class="btn btn-outline-success" type="submit">Search</button>
                <?php if ($show_archived): ?>
                    <input type="hidden" name="show_archived" value="true">
                <?php endif; ?>
            </form>
        </div>

        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="showArchivedToggle" <?php echo $show_archived ? 'checked' : ''; ?>>
            <label class="form-check-label" for="showArchivedToggle">Show Archived Categories</label>
        </div>

        <?php
        if (isset($_SESSION['message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['msg_type']; ?> alert-dismissible fade show" role="alert">
                <?php echo $_SESSION['message']; unset($_SESSION['message']); unset($_SESSION['msg_type']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Name</th>
                            <th>Model</th>
                            <th>Stock</th>
                            <th>Short Description</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr class="<?php echo $row['is_archived'] ? 'table-warning text-muted' : ''; ?>">
                                <td><?php echo htmlspecialchars($row['category_no']); ?></td>
                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                <td><?php echo htmlspecialchars($row['model']); ?></td>
                                <td><?php echo $row['stock'] !== null ? htmlspecialchars($row['stock']) : 'N/A'; ?></td>
                                <td><?php echo htmlspecialchars(mb_strimwidth($row['short_description'], 0, 50, "...")); ?></td>
                                <td>
                                    <span class="badge <?php echo $row['is_archived'] ? 'bg-secondary' : 'bg-success'; ?>">
                                        <?php echo $row['is_archived'] ? 'Archived' : 'Active'; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="<?php echo BASE_URL; ?>views/item_categories/form.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info text-white btn-action" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if (!$row['is_archived']): ?>
                                        <button type="button" class="btn btn-sm btn-warning btn-action archive-btn"
                                            data-id="<?php echo $row['id']; ?>" data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                            data-bs-toggle="modal" data-bs-target="#archiveConfirmModal" title="Archive">
                                            <i class="fas fa-archive"></i>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-success btn-action unarchive-btn"
                                            data-id="<?php echo $row['id']; ?>" data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                            data-bs-toggle="modal" data-bs-target="#unarchiveConfirmModal" title="Unarchive">
                                            <i class="fas fa-box-open"></i>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info" role="alert">
                No item categories found.
                <?php if (!empty($search_query)) echo 'for your search query "' . htmlspecialchars($search_query) . '"'; ?>.
                <?php if ($show_archived) echo 'Consider showing active categories.'; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="archiveConfirmModal" tabindex="-1" aria-labelledby="archiveConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="archiveConfirmModalLabel">Confirm Archive</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to archive <strong id="categoryNameToArchive"></strong>?
                Archived items will not appear in main lists but can be restored.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmArchiveBtn" class="btn btn-warning">Archive</a>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="unarchiveConfirmModal" tabindex="-1" aria-labelledby="unarchiveConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="unarchiveConfirmModalLabel">Confirm Unarchive</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to unarchive <strong id="categoryNameToUnarchive"></strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="#" id="confirmUnarchiveBtn" class="btn btn-success">Unarchive</a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Logic for Archive Confirmation Modal
    const archiveConfirmModal = document.getElementById('archiveConfirmModal');
    archiveConfirmModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget; // Button that triggered the modal
        const categoryId = button.getAttribute('data-id');
        const categoryName = button.getAttribute('data-name');
        const confirmArchiveBtn = archiveConfirmModal.querySelector('#confirmArchiveBtn');
        const categoryNameToArchive = archiveConfirmModal.querySelector('#categoryNameToArchive');

        categoryNameToArchive.textContent = categoryName;
        confirmArchiveBtn.href = '<?php echo BASE_URL; ?>actions/item_categories_crud.php?action=archive&id=' + categoryId;
    });

    // Logic for Unarchive Confirmation Modal
    const unarchiveConfirmModal = document.getElementById('unarchiveConfirmModal');
    unarchiveConfirmModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget; // Button that triggered the modal
        const categoryId = button.getAttribute('data-id');
        const categoryName = button.getAttribute('data-name');
        const confirmUnarchiveBtn = unarchiveConfirmModal.querySelector('#confirmUnarchiveBtn');
        const categoryNameToUnarchive = unarchiveConfirmModal.querySelector('#categoryNameToUnarchive');

        categoryNameToUnarchive.textContent = categoryName;
        confirmUnarchiveBtn.href = '<?php echo BASE_URL; ?>actions/item_categories_crud.php?action=unarchive&id=' + categoryId;
    });

    // Toggle for showing archived categories
    const showArchivedToggle = document.getElementById('showArchivedToggle');
    showArchivedToggle.addEventListener('change', function() {
        const url = new URL(window.location.href);
        if (this.checked) {
            url.searchParams.set('show_archived', 'true');
        } else {
            url.searchParams.delete('show_archived');
        }
        // Preserve search parameter
        const currentSearchParams = new URLSearchParams(window.location.search);
        if (currentSearchParams.has('search')) {
            url.searchParams.set('search', currentSearchParams.get('search'));
        }
        window.location.href = url.toString();
    });
});
</script>

<?php
// Include the footer
include_once '../../includes/footer.php';
$conn->close(); // Close database connection
?>