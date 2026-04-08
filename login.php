<?php
include_once 'include/header.php';

// --- PHP Logic for Login ---
$login_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];

    // 1. Check if user exists
    $sql = "SELECT id, email, password_hash, role FROM users WHERE email = '$email'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows == 1) {
        $user = $result->fetch_assoc();

        // 2. Verify password (assuming password_hash stores hashed password)
        if (password_verify($password, $user['password_hash'])) {
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            
            // Determine role and redirect
            if ($user['role'] == 'admin') {
                $_SESSION['is_admin'] = true;
                header("Location: admin/dashboard.php");
                exit();
            } else {
                $_SESSION['is_admin'] = false;
                header("Location: buyer/dashboard.php");
                exit();
            }

        } else {
            $login_error = "Invalid email or password.";
        }
    } else {
        $login_error = "Invalid email or password.";
    }
}
?>

<!-- EMBEDDED CSS FOR LOGIN PAGE -->
<style>
    .login-container {
        max-width: 450px;
        margin: 50px auto;
        padding: 30px;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.25rem rgba(0, 123, 255, 0.25);
    }
</style>

<div class="login-container">
    <h3 class="text-center mb-4 text-primary">LOG IN to PartsLo.pk</h3>
    
    <?php if ($login_error): ?>
        <div class="alert alert-danger"><?php echo $login_error; ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input type="email" class="form-control" id="email" name="email" autofocus required>
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        
        <button type="submit" class="btn btn-primary w-100 mt-3">Login</button>
        <p class="text-center mt-3">
            New user? <a href="signup.php" class="text-decoration-none">Sign up here</a>
        </p>
    </form>
</div>

<?php
include_once 'include/footer.php';
?>