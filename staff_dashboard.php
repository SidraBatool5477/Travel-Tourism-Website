
<?php
session_start();

if (!isset($_SESSION['staff_id'])) {
    header("Location: admin/staff_login.php");
    exit;
}

require_once __DIR__ . '/staff_db_connect.php';

$staffName = $_SESSION['staff_username'] ?? 'Staff';

// Check the three permissions assigned by Admin
$permissions = [
    'view_bookings' => false,
    'view_payments' => false,
    'verify_payments' => false
];

try {
    $stmt = $staffConn->query("
        SELECT
            pg_has_role('wad_staff', 'wad_view_bookings', 'MEMBER') AS view_bookings,
            pg_has_role('wad_staff', 'wad_view_payments', 'MEMBER') AS view_payments,
            pg_has_role('wad_staff', 'wad_verify_payments', 'MEMBER') AS verify_payments
    ");

    $permissions = $stmt->fetch(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Staff permission check failed: " . $e->getMessage());
    exit("Unable to check Staff permissions.");
}

// Convert PostgreSQL boolean values safely
$canViewBookings = in_array($permissions['view_bookings'], [true, 't', '1'], true);
$canViewPayments = in_array($permissions['view_payments'], [true, 't', '1'], true);
$canVerifyPayments = in_array($permissions['verify_payments'], [true, 't', '1'], true);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Staff Dashboard - WAD Travels</title>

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

        .sidebar a:hover {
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

        .welcome-box {
            background: linear-gradient(135deg, #45174b, #812855);
            color: white;
            padding: 28px;
            border-radius: 11px;
            margin-bottom: 28px;
        }

        .welcome-box h1 {
            font-size: 25px;
            margin-bottom: 10px;
        }

        .welcome-box p {
            font-size: 14px;
            line-height: 1.6;
        }

        .section-title {
            color: #45174b;
            font-size: 20px;
            margin-bottom: 18px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 23px;
            border-radius: 11px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
            border-left: 5px solid #812855;
        }

        .card-icon {
            font-size: 27px;
            margin-bottom: 12px;
        }

        .card h3 {
            color: #45174b;
            font-size: 17px;
            margin-bottom: 10px;
        }

        .card p {
            color: #777;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 16px;
        }

        .card a {
            display: inline-block;
            color: #812855;
            text-decoration: none;
            font-weight: bold;
            font-size: 13px;
        }

        .no-permissions {
            background: white;
            padding: 20px;
            border-radius: 10px;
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

            .cards {
                grid-template-columns: 1fr;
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

    <?php if ($canViewBookings): ?>
        <a href="staff_bookings.php">▤ &nbsp; View Bookings</a>
    <?php endif; ?>

    <?php if ($canViewPayments): ?>
        <a href="staff_payments.php">💳 &nbsp; View Payments</a>
    <?php endif; ?>

    <?php if ($canVerifyPayments): ?>
        <a href="staff_verify_payments.php">✔️ &nbsp; Verify Payments</a>
    <?php endif; ?>

    <div class="logout">
        <a href="staff_logout.php">↪ &nbsp; Logout</a>
    </div>

</div>

<div class="main-content">

    <div class="topbar">
        <h2>Staff Dashboard</h2>

        <p class="staff-name">
            Staff: <?php echo htmlspecialchars($staffName, ENT_QUOTES, 'UTF-8'); ?>
        </p>
    </div>

    <div class="welcome-box">
        <h1>Welcome, <?php echo htmlspecialchars($staffName, ENT_QUOTES, 'UTF-8'); ?>!</h1>

        <p>
            Access the booking and payment sections assigned to you
            by the Administrator.
        </p>
    </div>

    <h2 class="section-title">Your Permissions</h2>

    <div class="cards">

        <?php if ($canViewBookings): ?>
            <div class="card">
                <div class="card-icon">📋</div>
                <h3>View Bookings</h3>
                <p>View customer bookings and their details.</p>
                <a href="staff_bookings.php">View Bookings →</a>
            </div>
        <?php endif; ?>

        <?php if ($canViewPayments): ?>
            <div class="card">
                <div class="card-icon">💳</div>
                <h3>View Payments</h3>
                <p>View submitted payment information.</p>
                <a href="staff_payments.php">View Payments →</a>
            </div>
        <?php endif; ?>

        <?php if ($canVerifyPayments): ?>
            <div class="card">
                <div class="card-icon">✔️</div>
                <h3>Verify Payments</h3>
                <p>View and verify eligible submitted payments.</p>
                <a href="staff_verify_payments.php">Verify Payments →</a>
            </div>
        <?php endif; ?>

    </div>

    <?php if (!$canViewBookings && !$canViewPayments && !$canVerifyPayments): ?>
        <p class="no-permissions">
            No permissions have been assigned. Please contact the Administrator.
        </p>
    <?php endif; ?>

</div>

</body>
</html>
