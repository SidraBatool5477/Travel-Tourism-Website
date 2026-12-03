
<?php
session_start();

if (!isset($_SESSION['staff_id'])) {
    header("Location: admin/staff_login.php");
    exit;
}

require_once __DIR__ . '/staff_db_connect.php';

// Check Verify Payments permission
$stmt = $staffConn->query("
    SELECT pg_has_role(
        'wad_staff',
        'wad_verify_payments',
        'MEMBER'
    )
");

$canVerifyPayments = $stmt->fetchColumn();

if (!in_array($canVerifyPayments, [true, 't', '1', 1], true)) {
    http_response_code(403);
    exit("Access denied. You do not have permission to verify payments.");
}

// CSRF protection
if (empty($_SESSION['staff_csrf_token'])) {
    $_SESSION['staff_csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$staffName = $_SESSION['staff_username'] ?? 'Staff';

if (isset($_GET['result']) && $_GET['result'] === 'verified') {
    $message = "Payment verified successfully!";
}

function escape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatDate($value) {
    return $value ? date('d M Y, h:i A', strtotime($value)) : '—';
}

// Verify payment
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['verify_payment'])) {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['staff_csrf_token'], $_POST['csrf_token'])
    ) {
        http_response_code(403);
        exit("Invalid security token.");
    }

    $bookingType = $_POST['booking_type'] ?? '';
    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

    if (!in_array($bookingType, ['custom', 'tour'], true) || !$bookingId) {
        $message = "Invalid payment record.";
    } else {
        try {
            $verifyStmt = $staffConn->prepare("
                SELECT public.wad_verify_payment(:booking_type, :booking_id)
            ");

            $verifyStmt->execute([
                ':booking_type' => $bookingType,
                ':booking_id' => $bookingId
            ]);

            header("Location: staff_verify_payments.php?result=verified");
            exit;

        } catch (PDOException $e) {
            error_log("Staff payment verification error: " . $e->getMessage());
            $message = "Payment could not be verified. It may no longer be eligible.";
        }
    }
}

// Check other Staff permissions
$permissionStmt = $staffConn->query("
    SELECT
        pg_has_role('wad_staff', 'wad_view_bookings', 'MEMBER') AS view_bookings,
        pg_has_role('wad_staff', 'wad_view_payments', 'MEMBER') AS view_payments
");

$permissions = $permissionStmt->fetch(PDO::FETCH_ASSOC);

// Load eligible custom package payments
$customStmt = $staffConn->query("
    SELECT
        id, name, email, final_price,
        payment_status, payment_method,
        transaction_id, payment_receipt,
        payment_submitted_at
    FROM public.custom_bookings
    WHERE status = 'Approved'
      AND payment_status = 'Submitted'
    ORDER BY payment_submitted_at DESC
");

$customPayments = $customStmt->fetchAll(PDO::FETCH_ASSOC);

// Load eligible ready-made tour payments
$tourStmt = $staffConn->query("
    SELECT
        id, tour_id, customer_name, email,
        final_price, payment_status, payment_method,
        transaction_id, payment_receipt,
        payment_submitted_at
    FROM public.tour_bookings
    WHERE status = 'Approved'
      AND payment_status = 'Submitted'
    ORDER BY payment_submitted_at DESC
");

$tourPayments = $tourStmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verify Payments - WAD Travels</title>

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

        .section h2 {
            color: #45174b;
            font-size: 20px;
            margin-bottom: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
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

        .verify-btn {
            background: #45174b;
            color: white;
            border: none;
            padding: 9px 13px;
            border-radius: 5px;
            cursor: pointer;
        }

        .verify-btn:hover {
            background: #69306f;
        }

        .receipt {
            color: #45174b;
            font-weight: bold;
        }

        .message {
            background: #eee4f0;
            color: #45174b;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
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

    <a href="staff_payments.php">
        💳 &nbsp; View Payments
    </a>

    <a href="staff_verify_payments.php" class="active">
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
        <h2>Verify Payments</h2>

        <p class="staff-name">
            Staff: <?php echo escape($staffName); ?>
        </p>
    </div>

    <?php if ($message !== ''): ?>
        <div class="message">
            <?php echo escape($message); ?>
        </div>
    <?php endif; ?>

    <div class="section">

        <h2>Custom Package Payments Awaiting Verification</h2>

        <?php if (count($customPayments) > 0): ?>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Final Price</th>
                        <th>Payment Method</th>
                        <th>Transaction ID</th>
                        <th>Receipt</th>
                        <th>Submitted At</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($customPayments as $payment): ?>
                        <tr>
                            <td><?php echo escape($payment['id']); ?></td>
                            <td><?php echo escape($payment['name']); ?></td>
                            <td><?php echo escape($payment['email']); ?></td>
                            <td><?php echo escape($payment['final_price']); ?></td>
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

                            <td>
                                <?php echo escape(formatDate($payment['payment_submitted_at'])); ?>
                            </td>

                            <td>
                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to verify this payment?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo escape($_SESSION['staff_csrf_token']); ?>">

                                    <input type="hidden" name="booking_type" value="custom">

                                    <input type="hidden" name="booking_id"
                                           value="<?php echo escape($payment['id']); ?>">

                                    <button type="submit" name="verify_payment"
                                            class="verify-btn">
                                        Verify Payment
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <p class="empty">
                No custom package payments are awaiting verification.
            </p>
        <?php endif; ?>

    </div>

    <div class="section">

        <h2>Ready-Made Tour Payments Awaiting Verification</h2>

        <?php if (count($tourPayments) > 0): ?>

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tour ID</th>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Final Price</th>
                        <th>Payment Method</th>
                        <th>Transaction ID</th>
                        <th>Receipt</th>
                        <th>Submitted At</th>
                        <th>Action</th>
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

                            <td>
                                <?php echo escape(formatDate($payment['payment_submitted_at'])); ?>
                            </td>

                            <td>
                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to verify this payment?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo escape($_SESSION['staff_csrf_token']); ?>">

                                    <input type="hidden" name="booking_type" value="tour">

                                    <input type="hidden" name="booking_id"
                                           value="<?php echo escape($payment['id']); ?>">

                                    <button type="submit" name="verify_payment"
                                            class="verify-btn">
                                        Verify Payment
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <p class="empty">
                No ready-made tour payments are awaiting verification.
            </p>
        <?php endif; ?>

    </div>

</div>

</body>
</html>
