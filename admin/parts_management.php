<?php
include_once 'include/admin_header.php';

// --- Folder Check and Initialization ---
// FIX: Changed from '/../../' to '/../' to ensure it stays inside the 'www' folder
// Assuming this file is in /admin/, this points to /assets/ in the root directory.
$base_upload_dir = __DIR__ . '/../assets/uploads/';
$upload_dir = $base_upload_dir . 'parts/';

$action_message = '';
$action_error = '';

// Check and create directories if they don't exist
if (!is_dir($base_upload_dir)) {
    if (!mkdir($base_upload_dir, 0777, true)) {
        $action_error = "FATAL ERROR: Could not create base upload directory: " . $base_upload_dir;
    }
}
if (!is_dir($upload_dir) && empty($action_error)) {
    if (!mkdir($upload_dir, 0777, true)) {
        $action_error = "FATAL ERROR: Could not create parts upload directory: " . $upload_dir;
    }
}
// ------------------------------------


// Helper function to fetch all categories (needed for dropdowns)
function fetch_all_categories($conn) {
    $categories = [];
    $result = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
    return $categories;
}
$all_categories = fetch_all_categories($conn);


// --- 1. ADD Part ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_part']) && empty($action_error)) {
    $name = $conn->real_escape_string($_POST['name']);
    $category_id = intval($_POST['category_id']);
    $manufacturer = $conn->real_escape_string($_POST['manufacturer']);
    $model = $conn->real_escape_string($_POST['model']);
    $price = floatval($_POST['price']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $description = $conn->real_escape_string($_POST['description']);
    $image_path = NULL;

    $image_upload_attempted = (isset($_FILES['image']) && $_FILES['image']['name'] != '');

    if ($image_upload_attempted) {
        
        if ($_FILES['image']['error'] == 0) {
            $file_name = uniqid('part_') . '_' . basename($_FILES['image']['name']);
            $target_file = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $image_path = 'assets/uploads/parts/' . $file_name;
            } else {
                // move_uploaded_file failed
                $action_error = "Error uploading image: File movement failed. Check folder permissions for: " . $upload_dir;
            }
        } else {
            // PHP file error occurred
            $upload_err_code = $_FILES['image']['error'];
            $php_error_message = match ($upload_err_code) {
                UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the PHP file size limit.',
                UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the HTML form size limit.',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder on server.',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk (permission issue).',
                UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the upload.',
                default => 'Unknown file upload error.',
            };
            $action_error = "Error uploading image (Code: $upload_err_code). PHP Message: " . $php_error_message;
        }
    }

    if (!$action_error) {
        $insert_sql = "INSERT INTO parts (category_id, name, manufacturer, model, price, stock_quantity, description, image_path) 
                       VALUES ($category_id, '$name', '$manufacturer', '$model', $price, $stock_quantity, '$description', ";
        $insert_sql .= $image_path ? "'$image_path')" : "NULL)";

        if ($conn->query($insert_sql) === TRUE) {
            $action_message = "Part added successfully.";
        } else {
            $action_error = "Error adding part (DB): " . $conn->error;
        }
    }
}

// --- 2. DELETE Part ---
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    $img_result = $conn->query("SELECT image_path FROM parts WHERE id = $delete_id");
    if ($img_result && $img_result->num_rows > 0) {
        // FIX: Ensure the delete path also uses the correct directory logic
        $img_path_db = $img_result->fetch_assoc()['image_path'];
        if($img_path_db) {
            $old_img_path = __DIR__ . '/../' . $img_path_db;
            if (file_exists($old_img_path)) {
                @unlink($old_img_path);
            }
        }
    }

    $delete_sql = "DELETE FROM parts WHERE id = $delete_id";
    if ($conn->query($delete_sql) === TRUE) {
        $action_message = "Part deleted successfully.";
    } else {
        $action_error = "Error deleting part: " . $conn->error;
    }
    // Redirect to avoid re-submission on refresh
    echo "<script>window.location.href='parts_management.php';</script>";
    exit();
}

// --- 3. UPDATE Part ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_part']) && empty($action_error)) {
    $id = intval($_POST['id']);
    $name = $conn->real_escape_string($_POST['edit_name']);
    $category_id = intval($_POST['edit_category_id']);
    $manufacturer = $conn->real_escape_string($_POST['edit_manufacturer']);
    $model = $conn->real_escape_string($_POST['edit_model']);
    $price = floatval($_POST['edit_price']);
    $stock_quantity = intval($_POST['edit_stock_quantity']);
    $description = $conn->real_escape_string($_POST['edit_description']);
    $current_image_path = $conn->real_escape_string($_POST['current_image_path']);
    
    $image_path_update = "";

    // Handle NEW Image Upload
    if (isset($_FILES['edit_image']) && $_FILES['edit_image']['name'] != '') {
        
        if ($_FILES['edit_image']['error'] == 0) {
            // Delete old image if it exists
            if (!empty($current_image_path)) {
                // FIX: Updated delete path for consistency
                $old_img_path = __DIR__ . '/../' . $current_image_path;
                if (file_exists($old_img_path)) {
                    @unlink($old_img_path);
                }
            }
            
            // Upload new image
            $file_name = uniqid('part_') . '_' . basename($_FILES['edit_image']['name']);
            $target_file = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['edit_image']['tmp_name'], $target_file)) {
                $image_path_update = ", image_path = 'assets/uploads/parts/" . $file_name . "'";
            } else {
                $action_error = "Error updating image: File movement failed (Permission issue likely).";
            }
        } else {
            $action_error = "Error updating image: PHP Upload Error Code " . $_FILES['edit_image']['error'];
        }
    }

    if (!$action_error) {
        $update_sql = "UPDATE parts SET 
                        name = '$name', 
                        category_id = $category_id, 
                        manufacturer = '$manufacturer', 
                        model = '$model', 
                        price = $price, 
                        stock_quantity = $stock_quantity, 
                        description = '$description' 
                        $image_path_update
                        WHERE id = $id";
        
        if ($conn->query($update_sql) === TRUE) {
            $action_message = "Part updated successfully.";
        } else {
            $action_error = "Error updating part (DB): " . $conn->error;
        }
    }
}

// --- 4. FETCH ALL Parts (for display) ---
$parts = [];
$parts_query = "SELECT p.*, c.name as category_name 
                FROM parts p 
                JOIN categories c ON p.category_id = c.id 
                ORDER BY p.id DESC";
$result_parts = $conn->query($parts_query);

if ($result_parts) {
    while ($row = $result_parts->fetch_assoc()) {
        $parts[] = $row;
    }
}

// --- 5. EDIT Part (Fetch Data for Modal) ---
$edit_part = null;
if (isset($_GET['edit_id'])) {
    $edit_id = intval($_GET['edit_id']);
    $edit_sql = "SELECT * FROM parts WHERE id = $edit_id";
    $result_edit = $conn->query($edit_sql);
    if ($result_edit && $result_edit->num_rows == 1) {
        $edit_part = $result_edit->fetch_assoc();
    }
}
?>

<!-- EMBEDDED CSS FOR PARTS MANAGEMENT PAGE -->
<style>
    .part-image-thumb {
        width: 60px;
        height: 60px;
        object-fit: cover;
        border-radius: 4px;
        /* Default image replacement if icon fails */
        background-color: #f0f0f0; 
        border: 1px solid #ccc;
    }
</style>

<div class="container-fluid">
    <h1 class="mb-4">Manage Auto Parts Repository</h1>

    <?php if ($action_message): ?>
        <div class="alert alert-success"><?php echo $action_message; ?></div>
    <?php endif; ?>
    <?php if ($action_error): ?>
        <!-- Display the specific error message generated during upload failure -->
        <div class="alert alert-danger"><?php echo $action_error; ?></div>
    <?php endif; ?>

    <!-- Button to trigger ADD modal -->
    <button type="button" class="btn btn-success mb-4" data-bs-toggle="modal" data-bs-target="#addPartModal">
        <i class="fas fa-plus me-2"></i> Add New Auto Part
    </button>

    <!-- Part List Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-secondary text-white">Existing Inventory</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Image</th>
                            <th>Name / Model</th>
                            <th>Category</th>
                            <th>Manufacturer</th>
                            <th>Price (Rs.)</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($parts)): ?>
                            <?php foreach ($parts as $part): ?>
                                <tr>
                                    <td><?php echo $part['id']; ?></td>
                                    <td>
                                        <?php if ($part['image_path']): ?>
                                            <img src="../<?php echo htmlspecialchars($part['image_path']); ?>" alt="<?php echo htmlspecialchars($part['name']); ?>" class="part-image-thumb">
                                        <?php else: ?>
                                            <!-- Fallback for missing icon or image -->
                                            <i class="fas fa-image text-muted fs-4"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($part['name']); ?></strong><br>
                                        <small class="text-muted">Model: <?php echo htmlspecialchars($part['model']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($part['category_name']); ?></td>
                                    <td><?php echo htmlspecialchars($part['manufacturer']); ?></td>
                                    <td><?php echo number_format($part['price']); ?></td>
                                    <td class="<?php echo ($part['stock_quantity'] < 10) ? 'text-danger fw-bold' : 'text-success'; ?>">
                                        <?php echo $part['stock_quantity']; ?>
                                    </td>
                                    <td>
                                        <a href="parts_management.php?edit_id=<?php echo $part['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                        <a href="parts_management.php?delete_id=<?php echo $part['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Confirm deletion of <?php echo htmlspecialchars($part['name']); ?>?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center">No parts currently in inventory.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================= -->
<!-- MODALS -->
<!-- ======================================================= -->

<!-- ADD Part Modal -->
<div class="modal fade" id="addPartModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="parts_management.php" enctype="multipart/form-data">
                <input type="hidden" name="add_part">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Add New Part</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Part Name</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category_id" required>
                                <option value="">Select Category</option>
                                <?php foreach ($all_categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Manufacturer</label>
                            <input type="text" class="form-control" name="manufacturer">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Model (e.g., Civic, CG125)</label>
                            <input type="text" class="form-control" name="model">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Price (Rs.)</label>
                            <input type="number" step="0.01" class="form-control" name="price" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Stock Quantity</label>
                            <input type="number" class="form-control" name="stock_quantity" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Part Image</label>
                            <input type="file" class="form-control" name="image" accept="image/*">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-success">Save Part</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT Part Modal (Conditional Display based on $_GET['edit_id']) -->
<?php if ($edit_part): ?>
<div class="modal fade show" id="editPartModal" tabindex="-1" style="display: block; background-color: rgba(0,0,0,0.5);" aria-modal="true" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="parts_management.php" enctype="multipart/form-data">
                <input type="hidden" name="update_part">
                <input type="hidden" name="id" value="<?php echo $edit_part['id']; ?>">
                <input type="hidden" name="current_image_path" value="<?php echo htmlspecialchars($edit_part['image_path']); ?>">
                
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Edit Part: <?php echo htmlspecialchars($edit_part['name']); ?></h5>
                    <a href="parts_management.php" class="btn-close btn-close-white" aria-label="Close"></a>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Part Name</label>
                            <input type="text" class="form-control" name="edit_name" value="<?php echo htmlspecialchars($edit_part['name']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="edit_category_id" required>
                                <?php foreach ($all_categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" 
                                        <?php echo ($edit_part['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Manufacturer</label>
                            <input type="text" class="form-control" name="edit_manufacturer" value="<?php echo htmlspecialchars($edit_part['manufacturer']); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Model</label>
                            <input type="text" class="form-control" name="edit_model" value="<?php echo htmlspecialchars($edit_part['model']); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Price (Rs.)</label>
                            <input type="number" step="0.01" class="form-control" name="edit_price" value="<?php echo htmlspecialchars($edit_part['price']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Stock Quantity</label>
                            <input type="number" class="form-control" name="edit_stock_quantity" value="<?php echo htmlspecialchars($edit_part['stock_quantity']); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Part Image (Optional)</label>
                            <input type="file" class="form-control" name="edit_image" accept="image/*">
                            <?php if ($edit_part['image_path']): ?>
                                <small class="text-muted mt-1 d-block">Current image:</small>
                                <img src="../<?php echo htmlspecialchars($edit_part['image_path']); ?>" alt="Current Image" class="part-image-thumb mt-1">
                            <?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="edit_description" rows="3"><?php echo htmlspecialchars($edit_part['description']); ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="parts_management.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
include_once 'include/admin_footer.php';
?>