
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminName = $_SESSION['admin_username'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - WAD Travels</title>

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

        .card a:hover {
            text-decoration: underline;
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
                margin-top: 10px;
            }

            .main-content {
                margin-left: 0;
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

<div class="sidebar">

    <div class="logo">WAD Travels</div>
    <p class="sidebar-subtitle">Administration Panel</p>

    <h4>Main Menu</h4>

    <a href="dashboard.php" class="active">▦ &nbsp; Dashboard</a>
    <a href="manage_tours.php">✈ &nbsp; Manage Tours</a>
    <a href="manage_bookings.php">▤ &nbsp; Manage Bookings</a>
    <a href="manage_users.php">👥 &nbsp; Manage Users</a>
    <a href="staff_management.php">♟ &nbsp; Staff Management</a>
    <a href="customer_messages.php">✉ &nbsp; Customer Messages</a>
    <a href="newsletter_subscribers.php">📧 &nbsp; Newsletter Subscriptions</a>

    <div class="logout">
        <a href="logout.php">↪ &nbsp; Logout</a>
    </div>

</div>

<div class="main-content">

    <div class="topbar">
        <h2>Dashboard Overview</h2>

        <p class="admin-name">
            Admin: <?php echo htmlspecialchars($adminName); ?>
        </p>
    </div>

    <div class="welcome-box">
        <h1>Welcome Back, <?php echo htmlspecialchars($adminName); ?>!</h1>

        <p>
            Manage your travel website, packages and customer bookings
            from one place.
        </p>
    </div>

    <h2 class="section-title">Management Sections</h2>

    <div class="cards">

        <div class="card">
            <div class="card-icon">✈️</div>
            <h3>Manage Tours</h3>
            <p>
                Add new travel packages, update existing tour details
                and remove packages.
            </p>
            <a href="manage_tours.php">Manage Tours →</a>
        </div>

        <div class="card">
            <div class="card-icon">📋</div>
            <h3>Manage Bookings</h3>
            <p>
                View customer bookings and manage their booking status.
            </p>
            <a href="manage_bookings.php">View Bookings →</a>
        </div>

        <div class="card">
            <div class="card-icon">👥</div>
            <h3>Manage Users</h3>
            <p>
                View and manage registered customers of WAD Travels.
            </p>
            <a href="manage_users.php">View Users →</a>
        </div>

        <div class="card">
            <div class="card-icon">✉️</div>
            <h3>Customer Messages</h3>
            <p>
                View customer inquiries and manage their messages.
            </p>
            <a href="customer_messages.php">View Messages →</a>
        </div>

        <div class="card">
            <div class="card-icon">♟</div>
            <h3>Staff Management</h3>
            <p>
                Create the shared Staff account and manage its
                database permissions.
            </p>
            <a href="staff_management.php">Manage Staff →</a>
        </div>

        <div class="card">
            <div class="card-icon">📧</div>
            <h3>Newsletter Subscriptions</h3>
            <p>
                View all email addresses subscribed to your newsletter.
            </p>
            <a href="newsletter_subscribers.php">View Subscribers →</a>
        </div>

    </div>

</div>

</body>
</html>
