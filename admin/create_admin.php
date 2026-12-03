
<?php
require_once __DIR__ . '/../db_connect.php';

$message = "";
$success = false;

// Check whether an admin already exists
$stmt = $conn->query("SELECT COUNT(*) FROM admin_users");
$adminCount = (int)$stmt->fetchColumn();

if (isset($_POST['create']) && $adminCount === 0) {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (strlen($password) < 8) {
        $message = "Password must contain at least 8 characters.";
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            $sql = "INSERT INTO admin_users (username, password_hash)
                    VALUES (:username, :password_hash)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':username' => $username,
                ':password_hash' => $hashedPassword
            ]);

            $message = "Admin account created successfully!";
            $success = true;
            $adminCount = 1;

        } catch (PDOException $e) {
            $message = "Username already exists. Try another username.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Create Admin Account</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #efe8f0, #f9f4f7);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .container {
            width: 400px;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.12);
        }

        h2 {
            text-align: center;
            color: #45174b;
            margin-bottom: 10px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            font-size: 14px;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #ccc;
            border-radius: 6px;
            outline: none;
        }

        input:focus {
            border-color: #4b174a;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #45174b;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover {
            background: #371034;
        }

        .message {
            text-align: center;
            margin-bottom: 15px;
            font-size: 14px;
            color: #174b3a;
        }

        .error {
            color: #c0392b;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Create Admin Account</h2>

    <p class="subtitle">WAD Travels | Administration Panel</p>

    <?php if ($message != ""): ?>
        <p class="message <?php echo $success ? '' : 'error'; ?>">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <?php if ($adminCount === 0): ?>
    <form method="POST">

        <label>Admin Username</label>
        <input type="text" name="username"
               placeholder="Enter username" required>

        <label>Admin Password</label>
        <input type="password" name="password"
               placeholder="Enter password"
               minlength="8" required>

        <button type="submit" name="create">
            Create Admin Account
        </button>

    </form>
    <?php else: ?>

        <p class="message">
            An admin account already exists.
            Admin registration is closed.
        </p>

    <?php endif; ?>

</div>

</body>
</html>
