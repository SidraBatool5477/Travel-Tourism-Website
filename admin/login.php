
<?php
session_start();

require_once __DIR__ . '/../db_connect.php';

$error = "";

if (isset($_POST['login'])) {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare(
        "SELECT * FROM admin_users WHERE username = :username"
    );

    $stmt->execute([':username' => $username]);

    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password_hash'])) {

        session_regenerate_id(true);

        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];

        header("Location: dashboard.php");
        exit;

    } else {
        $error = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Login</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="login-container">

    <h2>Admin Login</h2>

    <?php if ($error != ""): ?>
        <p style="color:red;text-align:center;">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

    <form action="login.php" method="POST">

        <input type="text" name="username"
        placeholder="Enter Username" required>

        <input type="password" name="password"
        placeholder="Enter Password" required>

        <button type="submit" name="login">
            Login
        </button>

    </form>

</div>

</body>
</html>
