
<?php
session_start();

// Block guests from submitting custom bookings
if (!isset($_SESSION['customer_id'])) {
    $_SESSION['booking_redirect'] = 'custompackage.php';
    header("Location: account_required.php?redirect=custompackage.php");
    exit;
}

require_once __DIR__ . '/db_connect.php';

// Get customer information from the database
$customerStmt = $conn->prepare("
    SELECT id, full_name, email, phone
    FROM customers
    WHERE id = :id
");

$customerStmt->execute([
    ':id' => $_SESSION['customer_id']
]);

$customer = $customerStmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

$name = trim($customer['full_name']);
$email = trim($customer['email']);
$accountPhone = trim($customer['phone'] ?? '');


// Convert selected duration range into maximum days
function getDurationDays($duration) {

    $duration = strtolower(trim((string)$duration));

    if (preg_match('/(\d+)\s*-\s*(\d+)\s*days?/i', $duration, $matches)) {
        return (int)$matches[2];
    }

    if (preg_match('/(\d+)\s*(week|weeks|wk|wks)\b/i', $duration, $matches)) {
        return (int)$matches[1] * 7;
    }

    if (preg_match('/(\d+)\s*(day|days|d)\b/i', $duration, $matches)) {
        return (int)$matches[1];
    }

    return 1;
}


// Check whether the customer already has an overlapping booking
function hasOverlappingBooking($conn, $email, $newStart, $newDays) {

    $newStartDate = new DateTimeImmutable($newStart);

    $newEndDate = $newStartDate->modify(
        '+' . ($newDays - 1) . ' days'
    );

    // Check existing ready-made package bookings
    $tourStmt = $conn->prepare("
        SELECT
            tb.travel_date,
            t.duration,
            tb.status
        FROM tour_bookings tb
        INNER JOIN tours t ON tb.tour_id = t.id
        WHERE LOWER(TRIM(tb.email)) = LOWER(TRIM(:email))
          AND COALESCE(LOWER(tb.status), 'pending')
              NOT IN ('rejected', 'cancelled')
    ");

    $tourStmt->execute([
        ':email' => $email
    ]);

    $tourBookings = $tourStmt->fetchAll(PDO::FETCH_ASSOC);

    // Check existing custom package bookings
    $customStmt = $conn->prepare("
        SELECT
            travel_date,
            duration,
            status
        FROM custom_bookings
        WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
          AND COALESCE(LOWER(status), 'pending')
              NOT IN ('rejected', 'cancelled')
    ");

    $customStmt->execute([
        ':email' => $email
    ]);

    $customBookings = $customStmt->fetchAll(PDO::FETCH_ASSOC);

    // Combine both types of bookings
    $allBookings = array_merge(
        $tourBookings,
        $customBookings
    );

    foreach ($allBookings as $booking) {

        $existingStartDate = new DateTimeImmutable(
            $booking['travel_date']
        );

        $existingDays = getDurationDays(
            $booking['duration']
        );

        $existingEndDate = $existingStartDate->modify(
            '+' . ($existingDays - 1) . ' days'
        );

        // Check whether the dates overlap
        if (
            $newStartDate <= $existingEndDate &&
            $existingStartDate <= $newEndDate
        ) {
            return true;
        }
    }

    return false;
}


// Only allow form submission
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: custompackage.php");
    exit;
}


// Retrieve booking form values
$phone = $accountPhone !== ''
    ? $accountPhone
    : trim($_POST['phone'] ?? '');

$destination = trim($_POST['destination'] ?? '');
$tripType = trim($_POST['tripType'] ?? '');
$duration = trim($_POST['duration'] ?? '');

$travelers = filter_var(
    $_POST['travelers'] ?? '',
    FILTER_VALIDATE_INT
);

$budget = trim($_POST['budget'] ?? '');
$date = trim($_POST['date'] ?? '');
$preferences = trim($_POST['preferences'] ?? '');


// Validate date
$validDate = DateTime::createFromFormat(
    '!Y-m-d',
    $date
);


// Validate all required fields
if (
    strlen($name) < 2 ||
    strlen($name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($email) > 150 ||
    !preg_match('/^[0-9+\-\s()]{7,20}$/', $phone) ||
    $destination === '' ||
    strlen($destination) > 150 ||
    $tripType === '' ||
    $duration === '' ||
    $travelers === false ||
    $travelers < 1 ||
    $travelers > 50 ||
    $budget === '' ||
    !$validDate ||
    $validDate->format('Y-m-d') !== $date ||
    $date < date('Y-m-d') ||
    $preferences === ''
) {
    die("Please fill in all required fields correctly.");
}


// Check that the selected duration is understood
$newDurationDays = getDurationDays($duration);

if ($newDurationDays < 1) {
    die("Please select a valid trip duration.");
}


$bookingConflict = false;


try {

    $conn->beginTransaction();

    // Check existing ready-made and custom bookings
    $hasConflict = hasOverlappingBooking(
        $conn,
        $email,
        $date,
        $newDurationDays
    );

    if ($hasConflict) {

        $conn->rollBack();
        $bookingConflict = true;

    } else {

        // Save phone number to the customer account if it was missing
        if ($accountPhone === '') {

            $phoneStmt = $conn->prepare("
                UPDATE customers
                SET phone = :phone
                WHERE id = :id
            ");

            $phoneStmt->execute([
                ':phone' => $phone,
                ':id' => $customer['id']
            ]);
        }

        // Insert custom booking using account information
        $sql = "
            INSERT INTO custom_bookings
            (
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
                status
            )
            VALUES
            (
                :name,
                :email,
                :phone,
                :destination,
                :trip_type,
                :duration,
                :travelers,
                :budget,
                :travel_date,
                :preferences,
                'Pending'
            )
        ";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ':name' => $name,
            ':email' => $email,
            ':phone' => $phone,
            ':destination' => $destination,
            ':trip_type' => $tripType,
            ':duration' => $duration,
            ':travelers' => $travelers,
            ':budget' => $budget,
            ':travel_date' => $date,
            ':preferences' => $preferences
        ]);

        $conn->commit();
    }

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log($e->getMessage());

    die("Unable to save your booking. Please try again.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo $bookingConflict ? 'Booking Date Conflict' : 'Request Submitted'; ?>
        | WAD Travels
    </title>

    <link rel="stylesheet" href="style.css">

    <style>

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #efe8f0, #f9f4f7);
            font-family: Arial, sans-serif;
        }

        .success-container {
            background: white;
            width: 90%;
            max-width: 550px;
            padding: 45px 30px;
            text-align: center;
            border-radius: 18px;
            box-shadow: 0 8px 25px rgba(69, 23, 75, 0.15);
        }

        .success-icon {
            width: 75px;
            height: 75px;
            background: #e8f5e9;
            color: #2e8b57;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            margin: 0 auto 20px;
        }

        .conflict-icon {
            background: #ffebee;
            color: #d32f2f;
        }

        .success-container h1 {
            color: #45174b;
            margin-bottom: 15px;
        }

        .success-container p {
            color: #666;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .success-btn {
            display: inline-block;
            background: #45174b;
            color: white;
            padding: 13px 28px;
            border-radius: 7px;
            text-decoration: none;
            transition: 0.3s;
        }

        .success-btn:hover {
            background: #371034;
        }

    </style>

</head>

<body>

    <div class="success-container">

        <?php if ($bookingConflict): ?>

            <div class="success-icon conflict-icon">!</div>

            <h1>Booking Date Conflict!</h1>

            <p>
                You already have another booking that overlaps
                with your selected travel dates.

                Please choose different travel dates before
                submitting another package request.
            </p>

            <a href="custompackage.php" class="success-btn">
                Choose Another Date
            </a>

        <?php else: ?>

            <div class="success-icon">✓</div>

            <h1>Package Request Submitted!</h1>

            <p>
                Thank you,
                <?php echo htmlspecialchars($name); ?>!

                Your custom package request for

                <strong>
                    <?php echo htmlspecialchars($destination); ?>
                </strong>

                has been successfully submitted.

                Our team will review your request.
            </p>

            <a href="WADproject.php" class="success-btn">
                Return to Home
            </a>

        <?php endif; ?>

    </div>

</body>

</html>
