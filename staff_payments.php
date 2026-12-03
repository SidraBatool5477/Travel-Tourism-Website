
<?php
session_start();

if (!isset($_SESSION['staff_id'])) {
    header("Location: admin/staff_login.php");
    exit;
}

require_once __DIR__ . '/staff_db_connect.php';

// Check View Payments permission
$stmt = $staffConn->query("
    SELECT pg_has_role(
        'wad_staff',
        'wad_view_payments',
        'MEMBER'
    )
");
$canViewPayments = $stmt->fetchColumn();

if (!in_array($canViewPayments, [true, 't', '1', 1], true)) {
    http_response_code(403);
    exit("Access denied. You do not have permission to view payments.");
}

function escape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatDate($value) {
    return $value ? date('d M Y, h:i A', strtotime($value)) : '—';
}

$staffName = $_SESSION['staff_username'] ?? 'Staff';

try {
    // Custom package payment records
    $customStmt = $staffConn->query("
        SELECT
            id,
            name,
            email,
            final_price,
            payment_status,
            payment_method,
            transaction_id,
            payment_receipt,
            payment_submitted_at,
            payment_verified_at,
            payment_rejection_reason,
            payment_rejected_at
        FROM public.custom_bookings
        ORDER BY id DESC
    ");

    $customPayments = $customStmt->fetchAll(PDO::FETCH_ASSOC);

    // Ready-made tour payment records
    $tourStmt = $staffConn->query("
        SELECT
            id,
            tour_id,
            customer_name,
            email,
            final_price,
            payment_status,
            payment_method,
            transaction_id,
            payment_receipt,
            payment_submitted_at,
            payment_verified_at,
            payment_rejection_reason,
            payment_rejected_at
        FROM public.tour_bookings
        ORDER BY id DESC
    ");

    $tourPayments = $tourStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Staff payment page error: " . $e->getMessage());
    http_response_code(500);
    exit("Unable to load payment records. Please check the database permissions.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Payments - WAD Travels</title>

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

        .section {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-top: 25px;
            overflow-x: auto;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        h2 {
            color: #45174b;
            font-size: 20px;
        }

        .section h2 {
            margin-bottom: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1100px;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #eee;
            text-align: left;
            font-size: 13px;
            vertical-align: top;
        }

        th {
            background: #45174b;
            color: white;
        }

        tr:hover {
            background: #faf6fb;
        }

        .status {
            font-weight: bold;
        }

        .receipt {
            color: #45174b;
            font-weight: bold;
        }

        .empty {
            padding: 20px;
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

    <a href="staff_dashboard.php">
        ▦ &nbsp; Dashboard
    </a>

    <a href="staff_bookings.php">
        ▤ &nbsp; View Bookings
    </a>

    <a href="staff_payments.php" class="active">
        💳 &nbsp; View Payments
    </a>

    <a href="staff_verify_payments.php">
        ✔️ &nbsp; Verify Payments
    </a>

    <div class="logout">
        <a href="staff_logout.php">
            ↪ &nbsp; Logout
        </a>
    </div>

</div>

<div class="main-content">

    <div class="topbar">
        <h2>View Payments</h2>

        <p class="staff-name">
            Staff: <?php echo escape($staffName); ?>
        </p>
    </div>

    <div class="section">
        <h2>Custom Package Payments</h2>

        <?php if (count($customPayments) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Final Price</th>
                        <th>Payment Status</th>
                        <th>Payment Method</th>
                        <th>Transaction ID</th>
                        <th>Receipt</th>
                        <th>Submitted At</th>
                        <th>Verified At</th>
                        <th>Rejection Reason</th>
                        <th>Rejected At</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($customPayments as $payment): ?>
                        <tr>
                            <td><?php echo escape($payment['id']); ?></td>
                            <td><?php echo escape($payment['name']); ?></td>
                            <td><?php echo escape($payment['email']); ?></td>
                            <td><?php echo escape($payment['final_price']); ?></td>
                            <td class="status"><?php echo escape($payment['payment_status']); ?></td>
                            <td><?php echo escape($payment['payment_method']); ?></td>
                            <td><?php echo escape($payment['transaction_id']); ?></td>

                            <td>
                                <?php if (!empty($payment['payment_receipt'])): ?>
                                    <a class="receipt"
                                       href="<?php echo escape($payment['payment_receipt']); ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">View Receipt</a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>

                            <td><?php echo escape(formatDate($payment['payment_submitted_at'])); ?></td>
                            <td><?php echo escape(formatDate($payment['payment_verified_at'])); ?></td>
                            <td><?php echo escape($payment['payment_rejection_reason'] ?: '—'); ?></td>
                            <td><?php echo escape(formatDate($payment['payment_rejected_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty">No custom package payment records found.</p>
        <?php endif; ?>
    </div>

    <div class="section">
        <h2>Ready-Made Tour Payments</h2>

        <?php if (count($tourPayments) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tour ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Final Price</th>
                        <th>Payment Status</th>
                        <th>Payment Method</th>
                        <th>Transaction ID</th>
                        <th>Receipt</th>
                        <th>Submitted At</th>
                        <th>Verified At</th>
                        <th>Rejection Reason</th>
                        <th>Rejected At</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($tourPayments as $payment): ?>
                        <tr>
                            <td><?php echo escape($payment['id']); ?></td>
                            <td><?php echo escape($payment['tour_id']); ?></td>
                            <td><?php echo escape($payment['customer_name']); ?></td>
                            <td><?php echo escape($payment['email']); ?></td>
                            <td><?php echo escape($payment['final_price']); ?></td>
                            <td class="status"><?php echo escape($payment['payment_status']); ?></td>
                            <td><?php echo escape($payment['payment_method']); ?></td>
                            <td><?php echo escape($payment['transaction_id']); ?></td>

                            <td>
                                <?php if (!empty($payment['payment_receipt'])): ?>
                                    <a class="receipt"
                                       href="<?php echo escape($payment['payment_receipt']); ?>"
                                       target="_blank"
                                       rel="noopener noreferrer">View Receipt</a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>

                            <td><?php echo escape(formatDate($payment['payment_submitted_at'])); ?></td>
                            <td><?php echo escape(formatDate($payment['payment_verified_at'])); ?></td>
                            <td><?php echo escape($payment['payment_rejection_reason'] ?: '—'); ?></td>
                            <td><?php echo escape(formatDate($payment['payment_rejected_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="empty">No ready-made tour payment records found.</p>
        <?php endif; ?>
    </div>

</div>

</body>
</html>
