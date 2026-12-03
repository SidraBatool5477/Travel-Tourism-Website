
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../db_connect.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$error = '';

$permissionRoles = [
    'view_bookings' => 'wad_view_bookings',
    'view_payments' => 'wad_view_payments',
    'verify_payments' => 'wad_verify_payments'
];

// Save Staff account and permissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_staff'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $isActive = isset($_POST['is_active']);

    $selectedPermissions = $_POST['permissions'] ?? [];

    if (!is_array($selectedPermissions)) {
        $selectedPermissions = [];
    }

    $selectedPermissions = array_intersect(
        $selectedPermissions,
        array_keys($permissionRoles)
    );

    if ($username === '') {
        $error = "Please enter a Staff username.";
    } elseif (strlen($username) > 100) {
        $error = "Username cannot exceed 100 characters.";
    } else {

        try {
            $stmt = $conn->prepare("
                SELECT id
                FROM staff_accounts
                WHERE id = 1
            ");
            $stmt->execute();

            $existingStaff = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$existingStaff && $password === '') {
                $error = "Please enter a password for the new Staff account.";
            } elseif ($password !== '' && strlen($password) < 8) {
                $error = "Password must contain at least 8 characters.";
            } else {

                $conn->beginTransaction();

                if ($existingStaff) {

                    if ($password !== '') {
                        $passwordHash = password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        );

                        $stmt = $conn->prepare("
                            UPDATE staff_accounts
                            SET username = :username,
                                password_hash = :password_hash,
                                is_active = :is_active,
                                updated_at = CURRENT_TIMESTAMP
                            WHERE id = 1
                        ");

                        $stmt->execute([
                            ':username' => $username,
                            ':password_hash' => $passwordHash,
                            ':is_active' => $isActive
                        ]);

                    } else {

                        $stmt = $conn->prepare("
                            UPDATE staff_accounts
                            SET username = :username,
                                is_active = :is_active,
                                updated_at = CURRENT_TIMESTAMP
                            WHERE id = 1
                        ");

                        $stmt->execute([
                            ':username' => $username,
                            ':is_active' => $isActive
                        ]);
                    }

                } else {

                    $passwordHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $stmt = $conn->prepare("
                        INSERT INTO staff_accounts
                            (id, username, password_hash, is_active)
                        VALUES
                            (1, :username, :password_hash, :is_active)
                    ");

                    $stmt->execute([
                        ':username' => $username,
                        ':password_hash' => $passwordHash,
                        ':is_active' => $isActive
                    ]);
                }

                // Apply PostgreSQL role permissions
                foreach ($permissionRoles as $key => $role) {

                    if (in_array($key, $selectedPermissions, true)) {
                        $conn->exec(
                            "GRANT $role TO wad_staff"
                        );
                    } else {
                        $conn->exec(
                            "REVOKE $role FROM wad_staff"
                        );
                    }
                }

                $conn->commit();

                $_SESSION['staff_notice'] =
                    "Staff account and permissions saved successfully.";

                header("Location: staff_management.php");
                exit;
            }

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log($e->getMessage());
            $error = "Unable to save Staff account. Please check the database configuration.";
        }
    }
}

// Load existing Staff account
$stmt = $conn->query("
    SELECT id, username, is_active
    FROM staff_accounts
    WHERE id = 1
");

$staff = $stmt->fetch(PDO::FETCH_ASSOC);

// Load current PostgreSQL permissions
$permissions = [];

foreach ($permissionRoles as $key => $role) {

    $stmt = $conn->query("
        SELECT pg_has_role(
            'wad_staff',
            '$role',
            'MEMBER'
        )
    ");

    $value = $stmt->fetchColumn();

    $permissions[$key] = in_array(
        $value,
        [true, 1, '1', 't', 'true'],
        true
    );
}

$message = $_SESSION['staff_notice'] ?? '';
unset($_SESSION['staff_notice']);

function escape($value) {
    return htmlspecialchars(
        (string)($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Management - WAD Travels</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f7f4f8;
            color: #333;
        }

        /* ADMIN SIDEBAR */

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #45174b;
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            padding: 25px 15px;
            overflow-y: auto;
        }

        .logo {
            text-align: center;
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .sidebar-subtitle {
            text-align: center;
            color: #d7bfd9;
            font-size: 11px;
            margin-bottom: 22px;
        }

        .sidebar h4 {
            color: #c9a9cc;
            font-size: 10px;
            margin: 12px 10px 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 10px 11px;
            border-radius: 7px;
            margin-bottom: 4px;
            font-size: 12px;
            transition: 0.3s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #6b3970;
        }

        .logout {
            margin-top: 20px;
        }

        .logout a {
            background: #6b3970;
            text-align: center;
        }

        /* MAIN CONTENT */

        .main-content {
            margin-left: 250px;
            padding: 30px 35px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: white;
            padding: 18px 22px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .topbar h2 {
            color: #45174b;
            font-size: 20px;
        }

        .admin-name {
            color: #777;
            font-size: 13px;
        }

        .content-box {
            background: white;
            padding: 28px;
            border-radius: 11px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            max-width: 850px;
        }

        .content-box h3 {
            color: #45174b;
            margin-bottom: 20px;
        }

        .info {
            background: #f5edf6;
            padding: 15px;
            border-radius: 7px;
            line-height: 1.6;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #45174b;
        }

        .form-group input[type="text"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }

        .help-text {
            color: #777;
            font-size: 12px;
            margin-top: 6px;
        }

        .permissions {
            border: 1px solid #e5d9e7;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 22px;
        }

        .permissions h3 {
            margin-bottom: 16px;
        }

        .permission-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 0;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        .permission-item:last-child {
            border-bottom: none;
        }

        .permission-item input {
            width: 17px;
            height: 17px;
            accent-color: #812855;
        }

        .status-option {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .status-option input {
            width: 17px;
            height: 17px;
            accent-color: #812855;
        }

        .save-btn {
            background: #45174b;
            color: white;
            border: none;
            padding: 13px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }

        .save-btn:hover {
            background: #351039;
        }

        .notice {
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .success {
            background: #e8f5e9;
            color: #27632c;
        }

        .error {
            background: #fdeaea;
            color: #a12626;
        }

        /* RESPONSIVE */

        @media (max-width: 800px) {
            .sidebar {
                width: 190px;
            }

            .main-content {
                margin-left: 190px;
                padding: 20px;
            }
        }

        @media (max-width: 550px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 15px;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }

    </style>

</head>

<body>

<!-- ADMIN SIDEBAR -->

<div class="sidebar">

    <div class="logo">WAD Travels</div>

    <p class="sidebar-subtitle">Administration Panel</p>

    <h4>Main Menu</h4>

    <a href="dashboard.php">▦ &nbsp; Dashboard</a>

    <a href="manage_tours.php">✈ &nbsp; Manage Tours</a>

    <a href="manage_bookings.php">▤ &nbsp; Manage Bookings</a>

    <a href="manage_users.php">👥 &nbsp; Manage Users</a>

    <a href="staff_management.php" class="active">♟ &nbsp; Staff Management</a>

    <a href="customer_messages.php">✉ &nbsp; Customer Messages</a>

    <a href="newsletter_subscribers.php">📧 &nbsp; Newsletter Subscriptions</a>

    <div class="logout">
        <a href="logout.php">↪ &nbsp; Logout</a>
    </div>

</div>


<!-- MAIN CONTENT -->

<div class="main-content">

    <div class="topbar">

        <h2>Staff Management</h2>

        <p class="admin-name">
            Admin: <?php echo escape($_SESSION['admin_username'] ?? 'Admin'); ?>
        </p>

    </div>


    <div class="content-box">

        <h3>Shared Staff Account</h3>

        <div class="info">
            Only one Staff account is available. You can share its
            login details with your staff members. All staff members
            will use the same username and password.
        </div>


        <?php if ($message): ?>

            <div class="notice success">
                <?php echo escape($message); ?>
            </div>

        <?php endif; ?>


        <?php if ($error): ?>

            <div class="notice error">
                <?php echo escape($error); ?>
            </div>

        <?php endif; ?>


        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo escape($_SESSION['csrf_token']); ?>"
            >


            <div class="form-group">

                <label for="username">Staff Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    maxlength="100"
                    required
                    value="<?php echo escape($staff['username'] ?? ''); ?>"
                    placeholder="Enter Staff username"
                >

            </div>


            <div class="form-group">

                <label for="password">Staff Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    placeholder="<?php echo $staff ? 'Leave blank to keep current password' : 'Enter Staff password'; ?>"
                    <?php echo $staff ? '' : 'required'; ?>
                >

                <p class="help-text">
                    Minimum 8 characters. Leave blank when updating
                    the account if you do not want to change its password.
                </p>

            </div>


            <!-- STAFF PERMISSIONS -->

            <div class="permissions">

                <h3>Staff Permissions</h3>

                <label class="permission-item">

                    <input
                        type="checkbox"
                        name="permissions[]"
                        value="view_bookings"
                        <?php echo $permissions['view_bookings'] ? 'checked' : ''; ?>
                    >

                    View Bookings

                </label>


                <label class="permission-item">

                    <input
                        type="checkbox"
                        name="permissions[]"
                        value="view_payments"
                        <?php echo $permissions['view_payments'] ? 'checked' : ''; ?>
                    >

                    View Payments

                </label>


                <label class="permission-item">

                    <input
                        type="checkbox"
                        name="permissions[]"
                        value="verify_payments"
                        <?php echo $permissions['verify_payments'] ? 'checked' : ''; ?>
                    >

                    Verify Payments

                </label>

            </div>


            <!-- STAFF ACCOUNT STATUS -->

            <label class="status-option">

                <input
                    type="checkbox"
                    name="is_active"
                    <?php echo (!$staff || $staff['is_active']) ? 'checked' : ''; ?>
                >

                Staff Account Active

            </label>


            <button type="submit" name="save_staff" class="save-btn">
                Save Staff Account
            </button>

        </form>

    </div>

</div>

</body>
</html>
