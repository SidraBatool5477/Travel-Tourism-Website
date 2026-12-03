
<?php
session_start();

require_once __DIR__ . '/../db_connect.php';

$error = '';

if (empty($_SESSION['staff_login_token'])) {
    $_SESSION['staff_login_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['staff_login_token'], $_POST['csrf_token'])
    ) {
        $error = "Invalid request. Please try again.";
    } else {

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = "Please enter your username and password.";
        } else {

            try {
                $stmt = $conn->prepare("
                    SELECT
                        id,
                        username,
                        password_hash,
                        CASE WHEN is_active THEN 1 ELSE 0 END AS is_active
                    FROM staff_accounts
                    WHERE username = :username
                    LIMIT 1
                ");

                $stmt->execute([
                    ':username' => $username
                ]);

                $staff = $stmt->fetch(PDO::FETCH_ASSOC);

                if (
                    $staff &&
                    (int)$staff['is_active'] === 1 &&
                    password_verify($password, $staff['password_hash'])
                ) {
                    session_regenerate_id(true);

                    $_SESSION['staff_id'] = $staff['id'];
                    $_SESSION['staff_username'] = $staff['username'];

                    unset($_SESSION['staff_login_token']);

                    header("Location: ../staff_dashboard.php");
                    exit;

                } else {
                    $error = "Invalid username or password, or the account is inactive.";
                }

            } catch (PDOException $e) {
                $error = "Unable to process login. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Login - WAD Travels</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f7f4f8;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .login-container {
            width: 380px;
            max-width: 90%;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
        }

        h2 {
            text-align: center;
            color: #45174b;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            font-size: 13px;
            margin-bottom: 25px;
        }

        label {
            display: block;
            color: #45174b;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 7px;
        }

        input {
            width: 100%;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        input:focus {
            outline: none;
            border-color: #812855;
        }

        button {
            width: 100%;
            padding: 12px;
            background: #45174b;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
        }

        button:hover {
            background: #6b3970;
        }

        .error {
            background: #ffe8e8;
            color: #b00020;
            padding: 10px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 18px;
            text-align: center;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #812855;
            text-decoration: none;
            font-size: 13px;
        }
    </style>
</head>

<body>

<div class="login-container">

    <h2>WAD Travels</h2>
    <p class="subtitle">Staff Login</p>

    <?php if ($error !== ''): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION['staff_login_token']); ?>"
        >

        <label for="username">Username</label>
        <input
            type="text"
            id="username"
            name="username"
            required
        >

        <label for="password">Password</label>
        <input
            type="password"
            id="password"
            name="password"
            required
        >

        <button type="submit">Login</button>

    </form>

    <a href="index.php" class="back-link">Back to Login Options</a>

</div>

</body>
</html>
