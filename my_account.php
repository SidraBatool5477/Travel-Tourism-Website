
<?php
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/db_connect.php';

$customerName = $_SESSION['customer_name'];
$customerEmail = $_SESSION['customer_email'];

try {
    // Get customer profile
    $profileStmt = $conn->prepare("
        SELECT id, full_name, email, phone, created_at
        FROM customers
        WHERE id = :id
        LIMIT 1
    ");

    $profileStmt->execute([
        ':id' => $_SESSION['customer_id']
    ]);

    $customer = $profileStmt->fetch(PDO::FETCH_ASSOC);

    // Get ready-made package bookings
    $tourStmt = $conn->prepare("
        SELECT
            tb.id,
            tb.customer_name,
            tb.email,
            tb.phone,
            tb.travelers,
            tb.travel_date,
            tb.created_at,
            tb.status,
            tb.final_price,
            tb.payment_status,
            tb.payment_rejection_reason,
            t.title,
            t.country,
            t.price,
            t.duration
        FROM tour_bookings tb
        LEFT JOIN tours t ON tb.tour_id = t.id
        WHERE LOWER(tb.email) = LOWER(:email)
        ORDER BY tb.created_at DESC
    ");

    $tourStmt->execute([
        ':email' => $customerEmail
    ]);

    $tourBookings = $tourStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get custom bookings
    $customStmt = $conn->prepare("
        SELECT
            id,
            name,
            email,
            phone,
            destination,
            trip_type,
            duration,
            travelers,
            budget,
            travel_date,
            preferences,
            created_at,
            status,
            final_price,
            payment_status,
            payment_rejection_reason
        FROM custom_bookings
        WHERE LOWER(email) = LOWER(:email)
        ORDER BY created_at DESC
    ");

    $customStmt->execute([
        ':email' => $customerEmail
    ]);

    $customBookings = $customStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Unable to load your account information. Please try again later.");
}

$totalBookings = count($tourBookings) + count($customBookings);

function escape($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function showDate($date) {
    if (!$date) {
        return 'Not provided';
    }

    return date('d M Y', strtotime($date));
}

function statusClass($status) {
    $status = strtolower((string)$status);

    if ($status === 'approved' || $status === 'confirmed') {
        return 'approved';
    }

    if ($status === 'rejected' || $status === 'cancelled') {
        return 'rejected';
    }

    return 'pending';
}

function paymentClass($status) {
    $status = strtolower((string)$status);

    if ($status === 'paid') {
        return 'payment-paid';
    }

    if ($status === 'submitted') {
        return 'payment-submitted';
    }

    if ($status === 'unpaid') {
        return 'payment-unpaid';
    }

    if ($status === 'rejected') {
        return 'payment-rejected';
    }

    return 'payment-not-due';
}

function paymentAction($booking, $type) {
    $bookingStatus = strtolower((string)($booking['status'] ?? ''));
    $paymentStatus = strtolower((string)($booking['payment_status'] ?? 'not due'));
    $finalPrice = (float)($booking['final_price'] ?? 0);

    if ($paymentStatus === 'paid') {
        return '<span class="text-success fw-bold">Payment Complete</span>';
    }

    if ($paymentStatus === 'submitted') {
        return '<span class="text-primary fw-bold">Under Verification</span>';
    }

    if (
        $bookingStatus === 'approved'
        && in_array($paymentStatus, ['unpaid', 'rejected'], true)
        && $finalPrice > 0
    ) {
        $buttonText = ($paymentStatus === 'rejected')
            ? 'Resubmit Payment'
            : 'Pay Now';

        return '<a class="pay-now-btn" href="payment.php?type=' .
            escape($type) . '&id=' . (int)$booking['id'] .
            '">' . $buttonText . '</a>';
    }

    return '<span class="text-muted">Not Available</span>';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Account | Travels</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="WADproject.css">

    <style>

body {
    background: #fff8fc;
    color: #333;
    font-family: Arial, sans-serif;
}

.account-hero {
    background: linear-gradient(120deg, #8e44ad, #d66ba0);
    color: white;
    text-align: center;
    padding: 75px 20px;
}

.account-hero h1 {
    font-size: 38px;
    font-weight: 700;
    margin-bottom: 12px;
}

.account-hero p {
    font-size: 16px;
    color: #fff0fa;
    margin: 0;
}

.account-container {
    max-width: 1150px;
    margin: 45px auto;
    padding: 0 20px;
}

.account-heading {
    margin-bottom: 25px;
}

.account-heading h2 {
    font-size: 25px;
    font-weight: 700;
    color: #4c215e;
    margin-bottom: 8px;
}

.account-heading p {
    color: #777;
    margin: 0;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 35px;
}

.summary-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(142, 68, 173, 0.08);
    border-bottom: 4px solid #812855;
}

.summary-card h3 {
    font-size: 15px;
    color: #777;
    margin-bottom: 12px;
}

.summary-card p {
    font-size: 32px;
    font-weight: 700;
    color: #892289;
    margin: 0;
}

.account-card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    margin-bottom: 30px;
    box-shadow: 0 4px 18px rgba(142, 68, 173, 0.07);
}

.account-card h2 {
    font-size: 22px;
    font-weight: 700;
    color: #401f4e;
    margin-bottom: 22px;
}

.profile-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.profile-item {
    background: #fff3fa;
    padding: 18px;
    border-radius: 8px;
    border-left: 4px solid #5f2453;
}

.profile-item strong {
    display: block;
    font-size: 13px;
    color: #3a2236;
    margin-bottom: 8px;
}

.profile-item span {
    display: block;
    font-size: 16px;
    font-weight: 600;
    overflow-wrap: anywhere;
    color: #271a2b;
}

.table-responsive {
    border-radius: 8px;
}

.booking-table {
    width: 100%;
    min-width: 1050px;
    border-collapse: collapse;
    margin-bottom: 0;
}

.booking-table th {
    background: #2f1838;
    color: white;
    padding: 15px;
    font-size: 13px;
    white-space: nowrap;
}

.booking-table td {
    padding: 15px;
    border-bottom: 1px solid #f0e4f0;
    font-size: 14px;
    vertical-align: middle;
}

.booking-table tbody tr:hover {
    background: #fff7fc;
}

.status {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.pending {
    background: #fff0d9;
    color: #946000;
}

.approved {
    background: #e4f5e9;
    color: #267344;
}

.rejected {
    background: #fde5ed;
    color: #a52e52;
}

.payment-status {
    display: inline-block;
    padding: 7px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    white-space: nowrap;
}

.payment-unpaid {
    background: #fff0d9;
    color: #946000;
}

.payment-paid {
    background: #e4f5e9;
    color: #267344;
}

.payment-submitted {
    background: #e5edff;
    color: #315caa;
}

.payment-not-due {
    background: #f0eaf3;
    color: #704b7c;
}

.payment-rejected {
    background: #fde5ed;
    color: #a52e52;
}

.rejection-reason {
    display: block;
    margin-top: 9px;
    padding: 10px;
    background: #fff1f4;
    border-left: 3px solid #a52e52;
    border-radius: 5px;
    color: #8b2948;
    font-size: 12px;
    line-height: 1.5;
    min-width: 180px;
}

.pay-now-btn {
    display: inline-block;
    background: #812855;
    color: white;
    padding: 9px 15px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 600;
    white-space: nowrap;
}

.pay-now-btn:hover {
    background: #5f2453;
    color: white;
}

.empty-message {
    text-align: center;
    background: #fff5fa;
    border-radius: 8px;
    padding: 30px 15px;
    color: #95658e;
}

.empty-message p {
    margin: 0;
}

.account-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.account-btn {
    display: inline-block;
    background: linear-gradient(120deg, #a64ca6, #d66ba0);
    color: white;
    padding: 12px 22px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 600;
    transition: 0.3s;
}

.account-btn:hover {
    background: #874c9e;
    color: white;
    transform: translateY(-2px);
}

.account-btn.secondary {
    background: #4d2a5a;
}

.account-btn.secondary:hover {
    background: #4a2457;
}

.navbar .dropdown-menu {
    border: none;
    border-radius: 8px;
    padding: 8px;
    box-shadow: 0 5px 18px rgba(142, 68, 173, 0.15);
}

.navbar .dropdown-item:hover {
    background: #fff0f8;
    color: #2c1635;
}

.navbar .dropdown-item-text {
    color: #3b2046;
    font-weight: 600;
}

.account-footer {
    background: linear-gradient(120deg, #783d91, #b65c9b);
    color: white;
    text-align: center;
    padding: 25px 15px;
    margin-top: 60px;
}

.account-footer p {
    margin: 0;
}

.cancellation-card {
    border-left: 5px solid #812855;
}

.cancellation-card p {
    color: #666;
    line-height: 1.7;
    margin-bottom: 20px;
}

@media (max-width: 768px) {
    .summary-grid {
        grid-template-columns: 1fr;
    }

    .profile-grid {
        grid-template-columns: 1fr;
    }

    .account-hero {
        padding: 55px 15px;
    }

    .account-hero h1 {
        font-size: 28px;
    }

    .account-card {
        padding: 20px;
    }
}

    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">

        <a class="navbar-brand" href="WADproject.php">
            Tra<span>vels</span>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#accountNavbar"
                aria-controls="accountNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="accountNavbar">

            <ul class="navbar-nav ms-auto align-items-lg-center">

                <li class="nav-item">
                    <a href="WADproject.php" class="nav-link">Home</a>
                </li>

                <li class="nav-item">
                    <a href="packages.php" class="nav-link">Packages</a>
                </li>

                <li class="nav-item">
                    <a href="WADTravelsCategories.html" class="nav-link">Categories</a>
                </li>

                <li class="nav-item">
                    <a href="WADTravelsContact.php" class="nav-link">Contact</a>
                </li>

                <li class="nav-item">
                    <a href="about.html" class="nav-link">About Us</a>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle active"
                       href="#"
                       id="accountDropdown"
                       role="button"
                       data-bs-toggle="dropdown"
                       aria-expanded="false">
                        My Account
                    </a>

                    <ul class="dropdown-menu dropdown-menu-end"
                        aria-labelledby="accountDropdown">

                        <li>
                            <span class="dropdown-item-text">
                                Welcome, <?php echo escape($customerName); ?>
                            </span>
                        </li>

                        <li><hr class="dropdown-divider"></li>

                        <li>
                            <a class="dropdown-item" href="my_account.php">
                                My Profile & Bookings
                            </a>
                        </li>

                        <li>
                            <a class="dropdown-item" href="customer_logout.php">
                                Logout
                            </a>
                        </li>

                    </ul>
                </li>

            </ul>
        </div>
    </div>
</nav>

<section class="account-hero">
    <h1>Welcome, <?php echo escape($customerName); ?>!</h1>
    <p>Your travel journey starts here. Manage your account and bookings.</p>
</section>

<div class="account-container">

    <section>
        <div class="account-heading">
            <h2>Your Travel Overview</h2>
            <p>Here is a summary of your travel activities.</p>
        </div>

        <div class="summary-grid">

            <div class="summary-card">
                <h3>Ready-made Bookings</h3>
                <p><?php echo count($tourBookings); ?></p>
            </div>

            <div class="summary-card">
                <h3>Custom Trip Requests</h3>
                <p><?php echo count($customBookings); ?></p>
            </div>

            <div class="summary-card">
                <h3>Total Bookings</h3>
                <p><?php echo $totalBookings; ?></p>
            </div>

        </div>
    </section>

    <section class="account-card">

        <h2>My Profile</h2>

        <div class="profile-grid">

            <div class="profile-item">
                <strong>Full Name</strong>
                <span><?php echo escape($customer['full_name'] ?? $customerName); ?></span>
            </div>

            <div class="profile-item">
                <strong>Email Address</strong>
                <span><?php echo escape($customer['email'] ?? $customerEmail); ?></span>
            </div>

            <div class="profile-item">
                <strong>Phone Number</strong>
                <span>
                    <?php
                    echo !empty($customer['phone'])
                        ? escape($customer['phone'])
                        : 'Not provided';
                    ?>
                </span>
            </div>

            <div class="profile-item">
                <strong>Account ID</strong>
                <span><?php echo escape($customer['id'] ?? $_SESSION['customer_id']); ?></span>
            </div>

            <div class="profile-item">
                <strong>Account Created</strong>
                <span>
                    <?php
                    echo !empty($customer['created_at'])
                        ? showDate($customer['created_at'])
                        : 'Not available';
                    ?>
                </span>
            </div>

        </div>

    </section>

    <!-- Ready-made Bookings -->
    <section class="account-card">

        <h2>My Ready-made Package Bookings</h2>

        <?php if (count($tourBookings) > 0): ?>

            <div class="table-responsive">
                <table class="booking-table">

                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Package</th>
                            <th>Destination</th>
                            <th>Phone Number</th>
                            <th>Travel Date</th>
                            <th>Travelers</th>
                            <th>Price Per Person</th>
                            <th>Final Amount</th>
                            <th>Booking Status</th>
                            <th>Payment Status</th>
                            <th>Payment Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($tourBookings as $booking): ?>

                            <tr>
                                <td>#<?php echo escape($booking['id']); ?></td>

                                <td>
                                    <?php echo escape($booking['title'] ?: 'Package unavailable'); ?>
                                </td>

                                <td><?php echo escape($booking['country']); ?></td>

                                <td>
                                    <?php echo !empty($booking['phone'])
                                        ? escape($booking['phone'])
                                        : 'Not provided'; ?>
                                </td>

                                <td><?php echo showDate($booking['travel_date']); ?></td>

                                <td><?php echo escape($booking['travelers']); ?></td>

                                <td>
                                    <?php
                                    echo $booking['price'] !== null
                                        ? '$' . number_format((float)$booking['price'], 2)
                                        : 'Not available';
                                    ?>
                                </td>

                                <td>
                                    <?php
                                    echo !empty($booking['final_price'])
                                        ? '$' . number_format((float)$booking['final_price'], 2)
                                        : 'Not Set';
                                    ?>
                                </td>

                                <td>
                                    <span class="status <?php echo statusClass($booking['status']); ?>">
                                        <?php echo escape($booking['status'] ?: 'Pending'); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="payment-status <?php echo paymentClass($booking['payment_status'] ?? 'Not Due'); ?>">
                                        <?php echo escape($booking['payment_status'] ?? 'Not Due'); ?>
                                    </span>

                                    <?php if (
                                        strtolower($booking['payment_status'] ?? '') === 'rejected'
                                        && !empty($booking['payment_rejection_reason'])
                                    ): ?>
                                        <div class="rejection-reason">
                                            <strong>Reason from Admin:</strong><br>
                                            <?php echo nl2br(escape($booking['payment_rejection_reason'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php echo paymentAction($booking, 'tour'); ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty-message">
                <p>You have not made any ready-made package bookings yet.</p>
            </div>

        <?php endif; ?>

    </section>

    <!-- Custom Bookings -->
    <section class="account-card">

        <h2>My Custom Trip Bookings</h2>

        <?php if (count($customBookings) > 0): ?>

            <div class="table-responsive">
                <table class="booking-table">

                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Destination</th>
                            <th>Trip Type</th>
                            <th>Phone Number</th>
                            <th>Travel Date</th>
                            <th>Duration</th>
                            <th>Travelers</th>
                            <th>Budget</th>
                            <th>Booking Status</th>
                            <th>Final Amount</th>
                            <th>Payment Status</th>
                            <th>Payment Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($customBookings as $booking): ?>

                            <tr>
                                <td>#<?php echo escape($booking['id']); ?></td>

                                <td><?php echo escape($booking['destination']); ?></td>

                                <td><?php echo escape($booking['trip_type']); ?></td>

                                <td>
                                    <?php echo !empty($booking['phone'])
                                        ? escape($booking['phone'])
                                        : 'Not provided'; ?>
                                </td>

                                <td><?php echo showDate($booking['travel_date']); ?></td>

                                <td><?php echo escape($booking['duration']); ?></td>

                                <td><?php echo escape($booking['travelers']); ?></td>

                                <td><?php echo escape($booking['budget']); ?></td>

                                <td>
                                    <span class="status <?php echo statusClass($booking['status']); ?>">
                                        <?php echo escape($booking['status'] ?: 'Pending'); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php
                                    echo !empty($booking['final_price'])
                                        ? '$' . number_format((float)$booking['final_price'], 2)
                                        : 'Not Set';
                                    ?>
                                </td>

                                <td>
                                    <span class="payment-status <?php echo paymentClass($booking['payment_status'] ?? 'Not Due'); ?>">
                                        <?php echo escape($booking['payment_status'] ?? 'Not Due'); ?>
                                    </span>

                                    <?php if (
                                        strtolower($booking['payment_status'] ?? '') === 'rejected'
                                        && !empty($booking['payment_rejection_reason'])
                                    ): ?>
                                        <div class="rejection-reason">
                                            <strong>Reason from Admin:</strong><br>
                                            <?php echo nl2br(escape($booking['payment_rejection_reason'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php echo paymentAction($booking, 'custom'); ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty-message">
                <p>You have not submitted any custom trip requests yet.</p>
            </div>

        <?php endif; ?>

    </section>

    <section class="account-card cancellation-card">

    <h2>Need to Cancel Your Booking?</h2>

    <p>
        If you wish to cancel your booking, please contact our team
        for assistance. This applies to both paid and unpaid bookings.
        Our team will guide you through the cancellation process.
    </p>

    <a href="WADTravelsContact.php" class="account-btn">
        Contact Our Team
    </a>

    </section>

    <section class="account-card">

        <h2>Plan Your Next Adventure</h2>

        <p class="text-muted">
            Explore our available travel packages or create a trip according to your preferences.
        </p>

        <div class="account-actions">

            <a href="packages.php" class="account-btn">
                Explore Packages
            </a>

            <a href="custompackage.php" class="account-btn secondary">
                Create Custom Trip
            </a>

        </div>

    </section>

</div>

<footer class="account-footer">
    <p>&copy; 2026 Travels. All Rights Reserved.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
