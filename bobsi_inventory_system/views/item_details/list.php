<?php
// views/item_details/list.php
require_once '../../includes/config.php';
require_once '../../includes/functions.php';

// Include the header
include_once '../../includes/header.php';

$search_query = '';
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search_query = $conn->real_escape_string($_GET['search']);
}

$group_by = '';
if (isset($_GET['group_by']) && !empty($_GET['group_by'])) {
    $allowed_group_by = ['category_name', 'item_status', 'stock_management_process']; // Allowed columns for grouping
    if (in_array($_GET['group_by'], $allowed_group_by)) {
        $group_by = $_GET['group_by'];
    }
}

$show_archived = isset($_GET['show_archived']) && $_GET['show_archived'] == 'true';


// Base SQL query to fetch item details along with category name
$sql = "SELECT idetails.*, icat.name AS category_name, icat.category_no
        FROM item_details AS idetails
        JOIN item_categories AS icat ON idetails.category_id = icat.id
        WHERE 1=1";

if (!$show_archived) {
    $sql .= " AND idetails.is_archived = FALSE";
}

if (!empty($search_query)) {
    $sql .= " AND (idetails.item_code LIKE '%$search_query%' OR idetails.serial_number LIKE '%$search_query%' OR idetails.location LIKE '%$search_query%' OR idetails.mac_address LIKE '%$search_query%' OR idetails.product_id LIKE '%$search_query%' OR idetails.job_order_no LIKE '%$search_query%' OR idetails.client LIKE '%$search_query%' OR icat.name LIKE '%$search_query%' OR icat.category_no LIKE '%$search_query%')";
}

// Order by based on group by or default
if (!empty($group_by)) {
    if ($group_by == 'category_name') {
        $sql .= " ORDER BY icat.name ASC, idetails.item_code ASC";
    } else {
        $sql .= " ORDER BY idetails." . $group_by . " ASC, idetails.item_code ASC";
    }
} else {
    $sql .= " ORDER BY idetails.created_at DESC"; // Default order
}

$result = $conn->query($sql);
?>

<h1 class="mb-4">Item Details</h1>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
            <a href="<?php echo BASE_URL; ?>views/item_details/form.php" class="btn btn-primary mb-2 mb-md-0">Add New Item</a>
            <div class="d-flex flex-wrap gap-2">
                <form class="d-flex" method="GET" action="<?php echo BASE_URL; ?>views/item_details/list.php">
                    <input type="search" name="search" class="form-control me-2" placeholder="Search items..." value="<?php echo htmlspecialchars($search_query); ?>">
                    <button class="btn btn-outline-success" type="submit">Search</button>
                    <?php if ($show_archived): ?>
                        <input type="hidden" name="show_archived" value="true">
                    <?php endif; ?>
                    <?php if (!empty($group_by)): ?>
                        <input type="hidden" name="group_by" value="<?php echo htmlspecialchars($group_by); ?>">
                    <?php endif; ?>
                </form>

                <div class="dropdown">
                    <button class="btn btn-secondary dropdown-toggle" type="button" id="groupByDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        Group By: <?php echo empty($group_by) ? 'None' : ucwords(str_replace('_', ' ', $group_by)); ?>
                    </button>
                    <ul class="dropdown-menu" aria-labelledby="groupByDropdown">
                        <li><a class="dropdown-item <?php echo empty($group_by) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>views/item_details/list.php<?php echo !empty($search_query) ? '?search=' . htmlspecialchars($search_query) : ''; ?><?php echo $show_archived ? '&show_archived=true' : ''; ?>">None</a></li>
                        <li><a class="dropdown-item <?php echo $group_by == 'category_name' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>views/item_details/list.php?group_by=category_name<?php echo !empty($search_query) ? '&search=' . htmlspecialchars($search_query) : ''; ?><?php echo $show_archived ? '&show_archived=true' : ''; ?>">Category Name</a></li>
                        <li><a class="dropdown-item <?php echo $group_by == 'item_status' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>views/item_details/list.php?group_by=item_status<?php echo !empty($search_query) ? '&search=' . htmlspecialchars($search_query) : ''; ?><?php echo $show_archived ? '&show_archived=true' : ''; ?>">Item Status</a></li>
                        <li><a class="dropdown-item <?php echo $group_by == 'stock_management_process' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>views/item_details/list.php?group_by=stock_management_process<?php echo !empty($search_query) ? '&search=' . htmlspecialchars($search_query) : ''; ?><?php echo $show_archived ? '&show_archived=true' : ''; ?>">Stock Management Process</a></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="showArchivedToggle" <?php echo $show_archived ? 'checked' : ''; ?>>
            <label class="form-check-label" for="showArchivedToggle">Show Archived Items</label>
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
                            <th>Item Code</th>
                            <th>Category</th>
                            <th>Stock Mgmt. Process</th>
                            <th>Purchase Date</th>
                            <th>Serial No.</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $current_group = '';
                        while ($row = $result->fetch_assoc()):
                            $display_group_header = false;
                            $group_value = '';
                            if (!empty($group_by)) {
                                if ($group_by == 'category_name') {
                                    $group_value = $row['category_name'];
                                } else {
                                    $group_value = $row[$group_by];
                                }

                                if ($group_value !== $current_group) {
                                    $display_group_header = true;
                                    $current_group = $group_value;
                                }
                            }
                        ?>
                            <?php if ($display_group_header): ?>
                                <tr class="table-info">
                                    <td colspan="8">
                                        <strong>
                                            <?php echo ucwords(str_replace('_', ' ', $group_by)); ?>:
                                            <?php echo htmlspecialchars($group_value); ?>
                                        </strong>
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <tr class="<?php echo $row['is_archived'] ? 'table-warning text-muted' : ''; ?>">
                                <td><?php echo htmlspecialchars($row['item_code']); ?></td>
                                <td><?php echo htmlspecialchars($row['category_name'] . ' (' . $row['category_no'] . ')'); ?></td>
                                <td><?php echo htmlspecialchars($row['stock_management_process']); ?></td>
                                <td><?php echo date('m/d/Y', strtotime($row['purchase_date'])); ?></td>
                                <td><?php echo htmlspecialchars($row['serial_number']); ?></td>
                                <td><?php echo htmlspecialchars($row['location']); ?></td>
                                <td>
                                    <span class="badge
                                        <?php
                                            if ($row['is_archived']) echo 'bg-secondary';
                                            else {
                                                switch ($row['item_status']) {
                                                    case 'in': echo 'bg-success'; break;
                                                    case 'out': echo 'bg-danger'; break;
                                                    case 'for delivery': echo 'bg-info'; break;
                                                    default: echo 'bg-secondary';
                                                }
                                            }
                                        ?>">
                                        <?php echo $row['is_archived'] ? 'Archived' : htmlspecialchars(ucwords($row['item_status'])); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="<?php echo BASE_URL; ?>views/item_details/form.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-info text-white btn-action" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if (!$row['is_archived']): ?>
                                        <button type="button" class="btn btn-sm btn-warning btn-action archive-btn"
                                            data-id="<?php echo $row['id']; ?>" data-code="<?php echo htmlspecialchars($row['item_code']); ?>"
                                            data-bs-toggle="modal" data-bs-target="#archiveConfirmModal" title="Archive">
                                            <i class="fas fa-archive"></i>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-success btn-action unarchive-btn"
                                            data-id="<?php echo $row['id']; ?>" data-code="<?php echo htmlspecialchars($row['item_code']); ?>"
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
                No item details found.
                <?php if (!empty($search_query)) echo 'for your search query "' . htmlspecialchars($search_query) . '"'; ?>.
                <?php if ($show_archived) echo 'Consider showing active items.'; ?>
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
                Are you sure you want to archive item <strong id="itemCodeToArchive"></strong>?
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
                Are you sure you want to unarchive item <strong id="itemCodeToUnarchive"></strong>?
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
        const itemId = button.getAttribute('data-id');
        const itemCode = button.getAttribute('data-code');
        const confirmArchiveBtn = archiveConfirmModal.querySelector('#confirmArchiveBtn');
        const itemCodeToArchive = archiveConfirmModal.querySelector('#itemCodeToArchive');

        itemCodeToArchive.textContent = itemCode;
        confirmArchiveBtn.href = '<?php echo BASE_URL; ?>actions/item_details_crud.php?action=archive&id=' + itemId;
    });

    // Logic for Unarchive Confirmation Modal
    const unarchiveConfirmModal = document.getElementById('unarchiveConfirmModal');
    unarchiveConfirmModal.addEventListener('show.bs.modal', function (event) {
        const button = event.relatedTarget; // Button that triggered the modal
        const itemId = button.getAttribute('data-id');
        const itemCode = button.getAttribute('data-code');
        const confirmUnarchiveBtn = unarchiveConfirmModal.querySelector('#confirmUnarchiveBtn');
        const itemCodeToUnarchive = unarchiveConfirmModal.querySelector('#itemCodeToUnarchive');

        itemCodeToUnarchive.textContent = itemCode;
        confirmUnarchiveBtn.href = '<?php echo BASE_URL; ?>actions/item_details_crud.php?action=unarchive&id=' + itemId;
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
        // Preserve search and group_by parameters
        const currentSearchParams = new URLSearchParams(window.location.search);
        if (currentSearchParams.has('search')) {
            url.searchParams.set('search', currentSearchParams.get('search'));
        }
        if (currentSearchParams.has('group_by')) {
            url.searchParams.set('group_by', currentSearchParams.get('group_by'));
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