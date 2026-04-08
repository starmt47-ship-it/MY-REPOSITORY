<?php
include_once 'include/header.php';

// --- PHP Logic for Signup (Buyer Registration) ---
$signup_message = '';
$signup_error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $phone = $conn->real_escape_string($_POST['phone']);

    // Input validation (basic)
    if (empty($name) || empty($email) || empty($password)) {
        $signup_error = "Please fill all required fields.";
    } else {
        // Check if user already exists
        $check_sql = "SELECT id FROM users WHERE email = '$email'";
        $check_result = $conn->query($check_sql);

        if ($check_result->num_rows > 0) {
            $signup_error = "This email is already registered.";
        } else {
            // Hash the password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'buyer'; 

            // Insert new user
            $insert_sql = "INSERT INTO users (name, email, password_hash, phone, role) 
                           VALUES ('$name', '$email', '$password_hash', '$phone', '$role')";

            if ($conn->query($insert_sql) === TRUE) {
                $signup_message = "Registration successful! You can now log in.";
                // Optional: Redirect to login page after success
                // header("Location: login.php"); exit();
            } else {
                $signup_error = "Error during registration.";
            }
        }
    }
}
?>

<!-- EMBEDDED CSS FOR SIGNUP PAGE -->
<style>
    .signup-container {
        max-width: 500px;
        margin: 30px auto;
        padding: 30px;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    }
</style>

<div class="signup-container">
    <h3 class="text-center mb-4 text-primary">Sign up (Buyer Registration)</h3>
    
    <?php if ($signup_message): ?>
        <div class="alert alert-success"><?php echo $signup_message; ?></div>
    <?php endif; ?>
    <?php if ($signup_error): ?>
        <div class="alert alert-danger"><?php echo $signup_error; ?></div>
    <?php endif; ?>

    <form method="POST" action="signup.php">
        <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>
        <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
        <div class="mb-3">
            <label for="phone" class="form-label">Phone Number</label>
            <input type="text" class="form-control" id="phone" name="phone">
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        
        <button type="submit" class="btn btn-success w-100 mt-3">Register Account</button>
        <p class="text-center mt-3">
            Already have an account? <a href="login.php" class="text-decoration-none">Log in</a>
        </p>
    </form>
</div>

<?php
include_once 'include/footer.php';
?>