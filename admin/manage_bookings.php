
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../db_connect.php';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        die("Invalid request.");
    }

    $id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    $type = $_POST['booking_type'] ?? '';

    if ($id <= 0 || !in_array($type, ['custom', 'tour'], true)) {
        $_SESSION['booking_message'] = "Invalid booking information.";
        header("Location: manage_bookings.php");
        exit;
    }

    $table = ($type === 'custom') ? 'custom_bookings' : 'tour_bookings';

    try {

        // DELETE BOOKING
        if (isset($_POST['delete_booking'])) {

            $stmt = $conn->prepare("
                DELETE FROM $table
                WHERE id = :id
            ");

            $stmt->execute([':id' => $id]);

            $_SESSION['booking_message'] = ($stmt->rowCount() === 1)
                ? "Booking deleted successfully."
                : "Booking could not be found or was already deleted.";
        }

        // SET PRICE FOR AN APPROVED CUSTOM BOOKING
        elseif (isset($_POST['set_custom_price'])) {

            if ($type !== 'custom') {
                throw new Exception("Price updates are only allowed for custom bookings.");
            }

            $finalPrice = filter_var(
                $_POST['final_price'] ?? '',
                FILTER_VALIDATE_FLOAT
            );

            if ($finalPrice === false || $finalPrice <= 0) {
                throw new Exception("Please enter a valid final price greater than zero.");
            }

            $stmt = $conn->prepare("
                UPDATE custom_bookings
                SET final_price = :final_price,
                    payment_status = 'Unpaid'
                WHERE id = :id
                AND status = 'Approved'
                AND payment_status IN ('Not Due', 'Unpaid')
                AND (final_price IS NULL OR final_price <= 0)
            ");

            $stmt->execute([
                ':final_price' => $finalPrice,
                ':id' => $id
            ]);

            $_SESSION['booking_message'] = ($stmt->rowCount() === 1)
                ? "Final price saved successfully. Customer can now make payment."
                : "Price could not be updated. Check the booking status and payment status.";
        }

        // VERIFY PAYMENT
        elseif (isset($_POST['verify_payment'])) {

            $stmt = $conn->prepare("
                UPDATE $table
                SET payment_status = 'Paid',
                    status = 'Confirmed',
                    payment_verified_at = CURRENT_TIMESTAMP,
                    payment_rejection_reason = NULL,
                    payment_rejected_at = NULL
                WHERE id = :id
                AND status = 'Approved'
                AND payment_status = 'Submitted'
            ");

            $stmt->execute([':id' => $id]);

            $_SESSION['booking_message'] = ($stmt->rowCount() === 1)
                ? "Payment verified successfully. Booking is now confirmed."
                : "Payment could not be verified. Please check its current status.";
        }

        // REJECT PAYMENT
        elseif (isset($_POST['reject_payment'])) {

            $reason = trim($_POST['rejection_reason'] ?? '');

            if ($reason === '') {
                throw new Exception("Please enter a reason for rejecting this payment.");
            }

            if (strlen($reason) > 1000) {
                throw new Exception("The rejection reason cannot exceed 1000 characters.");
            }

            $stmt = $conn->prepare("
                UPDATE $table
                SET payment_status = 'Rejected',
                    payment_rejection_reason = :reason,
                    payment_rejected_at = CURRENT_TIMESTAMP,
                    payment_verified_at = NULL
                WHERE id = :id
                AND status = 'Approved'
                AND payment_status = 'Submitted'
            ");

            $stmt->execute([
                ':reason' => $reason,
                ':id' => $id
            ]);

            $_SESSION['booking_message'] = ($stmt->rowCount() === 1)
                ? "Payment rejected. The customer can now resubmit payment details."
                : "Payment could not be rejected. Please check its current status.";
        }

        // APPROVE OR REJECT BOOKING
        elseif (isset($_POST['update_status'])) {

            $status = $_POST['status'] ?? '';

            if (!in_array($status, ['Approved', 'Rejected'], true)) {
                throw new Exception("Invalid booking status.");
            }

            // CUSTOM PACKAGE
            if ($type === 'custom') {

                if ($status === 'Approved') {

                    $finalPrice = filter_var(
                        $_POST['final_price'] ?? '',
                        FILTER_VALIDATE_FLOAT
                    );

                    if ($finalPrice === false || $finalPrice <= 0) {
                        throw new Exception("Please enter a valid final price.");
                    }

                    $stmt = $conn->prepare("
                        UPDATE custom_bookings
                        SET status = 'Approved',
                            final_price = :final_price,
                            payment_status = 'Unpaid',
                            payment_method = NULL,
                            transaction_id = NULL,
                            payment_receipt = NULL,
                            payment_submitted_at = NULL,
                            payment_verified_at = NULL,
                            payment_rejection_reason = NULL,
                            payment_rejected_at = NULL
                        WHERE id = :id
                        AND status = 'Pending'
                    ");

                    $stmt->execute([
                        ':final_price' => $finalPrice,
                        ':id' => $id
                    ]);

                } else {

                    $stmt = $conn->prepare("
                        UPDATE custom_bookings
                        SET status = 'Rejected',
                            payment_status = 'Not Due'
                        WHERE id = :id
                        AND status = 'Pending'
                    ");

                    $stmt->execute([':id' => $id]);
                }

            }

            // READY-MADE TOUR
            else {

                if ($status === 'Approved') {

                    $stmt = $conn->prepare("
                        SELECT tb.travelers, t.price
                        FROM tour_bookings tb
                        INNER JOIN tours t ON tb.tour_id = t.id
                        WHERE tb.id = :id
                        AND tb.status = 'Pending'
                    ");

                    $stmt->execute([':id' => $id]);

                    $tour = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$tour) {
                        throw new Exception("Tour booking or tour details not found.");
                    }

                    $finalPrice = (float)$tour['price'] * (int)$tour['travelers'];

                    if ($finalPrice <= 0) {
                        throw new Exception("Invalid tour price.");
                    }

                    $stmt = $conn->prepare("
                        UPDATE tour_bookings
                        SET status = 'Approved',
                            final_price = :final_price,
                            payment_status = 'Unpaid',
                            payment_method = NULL,
                            transaction_id = NULL,
                            payment_receipt = NULL,
                            payment_submitted_at = NULL,
                            payment_verified_at = NULL,
                            payment_rejection_reason = NULL,
                            payment_rejected_at = NULL
                        WHERE id = :id
                        AND status = 'Pending'
                    ");

                    $stmt->execute([
                        ':final_price' => $finalPrice,
                        ':id' => $id
                    ]);

                } else {

                    $stmt = $conn->prepare("
                        UPDATE tour_bookings
                        SET status = 'Rejected',
                            payment_status = 'Not Due'
                        WHERE id = :id
                        AND status = 'Pending'
                    ");

                    $stmt->execute([':id' => $id]);
                }
            }

            if ($stmt->rowCount() === 1) {

                $_SESSION['booking_message'] =
                    ($status === 'Approved')
                    ? "Booking approved successfully. Pay Now is now available for the customer."
                    : "Booking rejected successfully.";

            } else {

                $_SESSION['booking_message'] =
                    "Booking was not updated. It may already have been processed.";
            }
        }

    } catch (Exception $e) {

        $_SESSION['booking_message'] =
            "Unable to update booking: " . $e->getMessage();
    }

    header("Location: manage_bookings.php");
    exit;
}


// SEARCH VALUES
$customSearch = trim($_GET['custom_search'] ?? '');
$tourSearch = trim($_GET['tour_search'] ?? '');


// FETCH CUSTOM BOOKINGS
if ($customSearch !== '') {

    $stmt = $conn->prepare("
        SELECT *
        FROM custom_bookings
        WHERE
            name ILIKE :search
            OR email ILIKE :search
            OR destination ILIKE :search
            OR CAST(id AS TEXT) ILIKE :search
        ORDER BY id DESC
    ");

    $stmt->execute([':search' => '%' . $customSearch . '%']);

} else {

    $stmt = $conn->query("
        SELECT *
        FROM custom_bookings
        ORDER BY id DESC
    ");
}

$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);


// FETCH READY-MADE TOUR BOOKINGS
if ($tourSearch !== '') {

    $stmt = $conn->prepare("
        SELECT
            tb.*,
            t.title AS tour_title,
            t.country,
            t.price,
            t.duration
        FROM tour_bookings tb
        LEFT JOIN tours t ON tb.tour_id = t.id
        WHERE
            tb.customer_name ILIKE :search
            OR tb.email ILIKE :search
            OR t.title ILIKE :search
            OR t.country ILIKE :search
            OR CAST(tb.id AS TEXT) ILIKE :search
        ORDER BY tb.id DESC
    ");

    $stmt->execute([':search' => '%' . $tourSearch . '%']);

} else {

    $stmt = $conn->query("
        SELECT
            tb.*,
            t.title AS tour_title,
            t.country,
            t.price,
            t.duration
        FROM tour_bookings tb
        LEFT JOIN tours t ON tb.tour_id = t.id
        ORDER BY tb.id DESC
    ");
}

$tourBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);


// MESSAGE
$message = $_SESSION['booking_message'] ?? '';
unset($_SESSION['booking_message']);


// RECEIPT LINK
function receiptLink($receipt) {

    if (empty($receipt)) {
        return 'No receipt uploaded';
    }

    $path = '../' . ltrim($receipt, '/');

    return '<a href="' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">View Receipt</a>';
}


// ESCAPE OUTPUT
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}


// PAYMENT REJECTION FORM
function rejectPaymentForm($bookingId, $type) {
    ?>
    <form method="POST"
          class="reject-payment-form"
          onsubmit="return confirm('Are you sure you want to reject this payment?');">

        <input type="hidden" name="csrf_token"
               value="<?php echo e($_SESSION['csrf_token']); ?>">

        <input type="hidden" name="booking_id"
               value="<?php echo (int)$bookingId; ?>">

        <input type="hidden" name="booking_type"
               value="<?php echo e($type); ?>">

        <textarea name="rejection_reason"
                  class="reason-input"
                  rows="3"
                  maxlength="1000"
                  placeholder="Enter reason for rejecting payment..."
                  required></textarea>

        <button type="submit"
                name="reject_payment"
                value="1"
                class="reject-payment-button">
            Reject Payment
        </button>

    </form>
    <?php
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Bookings - WAD Travels</title>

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

/* MAIN CONTENT */

.main {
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

h1 {
    color: #45174b;
    margin-bottom: 25px;
}

h2 {
    color: #45174b;
    margin: 30px 0 18px;
}

.booking-container {
    background: white;
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(69, 23, 75, 0.1);
    overflow-x: auto;
    margin-bottom: 35px;
}

.search-panel {
    background: white;
    padding: 18px 20px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(69, 23, 75, 0.08);
    margin-bottom: 15px;
}

.search-panel form {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.search-input {
    flex: 1;
    min-width: 220px;
    padding: 11px 13px;
    border: 1px solid #d6cbd8;
    border-radius: 6px;
    font-size: 14px;
    outline: none;
}

.search-input:focus {
    border-color: #812855;
    box-shadow: 0 0 0 2px rgba(129, 40, 85, 0.1);
}

.search-button {
    background: #45174b;
    color: white;
    border: none;
    padding: 11px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 14px;
}

.search-button:hover {
    background: #6b3970;
}

.clear-button {
    background: #eee8ef;
    color: #45174b;
    text-decoration: none;
    padding: 11px 17px;
    border-radius: 6px;
    font-size: 14px;
}

.clear-button:hover {
    background: #e1d5e3;
}

.search-info {
    color: #777;
    font-size: 13px;
    margin-top: 10px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 2100px;
}

th {
    background: #45174b;
    color: white;
    padding: 13px;
    text-align: left;
}

td {
    padding: 12px;
    border-bottom: 1px solid #eee;
    color: #444;
    vertical-align: top;
}

tr:hover {
    background: #faf6fb;
}

.empty {
    text-align: center;
    padding: 30px;
    color: #777;
}

.status {
    font-weight: bold;
}

.Pending {
    color: #d18a00;
}

.Approved,
.Confirmed {
    color: #218838;
}

.Rejected {
    color: #c82333;
}

.payment-status {
    font-weight: bold;
}

.Paid {
    color: #218838;
}

.Submitted {
    color: #d18a00;
}

.Unpaid {
    color: #c82333;
}

.action-form {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 130px;
}

.action-form button {
    border: none;
    padding: 8px 10px;
    border-radius: 5px;
    color: white;
    cursor: pointer;
    font-size: 12px;
}

.approve {
    background: #218838;
}

.reject {
    background: #c82333;
}

.delete {
    background: #a52834;
    margin-top: 5px;
}

.delete:hover {
    background: #801d27;
}

.action-form button:hover {
    opacity: 0.85;
}

.verify {
    background: #812855;
    color: #fff;
    border: none;
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    width: 135px;
    box-shadow: 0 2px 5px rgba(69, 23, 75, 0.15);
    transition: all 0.2s ease;
}

.verify:hover {
    background: #45174b;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(69, 23, 75, 0.2);
}

.verify:active {
    transform: translateY(0);
}

.verify-form {
    margin-top: 8px;
    margin-bottom: 12px;
}

.reject-payment-form {
    margin-top: 12px;
    min-width: 190px;
}

.reason-input {
    width: 100%;
    min-height: 75px;
    resize: vertical;
    padding: 9px;
    border: 1px solid #d6cbd8;
    border-radius: 6px;
    font-family: Arial, sans-serif;
    font-size: 12px;
    margin-bottom: 7px;
}

.reason-input:focus {
    outline: none;
    border-color: #812855;
    box-shadow: 0 0 0 2px rgba(129, 40, 85, 0.1);
}

.reject-payment-button {
    background: #a52834;
    color: white;
    border: none;
    padding: 9px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    width: 100%;
}

.reject-payment-button:hover {
    background: #801d27;
}

.message {
    background: #fff;
    border-left: 5px solid #45174b;
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 5px;
    color: #45174b;
}

.final-price {
    font-weight: bold;
    color: #218838;
}

.payment-details {
    min-width: 170px;
    line-height: 1.8;
}

.payment-details a {
    color: #812855;
    font-weight: bold;
}

.rejection-reason {
    background: #fff0f0;
    color: #a52828;
    padding: 9px;
    border-radius: 6px;
    margin-top: 8px;
    max-width: 230px;
    white-space: normal;
    line-height: 1.5;
    font-size: 12px;
}

@media (max-width: 800px) {
    .sidebar {
        width: 190px;
    }

    .main {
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

    .main {
        margin-left: 0;
        padding: 15px;
    }

    .topbar {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }

    .search-panel form {
        flex-direction: column;
        align-items: stretch;
    }

    .search-input {
        width: 100%;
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
    <a href="manage_bookings.php" class="active">▤ &nbsp; Manage Bookings</a>
    <a href="manage_users.php">👥 &nbsp; Manage Users</a>
    <a href="staff_management.php">♟ &nbsp; Staff Management</a>
    <a href="customer_messages.php">✉ &nbsp; Customer Messages</a>
    <a href="newsletter_subscribers.php">📧 &nbsp; Newsletter Subscriptions</a>

    <div class="logout">
        <a href="logout.php">↪ &nbsp; Logout</a>
    </div>

</div>


<div class="main">

    <div class="topbar">
        <h2>Manage Bookings</h2>

        <p class="admin-name">
            Admin: <?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?>
        </p>
    </div>

    <h1>Manage Customer Bookings</h1>

    <?php if ($message !== ''): ?>

        <div class="message">
            <?php echo e($message); ?>
        </div>

    <?php endif; ?>


    <!-- CUSTOM PACKAGE REQUESTS -->

    <h2>Custom Package Requests</h2>

    <div class="search-panel">

        <form method="GET" action="manage_bookings.php">

            <input
                type="text"
                name="custom_search"
                class="search-input"
                placeholder="Search custom bookings by customer name, email, destination or booking ID..."
                value="<?php echo e($customSearch); ?>"
            >

            <button type="submit" class="search-button">
                Search Custom Bookings
            </button>

            <a href="manage_bookings.php" class="clear-button">
                Clear Search
            </a>

        </form>

        <div class="search-info">
            Search only applies to Custom Package Requests.
            <?php if ($customSearch !== ''): ?>
                Showing results for: <strong><?php echo e($customSearch); ?></strong>
            <?php endif; ?>
        </div>

    </div>

    <div class="booking-container">

        <?php if (count($bookings) > 0): ?>

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Email</th>
                    <th>Contact Number</th>
                    <th>Destination</th>
                    <th>Trip Type</th>
                    <th>Duration</th>
                    <th>Travelers</th>
                    <th>Budget</th>
                    <th>Travel Date</th>
                    <th>Preferences</th>
                    <th>Submitted At</th>
                    <th>Final Price (USD)</th>
                    <th>Status</th>
                    <th>Payment Status</th>
                    <th>Payment Method</th>
                    <th>Transaction ID</th>
                    <th>Payment Receipt</th>
                    <th>Payment Verification</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($bookings as $booking): ?>

                <tr>

                    <td><?php echo (int)$booking['id']; ?></td>
                    <td><?php echo e($booking['name']); ?></td>
                    <td><?php echo e($booking['email']); ?></td>
                    <td><?php echo e($booking['phone'] ?? 'Not provided'); ?></td>
                    <td><?php echo e($booking['destination']); ?></td>
                    <td><?php echo e($booking['trip_type']); ?></td>
                    <td><?php echo e($booking['duration']); ?></td>
                    <td><?php echo e($booking['travelers']); ?></td>
                    <td><?php echo e($booking['budget']); ?></td>
                    <td><?php echo e($booking['travel_date']); ?></td>
                    <td><?php echo e($booking['preferences'] ?? 'None'); ?></td>
                    <td><?php echo e($booking['created_at']); ?></td>

                    <td class="final-price">

                        <?php if (
                            ($booking['status'] ?? '') === 'Approved' &&
                            (
                                $booking['final_price'] === null ||
                                (float)$booking['final_price'] <= 0
                            ) &&
                            in_array(($booking['payment_status'] ?? ''), ['Not Due', 'Unpaid'], true)
                        ): ?>

                            <form method="POST" class="action-form">

                                <input type="hidden" name="csrf_token"
                                       value="<?php echo e($_SESSION['csrf_token']); ?>">

                                <input type="hidden" name="booking_id"
                                       value="<?php echo (int)$booking['id']; ?>">

                                <input type="hidden" name="booking_type" value="custom">

                                <input type="number"
                                       name="final_price"
                                       class="price-input"
                                       min="0.01"
                                       step="0.01"
                                       placeholder="Enter USD"
                                       required>

                                <button type="submit"
                                        name="set_custom_price"
                                        value="1"
                                        class="approve">
                                    Save Price
                                </button>

                            </form>

                        <?php elseif ($booking['final_price'] !== null): ?>

                            $<?php echo number_format((float)$booking['final_price'], 2); ?>

                        <?php else: ?>

                            Not set

                        <?php endif; ?>

                    </td>

                    <td>
                        <span class="status <?php echo e($booking['status'] ?? 'Pending'); ?>">
                            <?php echo e($booking['status'] ?? 'Pending'); ?>
                        </span>
                    </td>

                    <td>
                        <span class="payment-status <?php echo e($booking['payment_status'] ?? 'Not Due'); ?>">
                            <?php echo e($booking['payment_status'] ?? 'Not Due'); ?>
                        </span>

                        <?php if (!empty($booking['payment_rejection_reason'])): ?>
                            <div class="rejection-reason">
                                <strong>Rejection reason:</strong><br>
                                <?php echo e($booking['payment_rejection_reason']); ?>
                            </div>
                        <?php endif; ?>
                    </td>

                    <td><?php echo e($booking['payment_method'] ?? 'Not submitted'); ?></td>
                    <td><?php echo e($booking['transaction_id'] ?? 'Not provided'); ?></td>

                    <td class="payment-details">
                        <?php echo receiptLink($booking['payment_receipt'] ?? null); ?>
                    </td>

                    <td>

                        <?php if (
                            ($booking['status'] ?? '') === 'Approved' &&
                            ($booking['payment_status'] ?? '') === 'Submitted'
                        ): ?>

                            <form method="POST" class="verify-form"
                                  onsubmit="return confirm('Have you checked and verified this payment?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?php echo e($_SESSION['csrf_token']); ?>">

                                <input type="hidden" name="booking_id"
                                       value="<?php echo (int)$booking['id']; ?>">

                                <input type="hidden" name="booking_type" value="custom">

                                <button type="submit"
                                        name="verify_payment"
                                        value="1"
                                        class="verify">
                                    ✓ Verify Payment
                                </button>

                            </form>

                            <?php rejectPaymentForm($booking['id'], 'custom'); ?>

                        <?php elseif (($booking['payment_status'] ?? '') === 'Paid'): ?>

                            <strong style="color:#218838;">✓ Verified</strong>

                        <?php elseif (($booking['payment_status'] ?? '') === 'Rejected'): ?>

                            <strong style="color:#c82333;">Payment Rejected</strong>

                        <?php else: ?>

                            Not Ready

                        <?php endif; ?>

                    </td>

                    <td>

                        <?php if (($booking['status'] ?? '') === 'Pending'): ?>

                            <form method="POST" class="action-form">

                                <input type="hidden" name="csrf_token"
                                       value="<?php echo e($_SESSION['csrf_token']); ?>">

                                <input type="hidden" name="booking_id"
                                       value="<?php echo (int)$booking['id']; ?>">

                                <input type="hidden" name="booking_type" value="custom">

                                <label>Set Final Price ($)</label>

                                <input type="number"
                                       name="final_price"
                                       class="price-input"
                                       min="0.01"
                                       step="0.01"
                                       placeholder="Enter USD"
                                       required>

                                <input type="hidden" name="status" value="">

                                <button type="submit"
                                        name="update_status"
                                        value="1"
                                        class="approve"
                                        onclick="this.form.status.value='Approved'; return confirm('Approve this custom package with the entered final price?');">
                                    Approve
                                </button>

                                <button type="submit"
                                        name="update_status"
                                        value="1"
                                        class="reject"
                                        onclick="this.form.status.value='Rejected'; this.form.final_price.required=false; return confirm('Are you sure you want to reject this booking?');">
                                    Reject
                                </button>

                            </form>

                        <?php else: ?>

                            No action available

                        <?php endif; ?>

                        <form method="POST"
                              class="action-form"
                              onsubmit="return confirm('Are you sure you want to permanently delete this custom booking? This action cannot be undone.');">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo e($_SESSION['csrf_token']); ?>">

                            <input type="hidden" name="booking_id"
                                   value="<?php echo (int)$booking['id']; ?>">

                            <input type="hidden" name="booking_type" value="custom">

                            <button type="submit"
                                    name="delete_booking"
                                    value="1"
                                    class="delete">
                                Delete Booking
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

        <?php else: ?>

            <div class="empty">
                <h3>No custom package requests found.</h3>
                <p>
                    <?php echo $customSearch !== ''
                        ? 'No matching custom bookings were found. Try another search.'
                        : 'Customer requests will appear here when submitted.'; ?>
                </p>
            </div>

        <?php endif; ?>

    </div>


    <!-- READY-MADE TOUR BOOKINGS -->

    <h2>Ready-Made Tour Bookings</h2>

    <div class="search-panel">

        <form method="GET" action="manage_bookings.php">

            <input
                type="text"
                name="tour_search"
                class="search-input"
                placeholder="Search ready-made bookings by customer name, email, package, country or booking ID..."
                value="<?php echo e($tourSearch); ?>"
            >

            <button type="submit" class="search-button">
                Search Ready-Made Bookings
            </button>

            <a href="manage_bookings.php" class="clear-button">
                Clear Search
            </a>

        </form>

        <div class="search-info">
            Search only applies to Ready-Made Tour Bookings.
            <?php if ($tourSearch !== ''): ?>
                Showing results for: <strong><?php echo e($tourSearch); ?></strong>
            <?php endif; ?>
        </div>

    </div>

    <div class="booking-container">

        <?php if (count($tourBookings) > 0): ?>

        <table>

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Email</th>
                    <th>Contact Number</th>
                    <th>Tour Package</th>
                    <th>Country</th>
                    <th>Price Per Person</th>
                    <th>Duration</th>
                    <th>Travelers</th>
                    <th>Travel Date</th>
                    <th>Submitted At</th>
                    <th>Final Price (USD)</th>
                    <th>Status</th>
                    <th>Payment Status</th>
                    <th>Payment Method</th>
                    <th>Transaction ID</th>
                    <th>Payment Receipt</th>
                    <th>Payment Verification</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($tourBookings as $booking): ?>

                <tr>

                    <td><?php echo (int)$booking['id']; ?></td>
                    <td><?php echo e($booking['customer_name']); ?></td>
                    <td><?php echo e($booking['email']); ?></td>
                    <td><?php echo e($booking['phone'] ?? 'Not provided'); ?></td>
                    <td><?php echo e($booking['tour_title'] ?? 'Tour unavailable'); ?></td>
                    <td><?php echo e($booking['country'] ?? 'N/A'); ?></td>

                    <td>
                        $<?php echo number_format((float)($booking['price'] ?? 0), 2); ?>
                    </td>

                    <td><?php echo e($booking['duration'] ?? 'N/A'); ?></td>
                    <td><?php echo e($booking['travelers']); ?></td>
                    <td><?php echo e($booking['travel_date']); ?></td>
                    <td><?php echo e($booking['created_at']); ?></td>

                    <td class="final-price">
                        <?php
                        echo $booking['final_price'] !== null
                            ? '$' . number_format((float)$booking['final_price'], 2)
                            : 'Not set';
                        ?>
                    </td>

                    <td>
                        <span class="status <?php echo e($booking['status'] ?? 'Pending'); ?>">
                            <?php echo e($booking['status'] ?? 'Pending'); ?>
                        </span>
                    </td>

                    <td>
                        <span class="payment-status <?php echo e($booking['payment_status'] ?? 'Not Due'); ?>">
                            <?php echo e($booking['payment_status'] ?? 'Not Due'); ?>
                        </span>

                        <?php if (!empty($booking['payment_rejection_reason'])): ?>
                            <div class="rejection-reason">
                                <strong>Rejection reason:</strong><br>
                                <?php echo e($booking['payment_rejection_reason']); ?>
                            </div>
                        <?php endif; ?>
                    </td>

                    <td><?php echo e($booking['payment_method'] ?? 'Not submitted'); ?></td>
                    <td><?php echo e($booking['transaction_id'] ?? 'Not provided'); ?></td>

                    <td class="payment-details">
                        <?php echo receiptLink($booking['payment_receipt'] ?? null); ?>
                    </td>

                    <td>

                        <?php if (
                            ($booking['status'] ?? '') === 'Approved' &&
                            ($booking['payment_status'] ?? '') === 'Submitted'
                        ): ?>

                            <form method="POST" class="verify-form"
                                  onsubmit="return confirm('Have you checked and verified this payment?');">

                                <input type="hidden" name="csrf_token"
                                       value="<?php echo e($_SESSION['csrf_token']); ?>">

                                <input type="hidden" name="booking_id"
                                       value="<?php echo (int)$booking['id']; ?>">

                                <input type="hidden" name="booking_type" value="tour">

                                <button type="submit"
                                        name="verify_payment"
                                        value="1"
                                        class="verify">
                                    ✓ Verify Payment
                                </button>

                            </form>

                            <?php rejectPaymentForm($booking['id'], 'tour'); ?>

                        <?php elseif (($booking['payment_status'] ?? '') === 'Paid'): ?>

                            <strong style="color:#218838;">✓ Verified</strong>

                        <?php elseif (($booking['payment_status'] ?? '') === 'Rejected'): ?>

                            <strong style="color:#c82333;">Payment Rejected</strong>

                        <?php else: ?>

                            Not Ready

                        <?php endif; ?>

                    </td>

                    <td>

                        <?php if (($booking['status'] ?? '') === 'Pending'): ?>

                            <form method="POST" class="action-form">

                                <input type="hidden" name="csrf_token"
                                       value="<?php echo e($_SESSION['csrf_token']); ?>">

                                <input type="hidden" name="booking_id"
                                       value="<?php echo (int)$booking['id']; ?>">

                                <input type="hidden" name="booking_type" value="tour">

                                <input type="hidden" name="status" value="">

                                <button type="submit"
                                        name="update_status"
                                        value="1"
                                        class="approve"
                                        onclick="this.form.status.value='Approved'; return confirm('Approve this tour booking? The total price will be calculated automatically.');">
                                    Approve
                                </button>

                                <button type="submit"
                                        name="update_status"
                                        value="1"
                                        class="reject"
                                        onclick="this.form.status.value='Rejected'; return confirm('Are you sure you want to reject this booking?');">
                                    Reject
                                </button>

                            </form>

                        <?php else: ?>

                            No action available

                        <?php endif; ?>

                        <form method="POST"
                              class="action-form"
                              onsubmit="return confirm('Are you sure you want to permanently delete this ready-made booking? This action cannot be undone.');">

                            <input type="hidden" name="csrf_token"
                                   value="<?php echo e($_SESSION['csrf_token']); ?>">

                            <input type="hidden" name="booking_id"
                                   value="<?php echo (int)$booking['id']; ?>">

                            <input type="hidden" name="booking_type" value="tour">

                            <button type="submit"
                                    name="delete_booking"
                                    value="1"
                                    class="delete">
                                Delete Booking
                            </button>

                        </form>

                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

        <?php else: ?>

            <div class="empty">
                <h3>No ready-made tour bookings found.</h3>
                <p>
                    <?php echo $tourSearch !== ''
                        ? 'No matching ready-made bookings were found. Try another search.'
                        : 'Bookings will appear here when customers book a tour.'; ?>
                </p>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
