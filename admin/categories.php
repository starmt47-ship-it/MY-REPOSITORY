<?php
include_once 'include/admin_header.php';

// --- PHP Logic for Category Management (CRUD) ---

$action_message = '';
$action_error = '';

// 1. ADD Category
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_category'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : NULL;

    if (!empty($name)) {
        $insert_sql = "INSERT INTO categories (name, parent_id) VALUES ('$name', ";
        $insert_sql .= ($parent_id !== NULL) ? "$parent_id)" : "NULL)";
        
        if ($conn->query($insert_sql) === TRUE) {
            $action_message = "Category added successfully.";
        } else {
            $action_error = "Error adding category: " . $conn->error;
        }
    } else {
        $action_error = "Category name cannot be empty.";
    }
}

// 2. DELETE Category
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    // Note: Database foreign keys (ON DELETE CASCADE/RESTRICT) will handle associated subcategories/parts
    $delete_sql = "DELETE FROM categories WHERE id = $delete_id";
    if ($conn->query($delete_sql) === TRUE) {
        $action_message = "Category deleted successfully.";
    } else {
        $action_error = "Error deleting category. Check if parts or subcategories still rely on it.";
    }
    // Redirect to clear the GET parameter
    header("Location: categories.php");
    exit();
}

// 3. EDIT Category (Fetch Data for Modal)
$edit_category = null;
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $edit_sql = "SELECT * FROM categories WHERE id = $edit_id";
    $result_edit = $conn->query($edit_sql);
    if ($result_edit && $result_edit->num_rows == 1) {
        $edit_category = $result_edit->fetch_assoc();
    }
}

// 4. UPDATE Category
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_category'])) {
    $id = intval($_POST['id']);
    $name = $conn->real_escape_string($_POST['edit_name']);
    $parent_id = !empty($_POST['edit_parent_id']) ? intval($_POST['edit_parent_id']) : NULL;

    if (!empty($name)) {
        $update_sql = "UPDATE categories SET name = '$name', parent_id = ";
        $update_sql .= ($parent_id !== NULL) ? "$parent_id WHERE id = $id" : "NULL WHERE id = $id";
        
        if ($conn->query($update_sql) === TRUE) {
            $action_message = "Category updated successfully.";
        } else {
            $action_error = "Error updating category: " . $conn->error;
        }
    } else {
        $action_error = "Category name cannot be empty.";
    }
}


// 5. FETCH ALL Categories (for display and dropdowns)
$main_categories = [];
$sub_categories = [];
$all_categories_result = $conn->query("SELECT * FROM categories ORDER BY parent_id, name ASC");

if ($all_categories_result) {
    while ($row = $all_categories_result->fetch_assoc()) {
        if (empty($row['parent_id'])) {
            $main_categories[$row['id']] = $row;
        } else {
            // Group subcategories by parent ID
            $sub_categories[$row['parent_id']][] = $row;
        }
    }
}
?>

<!-- EMBEDDED CSS FOR CATEGORIES PAGE -->
<style>
    .card-category {
        border-left: 5px solid var(--admin-secondary);
    }
    .subcategory-list {
        margin-top: 10px;
        padding-left: 20px;
        border-left: 2px dashed #eee;
    }
</style>

<div class="container-fluid">
    <h1 class="mb-4">Manage Auto Parts Categories</h1>

    <?php if ($action_message): ?>
        <div class="alert alert-success"><?php echo $action_message; ?></div>
    <?php endif; ?>
    <?php if ($action_error): ?>
        <div class="alert alert-danger"><?php echo $action_error; ?></div>
    <?php endif; ?>

    <!-- ADD New Category Form -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-primary text-white">Add New Category or Subcategory</div>
        <div class="card-body">
            <form method="POST" action="categories.php">
                <input type="hidden" name="add_category">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="name" class="form-label">Category Name (e.g., Motorbike, Engine Parts)</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="col-md-5">
                        <label for="parent_id" class="form-label">Parent Category (Optional - for Subcategories)</label>
                        <select class="form-select" id="parent_id" name="parent_id">
                            <option value="">Select Main Category (If Subcategory)</option>
                            <?php foreach ($main_categories as $main_cat): ?>
                                <option value="<?php echo $main_cat['id']; ?>">
                                    <?php echo htmlspecialchars($main_cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-success w-100">Add Category</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Category List -->
    <h3 class="mt-5 mb-3">Existing Categories</h3>
    <div class="row">
        <?php if (!empty($main_categories)): ?>
            <?php foreach ($main_categories as $cat): ?>
                <div class="col-md-6 mb-4">
                    <div class="card card-category shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <h5><i class="fas fa-folder text-warning me-2"></i> <?php echo htmlspecialchars($cat['name']); ?> (Main)</h5>
                                <div>
                                    <a href="categories.php?edit_id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-primary me-2">Edit</a>
                                    <a href="categories.php?delete_id=<?php echo $cat['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this main category? All subcategories and associated parts might be affected.')">Delete</a>
                                </div>
                            </div>
                            
                            <?php if (isset($sub_categories[$cat['id']])): ?>
                                <h6 class="mt-3 mb-2 text-secondary">Subcategories:</h6>
                                <div class="subcategory-list">
                                    <?php foreach ($sub_categories[$cat['id']] as $sub): ?>
                                        <div class="d-flex justify-content-between align-items-center py-1">
                                            <span>- <?php echo htmlspecialchars($sub['name']); ?></span>
                                            <div class="btn-group btn-group-sm">
                                                <a href="categories.php?edit_id=<?php echo $sub['id']; ?>" class="btn btn-outline-primary">Edit</a>
                                                <a href="categories.php?delete_id=<?php echo $sub['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Delete subcategory <?php echo htmlspecialchars($sub['name']); ?>?')">Delete</a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mt-2">No subcategories under this main category.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
             <div class="alert alert-info">No categories have been defined yet.</div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Modal (Triggered by PHP if $_GET['edit_id'] is set) -->
<?php if ($edit_category): ?>
<div class="modal fade show" id="editModal" tabindex="-1" style="display: block; background-color: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Edit Category: <?php echo htmlspecialchars($edit_category['name']); ?></h5>
                <a href="categories.php" class="btn-close" aria-label="Close"></a>
            </div>
            <div class="modal-body">
                <form method="POST" action="categories.php">
                    <input type="hidden" name="update_category">
                    <input type="hidden" name="id" value="<?php echo $edit_category['id']; ?>">
                    
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Category Name</label>
                        <input type="text" class="form-control" id="edit_name" name="edit_name" value="<?php echo htmlspecialchars($edit_category['name']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="edit_parent_id" class="form-label">Parent Category</label>
                        <select class="form-select" id="edit_parent_id" name="edit_parent_id">
                            <option value="">(Is a Main Category)</option>
                            <?php foreach ($main_categories as $main_cat): ?>
                                <?php if ($main_cat['id'] != $edit_category['id']): ?>
                                    <option value="<?php echo $main_cat['id']; ?>" 
                                        <?php echo ($edit_category['parent_id'] == $main_cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($main_cat['name']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">Save Changes</button>
                </form>
            </div>
            <div class="modal-footer">
                <a href="categories.php" class="btn btn-secondary">Close</a>
            </div>
        </div>
    </div>
</div>
<!-- Small script to ensure modal remains visible if the page refreshes due to POST/GET -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        var myModal = new bootstrap.Modal(document.getElementById('editModal'));
        myModal.show();
    });
</script>
<?php endif; ?>

<?php
include_once 'include/admin_footer.php';
?>