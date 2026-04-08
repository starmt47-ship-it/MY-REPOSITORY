<?php
include_once 'include/admin_header.php';

// Ensure user is logged in and we have an ID or Email to identify them
// Assuming your login script sets $_SESSION['user_id']. 
// If not, we fetch the ID using the email stored in the dashboard session.
if (!isset($_SESSION['user_id']) && isset($_SESSION['email'])) {
    $email_check = $conn->real_escape_string($_SESSION['email']);
    $u_result = $conn->query("SELECT id FROM users WHERE email = '$email_check' LIMIT 1");
    if ($u_result && $u_result->num_rows > 0) {
        $_SESSION['user_id'] = $u_result->fetch_assoc()['id'];
    }
}

$user_id = $_SESSION['user_id'] ?? 0;
$message = '';
$error = '';

// --- 1. HANDLE PROFILE UPDATE ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $phone = $conn->real_escape_string($_POST['phone']);
    // We usually don't allow changing email easily as it might be the login ID, 
    // but here we allow it with sanitization.
    $email = $conn->real_escape_string($_POST['email']);

    // Check if email belongs to another user
    $check_email = $conn->query("SELECT id FROM users WHERE email = '$email' AND id != $user_id");
    if ($check_email && $check_email->num_rows > 0) {
        $error = "This email address is already taken by another user.";
    } else {
        $update_sql = "UPDATE users SET name = '$name', phone = '$phone', email = '$email' WHERE id = $user_id";
        if ($conn->query($update_sql) === TRUE) {
            $message = "Profile details updated successfully.";
            // Update session email if it changed
            $_SESSION['email'] = $email; 
        } else {
            $error = "Error updating profile: " . $conn->error;
        }
    }
}

// --- 2. HANDLE PASSWORD CHANGE ---
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    // Fetch current password hash
    $pass_query = $conn->query("SELECT password_hash FROM users WHERE id = $user_id");
    if ($pass_query && $pass_query->num_rows > 0) {
        $db_pass_hash = $pass_query->fetch_assoc()['password_hash'];

        if (password_verify($current_pass, $db_pass_hash)) {
            if ($new_pass === $confirm_pass) {
                if (strlen($new_pass) >= 6) {
                    $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                    $update_pass_sql = "UPDATE users SET password_hash = '$new_hash' WHERE id = $user_id";
                    
                    if ($conn->query($update_pass_sql) === TRUE) {
                        $message = "Password changed successfully.";
                    } else {
                        $error = "Database error while updating password.";
                    }
                } else {
                    $error = "New password must be at least 6 characters long.";
                }
            } else {
                $error = "New password and Confirm password do not match.";
            }
        } else {
            $error = "The current password you entered is incorrect.";
        }
    } else {
        $error = "User not found.";
    }
}

// --- 3. FETCH CURRENT USER DATA ---
$user_data = null;
if ($user_id > 0) {
    $result = $conn->query("SELECT * FROM users WHERE id = $user_id");
    if ($result && $result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
    }
}
?>

<!-- EMBEDDED CSS -->
<style>
    .profile-card {
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        background: #fff;
        margin-bottom: 20px;
        overflow: hidden;
    }
    .profile-header {
        background-color: #f8f9fa;
        padding: 15px 20px;
        border-bottom: 1px solid #eee;
        font-weight: bold;
        color: #333;
    }
    .profile-body {
        padding: 20px;
    }
    .info-row {
        margin-bottom: 15px;
        border-bottom: 1px solid #f0f0f0;
        padding-bottom: 10px;
    }
    .info-label {
        font-weight: 600;
        color: #666;
    }
    .info-value {
        color: #333;
        font-size: 1.05rem;
    }
    /* Hide edit form initially */
    #edit-profile-form {
        display: none;
    }
</style>

<div class="container-fluid">
    <h1 class="mb-4">My Profile</h1>

    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if ($user_data): ?>
    <div class="row">
        
        <!-- LEFT COLUMN: Profile Info & Edit Form -->
        <div class="col-lg-8">
            <div class="profile-card">
                <div class="profile-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-user-circle me-2"></i> Personal Information</span>
                </div>
                <div class="profile-body">
                    
                    <!-- VIEW MODE (Default) -->
                    <div id="view-profile-info">
                        <div class="row info-row">
                            <div class="col-sm-4 info-label">Full Name</div>
                            <div class="col-sm-8 info-value"><?php echo htmlspecialchars($user_data['name']); ?></div>
                        </div>
                        <div class="row info-row">
                            <div class="col-sm-4 info-label">Email Address</div>
                            <div class="col-sm-8 info-value"><?php echo htmlspecialchars($user_data['email']); ?></div>
                        </div>
                        <div class="row info-row">
                            <div class="col-sm-4 info-label">Phone Number</div>
                            <div class="col-sm-8 info-value"><?php echo htmlspecialchars($user_data['phone'] ?? 'Not Set'); ?></div>
                        </div>
                        <div class="row info-row border-0">
                            <div class="col-sm-4 info-label">Account Role</div>
                            <div class="col-sm-8 info-value">
                                <span class="badge bg-primary"><?php echo ucfirst(htmlspecialchars($user_data['role'])); ?></span>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <button class="btn btn-primary" onclick="toggleEditMode(true)">
                                <i class="fas fa-edit me-2"></i> Edit Profile
                            </button>
                        </div>
                    </div>

                    <!-- EDIT MODE (Hidden by default) -->
                    <div id="edit-profile-form">
                        <form method="POST" action="profile.php">
                            <input type="hidden" name="update_profile" value="1">
                            
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($user_data['name']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="text" class="form-control" name="phone" value="<?php echo htmlspecialchars($user_data['phone']); ?>" placeholder="e.g., 0300-1234567">
                            </div>

                            <div class="mt-4 d-flex gap-2">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save me-2"></i> Save Changes
                                </button>
                                <button type="button" class="btn btn-secondary" onclick="toggleEditMode(false)">
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </div>

                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Change Password -->
        <div class="col-lg-4">
            <div class="profile-card">
                <div class="profile-header bg-warning text-dark">
                    <span><i class="fas fa-key me-2"></i> Change Password</span>
                </div>
                <div class="profile-body">
                    <form method="POST" action="profile.php">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label">Current Password</label>
                            <input type="password" class="form-control" name="current_password" required>
                        </div>
                        
                        <hr class="my-3">

                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" class="form-control" name="new_password" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-dark">Update Password</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
    <?php else: ?>
        <div class="alert alert-danger">User data could not be loaded. Please try logging in again.</div>
    <?php endif; ?>
</div>

<!-- JAVASCRIPT TO TOGGLE FORMS -->
<script>
    function toggleEditMode(showEdit) {
        const viewDiv = document.getElementById('view-profile-info');
        const editDiv = document.getElementById('edit-profile-form');

        if (showEdit) {
            viewDiv.style.display = 'none';
            editDiv.style.display = 'block';
            // Optional: simple animation/fade in could go here
        } else {
            viewDiv.style.display = 'block';
            editDiv.style.display = 'none';
        }
    }
</script>

<?php
include_once 'include/admin_footer.php';
?>