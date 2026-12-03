
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../db_connect.php';

// Create CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Delete a customer message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_message'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $id = (int) $_POST['message_id'];

    $stmt = $conn->prepare("DELETE FROM customer_messages WHERE id = :id");
    $stmt->execute([':id' => $id]);

    $_SESSION['message_notice'] = "Customer message deleted successfully.";

    header("Location: customer_messages.php");
    exit;
}

// Get notification
$notice = $_SESSION['message_notice'] ?? '';
unset($_SESSION['message_notice']);

// Fetch all customer messages
$stmt = $conn->query("
    SELECT * FROM customer_messages
    ORDER BY created_at DESC
");

$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

    <title>Customer Messages - WAD Travels</title>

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

        .content-box {
            background: white;
            padding: 25px;
            border-radius: 11px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .content-box h3 {
            color: #45174b;
            margin-bottom: 20px;
        }

        .notice {
            background: #e8f5e9;
            color: #27632c;
            padding: 13px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 14px 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 13px;
            vertical-align: top;
        }

        th {
            background: #f1e8f2;
            color: #45174b;
        }

        td.message-text {
            min-width: 220px;
            max-width: 350px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .delete-btn {
            background: #b83245;
            color: white;
            border: none;
            padding: 9px 13px;
            border-radius: 5px;
            cursor: pointer;
        }

        .delete-btn:hover {
            background: #922536;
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

    <a href="manage_users.php">👥 &nbsp; Manage Users</a>

    <a href="staff_management.php">♟ &nbsp; Staff Management</a>

    <a href="customer_messages.php" class="active">✉ &nbsp; Customer Messages</a>

    <a href="newsletter_subscribers.php">📧 &nbsp; Newsletter Subscriptions</a>

    <div class="logout">
        <a href="logout.php">↪ &nbsp; Logout</a>
    </div>

</div>


<!-- MAIN CONTENT -->

<div class="main-content">

    <div class="topbar">

        <h2>Customer Messages</h2>

        <p class="admin-name">
            Admin: <?php echo escape($_SESSION['admin_username'] ?? 'Admin'); ?>
        </p>

    </div>


    <div class="content-box">

        <h3>Messages Received (<?php echo count($messages); ?>)</h3>


        <?php if ($notice): ?>

            <div class="notice">
                <?php echo escape($notice); ?>
            </div>

        <?php endif; ?>


        <?php if (count($messages) > 0): ?>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Subject</th>
                            <th>Message</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($messages as $message): ?>

                        <tr>

                            <td>
                                <?php echo (int)$message['id']; ?>
                            </td>

                            <td>
                                <?php echo escape($message['name']); ?>
                            </td>

                            <td>
                                <?php echo escape($message['email']); ?>
                            </td>

                            <td>
                                <?php echo escape(ucfirst($message['subject'])); ?>
                            </td>

                            <td class="message-text">
                                <?php echo nl2br(escape($message['message'])); ?>
                            </td>

                            <td>
                                <?php echo escape($message['created_at']); ?>
                            </td>

                            <td>

                                <form
                                    method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this message?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo escape($_SESSION['csrf_token']); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="message_id"
                                        value="<?php echo (int)$message['id']; ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="delete_message"
                                        class="delete-btn"
                                    >
                                        Delete
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">
                No customer messages found.
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
