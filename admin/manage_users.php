
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../db_connect.php';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request. Please go back and try again.");
    }

    $user_id = (int)($_POST['user_id'] ?? 0);

    if ($user_id > 0 && isset($_POST['toggle_status'])) {

        $stmt = $conn->prepare("
            UPDATE customers
            SET is_active = NOT is_active
            WHERE id = :id
        ");

        $stmt->execute([':id' => $user_id]);

        header("Location: manage_users.php?message=status");
        exit;
    }

    if ($user_id > 0 && isset($_POST['delete_user'])) {

        $stmt = $conn->prepare("
            DELETE FROM customers
            WHERE id = :id
        ");

        $stmt->execute([':id' => $user_id]);

        header("Location: manage_users.php?message=deleted");
        exit;
    }
}

// Success messages
if (isset($_GET['message'])) {
    if ($_GET['message'] === 'status') {
        $message = "Customer account status updated successfully.";
    } elseif ($_GET['message'] === 'deleted') {
        $message = "Customer account deleted successfully.";
    }
}

// Get registered customers
$stmt = $conn->query("
    SELECT id, full_name, email, created_at, is_active
    FROM customers
    ORDER BY id DESC
");

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_users = count($users);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Users - WAD Travels</title>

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
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }

        .topbar h2 {
            color: #45174b;
            font-size: 20px;
        }

        .admin-name {
            color: #777;
            font-size: 13px;
        }

        .summary {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .summary h3 {
            color: #45174b;
            margin-bottom: 10px;
        }

        .summary p {
            color: #777;
        }

        .message {
            background: #e9f7ef;
            color: #246b40;
            padding: 14px;
            border-radius: 7px;
            margin-bottom: 20px;
        }

        .table-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        th {
            background: #f4edf5;
            color: #45174b;
        }

        .status {
            padding: 6px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }

        .active-status {
            background: #e2f5e9;
            color: #267442;
        }

        .inactive-status {
            background: #fbe5e5;
            color: #a52a2a;
        }

        .actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .actions form {
            margin: 0;
        }

        .btn {
            padding: 8px 11px;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            font-size: 12px;
        }

        .toggle-btn {
            background: #68406e;
        }

        .delete-btn {
            background: #b52b43;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #777;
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
                gap: 10px;
                align-items: flex-start;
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

    <a href="manage_users.php" class="active">👥 &nbsp; Manage Users</a>

    <a href="staff_management.php">♟ &nbsp; Staff Management</a>

    <a href="customer_messages.php">✉ &nbsp; Customer Messages</a>

    <a href="newsletter_subscribers.php">📧 &nbsp; Newsletter Subscriptions</a>

    <div class="logout">
        <a href="logout.php">↪ &nbsp; Logout</a>
    </div>

</div>


<!-- MAIN CONTENT -->

<div class="main-content">

    <div class="topbar">

        <h2>Manage Users</h2>

        <p class="admin-name">
            Admin: <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?>
        </p>

    </div>


    <div class="summary">

        <h3>Registered Customers</h3>

        <p>
            Total registered users: <?php echo $total_users; ?>
        </p>

    </div>


    <?php if ($message !== ''): ?>

        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>

    <?php endif; ?>


    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Registration Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($users) > 0): ?>

                    <?php foreach ($users as $user): ?>

                        <?php
                        $is_active = in_array(
                            $user['is_active'],
                            [true, 1, '1', 't', 'true'],
                            true
                        );
                        ?>

                        <tr>

                            <td>
                                <?php echo (int)$user['id']; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($user['full_name']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($user['email']); ?>
                            </td>

                            <td>
                                <?php
                                echo $user['created_at']
                                    ? date('d M Y', strtotime($user['created_at']))
                                    : 'Not available';
                                ?>
                            </td>

                            <td>

                                <?php if ($is_active): ?>

                                    <span class="status active-status">
                                        Active
                                    </span>

                                <?php else: ?>

                                    <span class="status inactive-status">
                                        Inactive
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <div class="actions">

                                    <!-- ACTIVATE / DEACTIVATE -->

                                    <form method="POST" action="manage_users.php">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                        <input type="hidden"
                                               name="user_id"
                                               value="<?php echo (int)$user['id']; ?>">

                                        <button type="submit"
                                                name="toggle_status"
                                                class="btn toggle-btn">

                                            <?php echo $is_active ? 'Deactivate' : 'Activate'; ?>

                                        </button>

                                    </form>


                                    <!-- DELETE CUSTOMER -->

                                    <form method="POST"
                                          action="manage_users.php"
                                          onsubmit="return confirm('Are you sure you want to delete this customer account?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                        <input type="hidden"
                                               name="user_id"
                                               value="<?php echo (int)$user['id']; ?>">

                                        <button type="submit"
                                                name="delete_user"
                                                class="btn delete-btn">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No registered customers found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
