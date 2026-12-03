
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../db_connect.php';

try {
    $stmt = $conn->query("
        SELECT id, email, subscribed_at
        FROM newsletter_subscribers
        ORDER BY subscribed_at DESC
    ");

    $subscribers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalSubscribers = count($subscribers);

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Unable to load newsletter subscribers. Please try again later.");
}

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

    <title>Newsletter Subscriptions - WAD Travels</title>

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

        /* SUMMARY CARD */

        .summary-card {
            background: white;
            padding: 25px;
            border-radius: 11px;
            border-left: 5px solid #812855;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            margin-bottom: 25px;
        }

        .summary-card h3 {
            color: #777;
            font-size: 15px;
            margin-bottom: 12px;
        }

        .summary-card p {
            color: #892289;
            font-size: 32px;
            font-weight: bold;
        }

        /* SUBSCRIBER TABLE */

        .table-section {
            background: white;
            padding: 25px;
            border-radius: 11px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .table-section h3 {
            color: #45174b;
            font-size: 20px;
            margin-bottom: 20px;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 550px;
        }

        th {
            background: #45174b;
            color: white;
            padding: 15px;
            text-align: left;
            font-size: 14px;
        }

        td {
            padding: 15px;
            border-bottom: 1px solid #eee7ef;
            font-size: 14px;
        }

        tr:hover td {
            background: #fff8fc;
        }

        .empty-message {
            text-align: center;
            background: #fff5fa;
            padding: 30px;
            border-radius: 8px;
            color: #95658e;
        }

        .back-btn {
            display: inline-block;
            margin-top: 25px;
            background: #45174b;
            color: white;
            text-decoration: none;
            padding: 11px 20px;
            border-radius: 6px;
            font-size: 14px;
        }

        .back-btn:hover {
            background: #371034;
            color: white;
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

    <a href="customer_messages.php">✉ &nbsp; Customer Messages</a>

    <a href="newsletter_subscribers.php" class="active">
        📧 &nbsp; Newsletter Subscriptions
    </a>

    <div class="logout">
        <a href="logout.php">↪ &nbsp; Logout</a>
    </div>

</div>


<!-- MAIN CONTENT -->

<div class="main-content">

    <div class="topbar">

        <h2>Newsletter Subscriptions</h2>

        <p class="admin-name">
            Admin: <?php echo escape($_SESSION['admin_username'] ?? 'Admin'); ?>
        </p>

    </div>


    <!-- TOTAL SUBSCRIBERS -->

    <div class="summary-card">

        <h3>Total Newsletter Subscribers</h3>

        <p><?php echo $totalSubscribers; ?></p>

    </div>


    <!-- SUBSCRIBER LIST -->

    <div class="table-section">

        <h3>Subscriber List</h3>

        <?php if ($totalSubscribers > 0): ?>

            <div class="table-responsive">

                <table>

                    <thead>
                        <tr>
                            <th>Subscriber ID</th>
                            <th>Email Address</th>
                            <th>Subscription Date</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($subscribers as $subscriber): ?>

                            <tr>

                                <td>
                                    #<?php echo escape($subscriber['id']); ?>
                                </td>

                                <td>
                                    <?php echo escape($subscriber['email']); ?>
                                </td>

                                <td>

                                    <?php
                                    echo !empty($subscriber['subscribed_at'])
                                        ? date(
                                            'd M Y, h:i A',
                                            strtotime($subscriber['subscribed_at'])
                                        )
                                        : 'Not available';
                                    ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty-message">
                No newsletter subscribers found yet.
            </div>

        <?php endif; ?>

    </div>


    <a href="dashboard.php" class="back-btn">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>
