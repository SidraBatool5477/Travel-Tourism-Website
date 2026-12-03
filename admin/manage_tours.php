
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

// Hide or unhide a tour
if (isset($_POST['toggle_status'])) {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid request.");
    }

    $id = (int)$_POST['tour_id'];

    $stmt = $conn->prepare("
        UPDATE tours
        SET is_active = NOT is_active
        WHERE id = :id
    ");

    $stmt->execute([':id' => $id]);

    header("Location: manage_tours.php");
    exit;
}

// Delete a tour
if (isset($_POST['delete'])) {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Invalid request.");
    }

    $id = (int)$_POST['tour_id'];

    $stmt = $conn->prepare("DELETE FROM tours WHERE id = :id");
    $stmt->execute([':id' => $id]);

    header("Location: manage_tours.php");
    exit;
}

// Fetch all tours
$stmt = $conn->query("SELECT * FROM tours ORDER BY id DESC");
$tours = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Tours - WAD Travels</title>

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

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 22px;
            gap: 15px;
        }

        .content-header h2 {
            color: #45174b;
            font-size: 21px;
        }

        .add-btn {
            background: #45174b;
            color: white;
            padding: 12px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 13px;
        }

        .add-btn:hover {
            background: #371034;
        }

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
            box-shadow: 0 3px 12px rgba(0,0,0,0.06);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th {
            background: #45174b;
            color: white;
            padding: 14px;
            text-align: left;
        }

        td {
            padding: 13px;
            border-bottom: 1px solid #eee;
        }

        tr:hover {
            background: #faf7fb;
        }

        .edit {
            color: #45174b;
            text-decoration: none;
            font-weight: bold;
        }

        .delete {
            background: #c0392b;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
        }

        .toggle {
            background: #555;
            color: white;
            border: none;
            padding: 8px 12px;
            border-radius: 5px;
            cursor: pointer;
        }

        .active-status {
            color: green;
            font-weight: bold;
        }

        .hidden-status {
            color: #c0392b;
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
                margin-top: 10px;
            }

            .main-content {
                margin-left: 0;
            }

            .topbar,
            .content-header {
                flex-direction: column;
                gap: 12px;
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

    <a href="dashboard.php">▦ &nbsp; Dashboard</a>
    <a href="manage_tours.php" class="active">✈ &nbsp; Manage Tours</a>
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
        <h2>Manage Tours</h2>

        <p class="admin-name">
            Admin: <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?>
        </p>
    </div>

    <div class="content-header">
        <h2>All Travel Tours</h2>

        <a href="add_tour.php" class="add-btn">
            + Add New Tour
        </a>
    </div>

    <div class="table-container">

        <table>

            <tr>
                <th>ID</th>
                <th>Tour Name</th>
                <th>Country</th>
                <th>Price</th>
                <th>Duration</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>

            <?php if (count($tours) > 0): ?>

                <?php foreach ($tours as $tour): ?>

                    <tr>
                        <td><?php echo $tour['id']; ?></td>

                        <td><?php echo htmlspecialchars($tour['title']); ?></td>

                        <td><?php echo htmlspecialchars($tour['country']); ?></td>

                        <td>$<?php echo htmlspecialchars($tour['price']); ?></td>

                        <td><?php echo htmlspecialchars($tour['duration']); ?></td>

                        <td>
                            <?php if ($tour['is_active']): ?>
                                <span class="active-status">Active</span>
                            <?php else: ?>
                                <span class="hidden-status">Hidden</span>
                            <?php endif; ?>
                        </td>

                        <td>

                            <a class="edit"
                               href="edit_tour.php?id=<?php echo $tour['id']; ?>">
                                Edit
                            </a>

                            &nbsp;

                            <form method="POST" style="display:inline;">

                                <input type="hidden" name="tour_id"
                                       value="<?php echo $tour['id']; ?>">

                                <input type="hidden" name="csrf_token"
                                       value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                <button type="submit" name="toggle_status"
                                        class="toggle">
                                    <?php echo $tour['is_active'] ? 'Hide' : 'Unhide'; ?>
                                </button>

                            </form>

                            &nbsp;

                            <form method="POST" style="display:inline;"
                                  onsubmit="return confirm('Are you sure you want to permanently delete this tour?');">

                                <input type="hidden" name="tour_id"
                                       value="<?php echo $tour['id']; ?>">

                                <input type="hidden" name="csrf_token"
                                       value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                                <button type="submit" name="delete"
                                        class="delete">
                                    Delete
                                </button>

                            </form>

                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7" class="empty">
                        No tours available. Click Add New Tour to get started.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</body>
</html>
