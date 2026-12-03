
<?php
session_start();

if (!isset($_SESSION['staff_id'])) {
    header("Location: admin/staff_login.php");
    exit;
}

require_once __DIR__ . '/staff_db_connect.php';

// Check View Bookings permission
$permissionStmt = $staffConn->query("
    SELECT pg_has_role(
        'wad_staff',
        'wad_view_bookings',
        'MEMBER'
    )
");

$hasPermission = $permissionStmt->fetchColumn();

if (!in_array($hasPermission, [true, 't', '1', 1], true)) {
    http_response_code(403);
    exit("Access Denied: You do not have permission to view bookings.");
}

$staffName = $_SESSION['staff_username'] ?? 'Staff';

try {

    // Fetch custom bookings without payment information
    $customStmt = $staffConn->query("
        SELECT
            id,
            name,
            email,
            destination,
            trip_type,
            duration,
            travelers,
            budget,
            travel_date,
            preferences,
            created_at,
            status,
            phone
        FROM custom_bookings
        ORDER BY created_at DESC
    ");

    $customBookings = $customStmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch tour bookings without payment information
    $tourStmt = $staffConn->query("
        SELECT
            id,
            tour_id,
            customer_name,
            email,
            travelers,
            travel_date,
            created_at,
            status,
            phone
        FROM tour_bookings
        ORDER BY created_at DESC
    ");

    $tourBookings = $tourStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Staff booking retrieval failed: " . $e->getMessage());
    exit("Unable to load bookings. Please try again.");
}

function escape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatDate($value) {
    return $value ? date('d M Y', strtotime($value)) : '-';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>View Bookings - WAD Travels</title>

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

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #45174b;
            position: fixed;
            left: 0;
            top: 0;
            padding: 25px 15px;
            color: white;
        }

        .logo {
            text-align: center;
            font-size: 21px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #d7bfd9;
            font-size: 12px;
            margin-bottom: 35px;
        }

        .sidebar h4 {
            color: #c9a9cc;
            font-size: 11px;
            margin: 15px 10px;
            text-transform: uppercase;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 7px;
            font-size: 13px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #6b3970;
        }

        .logout {
            position: absolute;
            bottom: 25px;
            left: 15px;
            right: 15px;
        }

        .logout a {
            background: #6b3970;
            text-align: center;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px 35px;
        }

        .topbar {
            background: white;
            padding: 18px 22px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .topbar h2 {
            color: #45174b;
            font-size: 20px;
        }

        .staff-name {
            color: #777;
            font-size: 13px;
        }

        .section-title {
            color: #45174b;
            font-size: 20px;
            margin: 25px 0 15px;
        }

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            overflow-x: auto;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            background: #45174b;
            color: white;
            padding: 13px;
            text-align: left;
            font-size: 12px;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            font-size: 12px;
            color: #555;
        }

        tr:hover td {
            background: #faf6fb;
        }

        .status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 5px;
            background: #f1e5f3;
            color: #45174b;
            font-size: 11px;
            font-weight: bold;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #777;
        }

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

            .logout {
                position: static;
                margin-top: 20px;
            }

            .main-content {
                margin-left: 0;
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

<div class="sidebar">

    <div class="logo">WAD Travels</div>
    <p class="subtitle">Staff Panel</p>

    <h4>Main Menu</h4>

    <a href="staff_dashboard.php">▦ &nbsp; Dashboard</a>

    <a href="staff_bookings.php" class="active">
        ▤ &nbsp; View Bookings
    </a>

    <a href="staff_payments.php">
        💳 &nbsp; View Payments
    </a>

    <a href="staff_verify_payments.php">
        ✔️ &nbsp; Verify Payments
    </a>

    <div class="logout">
        <a href="staff_logout.php">↪ &nbsp; Logout</a>
    </div>

</div>


<div class="main-content">

    <div class="topbar">

        <h2>View Bookings</h2>

        <p class="staff-name">
            Staff: <?php echo escape($staffName); ?>
        </p>

    </div>


    <!-- Custom Bookings -->

    <h2 class="section-title">Custom Package Bookings</h2>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Destination</th>
                    <th>Trip Type</th>
                    <th>Duration</th>
                    <th>Travelers</th>
                    <th>Budget</th>
                    <th>Travel Date</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($customBookings) > 0): ?>

                    <?php foreach ($customBookings as $booking): ?>

                        <tr>
                            <td><?php echo escape($booking['id']); ?></td>

                            <td><?php echo escape($booking['name']); ?></td>

                            <td><?php echo escape($booking['email']); ?></td>

                            <td><?php echo escape($booking['phone']); ?></td>

                            <td><?php echo escape($booking['destination']); ?></td>

                            <td><?php echo escape($booking['trip_type']); ?></td>

                            <td><?php echo escape($booking['duration']); ?></td>

                            <td><?php echo escape($booking['travelers']); ?></td>

                            <td><?php echo escape($booking['budget']); ?></td>

                            <td><?php echo escape(formatDate($booking['travel_date'])); ?></td>

                            <td>
                                <span class="status">
                                    <?php echo escape($booking['status']); ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="11" class="empty">
                            No custom bookings found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>


    <!-- Tour Bookings -->

    <h2 class="section-title">Ready-Made Tour Bookings</h2>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tour ID</th>
                    <th>Customer Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Travelers</th>
                    <th>Travel Date</th>
                    <th>Booking Date</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (count($tourBookings) > 0): ?>

                    <?php foreach ($tourBookings as $booking): ?>

                        <tr>
                            <td><?php echo escape($booking['id']); ?></td>

                            <td><?php echo escape($booking['tour_id']); ?></td>

                            <td><?php echo escape($booking['customer_name']); ?></td>

                            <td><?php echo escape($booking['email']); ?></td>

                            <td><?php echo escape($booking['phone']); ?></td>

                            <td><?php echo escape($booking['travelers']); ?></td>

                            <td><?php echo escape(formatDate($booking['travel_date'])); ?></td>

                            <td><?php echo escape(formatDate($booking['created_at'])); ?></td>

                            <td>
                                <span class="status">
                                    <?php echo escape($booking['status']); ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            No tour bookings found.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

</body>
</html>
