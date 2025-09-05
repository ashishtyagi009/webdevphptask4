<?php
session_start();
require 'db.php';
require 'validation.php';
require 'csrf.php';

$error = "";
$success = "";
$formType = isset($_GET['form']) && $_GET['form'] === "register" ? "register" : "login";

csrf_verify();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if ($_POST['action'] == "register") {
        // Registration
        [$okUser, $username] = validate_username($_POST['username'] ?? '');
        [$okPass, $password] = validate_password($_POST['password'] ?? '');

        if (!$okUser || !$okPass) {
            $error = "Invalid input!";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // Default role = user
            $role = "user";

            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $username, $hashedPassword, $role);

            if ($stmt->execute()) {
                $success = "Registration successful! You can now login.";
                header("Location: index.php?form=login");
                exit();
            } else {
                $error = "Username already exists!";
            }
            $stmt->close();
        }
    } elseif ($_POST['action'] == "login") {
        // Login
        $username = trim($_POST['username']);
        $password = $_POST['password'] ?? '';

        $stmt = $conn->prepare("SELECT id, password, role FROM users WHERE username=?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows == 1) {
            $stmt->bind_result($id, $hashedPassword, $role);
            $stmt->fetch();

            if (password_verify($password, $hashedPassword)) {
                $_SESSION['user_id'] = $id;
                $_SESSION['username'] = $username;
                $_SESSION['role'] = $role;

                // Redirect based on role
                if ($role === "admin") {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit();
            } else {
                $error = "Invalid password!";
            }
        } else {
            $error = "User not found!";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo ucfirst($formType); ?> - Blog</title>
    <link rel="stylesheet" href="style.css">
    <script src="validate.js" defer></script>
</head>
<body>
<div class="header"><h1>OpenPages</h1></div>
<main>
<div class="form-container">
    <h2><?php echo ucfirst($formType); ?></h2>
    <?php if ($error) echo "<p class='error'>$error</p>"; ?>
    <?php if ($success) echo "<p class='success'>$success</p>"; ?>

    <form method="POST" action="index.php?form=<?php echo $formType; ?>" data-validate="true" novalidate>
        <?php echo csrf_field(); ?>
        <input type="text" name="username" placeholder="Username" required minlength="3" maxlength="50" data-type="username" data-error><br>
        <input type="password" name="password" placeholder="Password" required minlength="8" data-type="password" data-error><br>

        <input type="hidden" name="action" value="<?php echo $formType; ?>">
        <button type="submit"><?php echo ucfirst($formType); ?></button>
    </form>

    <p>
        <?php if ($formType == "login"): ?>
            Don’t have an account? <a href="index.php?form=register">Register</a>
        <?php else: ?>
            Already have an account? <a href="index.php?form=login">Login</a>
        <?php endif; ?>
    </p>
</div>
</main>
<div class="footer"><p>&copy; <?php echo date("Y"); ?> My Blog. All rights reserved.</p></div>
</body>
</html>
