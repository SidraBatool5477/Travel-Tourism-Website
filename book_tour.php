
<?php
session_start();

require_once __DIR__ . "/db_connect.php";


// Get selected package ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['tour_id'] ?? 0);


// Require customer login before accessing the booking form
if (!isset($_SESSION['customer_id'])) {

    $_SESSION['booking_redirect'] = 'book_tour.php?id=' . $id;

    header("Location: account_required.php?redirect=book_tour.php&id=" . $id);
    exit;
}


// Retrieve registered customer details
$customerStmt = $conn->prepare("
    SELECT id, full_name, email, phone
    FROM customers
    WHERE id = :id
    LIMIT 1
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

$accountName = $customer['full_name'];
$accountEmail = $customer['email'];
$accountPhone = $customer['phone'] ?? '';


// Convert package duration into days
function getDurationDays($duration) {

    $duration = strtolower(trim((string)$duration));

    if (preg_match('/(\d+)\s*(week|weeks|wk|wks)\b/', $duration, $matches)) {
        return (int)$matches[1] * 7;
    }

    if (preg_match('/(\d+)\s*(day|days|d)\b/', $duration, $matches)) {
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

    // Existing ready-made package bookings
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

    $existingBookings = $tourStmt->fetchAll(PDO::FETCH_ASSOC);


    // Existing custom package bookings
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


    // Combine both booking types
    $allBookings = array_merge(
        $existingBookings,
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

        // Check whether the date ranges overlap
        if (
            $newStartDate <= $existingEndDate &&
            $existingStartDate <= $newEndDate
        ) {
            return true;
        }
    }

    return false;
}


// Retrieve selected active package
$stmt = $conn->prepare("
    SELECT *
    FROM tours
    WHERE id = :id
      AND is_active = TRUE
");

$stmt->execute([
    ':id' => $id
]);

$package = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$package) {
    die("Package not found. Please return to the Packages page.");
}


// Initialize booking form values
$message = "";
$messageType = "";
$bookingSuccessful = false;

$name = $accountName;
$email = $accountEmail;
$phone = $accountPhone;
$travelers = "";
$travel_date = "";


// CSRF token
if (empty($_SESSION['booking_csrf_token'])) {
    $_SESSION['booking_csrf_token'] = bin2hex(random_bytes(32));
}


// Handle booking form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Verify CSRF token
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals(
            $_SESSION['booking_csrf_token'],
            $_POST['csrf_token']
        )
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }


    // Always use customer information from the database
    $name = $accountName;
    $email = $accountEmail;


    // Use saved phone number or accept it if the account has none
    if ($accountPhone !== '') {
        $phone = $accountPhone;
    } else {
        $phone = trim($_POST['phone'] ?? '');
    }


    $travelers = filter_var(
        $_POST['travelers'] ?? '',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $travel_date = trim($_POST['travel_date'] ?? '');

    $valid_date = DateTime::createFromFormat(
        '!Y-m-d',
        $travel_date
    );


    // Validate booking details
    if (
        strlen($name) >= 2 &&
        strlen($name) <= 100 &&
        filter_var($email, FILTER_VALIDATE_EMAIL) &&
        strlen($email) <= 150 &&
        preg_match('/^[0-9+\-\s()]{7,20}$/', $phone) &&
        $travelers !== false &&
        $travelers <= 50 &&
        $valid_date &&
        $valid_date->format('Y-m-d') === $travel_date &&
        $travel_date >= date('Y-m-d')
    ) {

        try {

            $conn->beginTransaction();


            // Check for overlapping booking dates
            $newDurationDays = getDurationDays(
                $package['duration']
            );

            $hasConflict = hasOverlappingBooking(
                $conn,
                $email,
                $travel_date,
                $newDurationDays
            );


            if ($hasConflict) {

                $conn->rollBack();

                $message = "You already have another booking that overlaps with these travel dates. Please choose a different travel date.";

                $messageType = "error";

            } else {

                // Save phone number if customer account has no phone
                if ($accountPhone === '') {

                    $updatePhone = $conn->prepare("
                        UPDATE customers
                        SET phone = :phone
                        WHERE id = :id
                    ");

                    $updatePhone->execute([
                        ':phone' => $phone,
                        ':id' => $_SESSION['customer_id']
                    ]);
                }


                // Insert new ready-made package booking
                $stmt = $conn->prepare("
                    INSERT INTO tour_bookings
                    (
                        tour_id,
                        customer_name,
                        email,
                        phone,
                        travelers,
                        travel_date,
                        status
                    )
                    VALUES
                    (
                        :tour_id,
                        :name,
                        :email,
                        :phone,
                        :travelers,
                        :travel_date,
                        'Pending'
                    )
                ");

                $stmt->execute([
                    ':tour_id' => $id,
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':travelers' => $travelers,
                    ':travel_date' => $travel_date
                ]);


                $conn->commit();

                $bookingSuccessful = true;

                // Prevent accidental duplicate form submission
                $_SESSION['booking_csrf_token'] = bin2hex(
                    random_bytes(32)
                );
            }

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            error_log($e->getMessage());

            $message = "Unable to submit your booking. Please try again.";

            $messageType = "error";
        }

    } else {

        $message = "Please enter valid details in all fields.";

        $messageType = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo $bookingSuccessful ? 'Booking Confirmation' : 'Book Tour'; ?>
        | WAD Travels
    </title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f7f4f8;
            color: #30203b;
        }

        .container {
            max-width: 600px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        h2 {
            color: #45174b;
            margin-top: 0;
        }

        .tour-info {
            background: #faf3fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            line-height: 1.7;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        input[readonly] {
            background: #f1edf2;
            color: #555;
            cursor: not-allowed;
        }

        button {
            margin-top: 22px;
            padding: 12px 22px;
            background: #45174b;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background: #63236b;
        }

        .message {
            margin-bottom: 15px;
            padding: 12px;
            border-radius: 6px;
        }

        .error {
            color: #721c24;
            background: #f8d7da;
        }

        .back-link {
            display: inline-block;
            margin-left: 12px;
            color: #45174b;
            text-decoration: none;
        }

        .account-note {
            background: #f1edf2;
            padding: 12px;
            border-radius: 6px;
            color: #555;
            font-size: 13px;
            margin-bottom: 15px;
        }

        /* Booking Confirmation Screen */

        .confirmation-container {
            max-width: 650px;
            margin: 60px auto;
            background: white;
            padding: 45px 35px;
            border-radius: 15px;
            box-shadow: 0 5px 22px rgba(69, 23, 75, 0.10);
            text-align: center;
        }

        .success-icon {
            width: 75px;
            height: 75px;
            background: #e4f5e9;
            color: #27834b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 42px;
            font-weight: bold;
            margin: 0 auto 22px;
        }

        .confirmation-container h1 {
            color: #45174b;
            font-size: 27px;
            margin-bottom: 22px;
        }

        .confirmation-container p {
            color: #62576a;
            font-size: 15px;
            line-height: 1.8;
            margin-bottom: 17px;
        }

        .confirmation-button {
            display: inline-block;
            margin-top: 15px;
            padding: 13px 25px;
            background: #45174b;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            transition: 0.3s;
        }

        .confirmation-button:hover {
            background: #63236b;
            color: white;
        }

        .confirmation-logo {
            color: #45174b;
            font-size: 19px;
            font-weight: bold;
            margin-bottom: 28px;
        }

        .confirmation-logo span {
            color: #d66ba0;
        }

        @media (max-width: 600px) {

            body {
                padding: 15px;
            }

            .confirmation-container {
                margin: 25px auto;
                padding: 35px 22px;
            }

            .confirmation-container h1 {
                font-size: 23px;
            }
        }

    </style>

</head>

<body>

<?php if ($bookingSuccessful): ?>

    <div class="confirmation-container">

        <div class="confirmation-logo">
            Tra<span>vels</span>
        </div>

        <div class="success-icon">
            &#10003;
        </div>

        <h1>Booking Request Submitted!</h1>

        <p>
            Thank you for choosing Travels. Our team will review your booking
            request and verify the submitted details.
        </p>

        <p>
            If any information needs clarification or correction, our team
            may contact you using the contact details provided.
        </p>

        <p>
            Once your booking is approved, you will be able to proceed with
            the payment process through your account.
        </p>

        <a href="my_account.php" class="confirmation-button">
            Go to My Account
        </a>

    </div>

<?php else: ?>

    <div class="container">

        <h2>Book Your Tour</h2>

        <div class="tour-info">

            <strong>
                <?php echo htmlspecialchars($package['title']); ?>
            </strong>

            <br>

            Destination:
            <?php echo htmlspecialchars($package['country']); ?>

            <br>

            Price:
            $<?php echo number_format((float)$package['price'], 2); ?>
            per person

            <br>

            Duration:
            <?php echo htmlspecialchars($package['duration']); ?>

        </div>


        <?php if ($message !== ""): ?>

            <p class="message <?php echo htmlspecialchars($messageType); ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>

        <?php endif; ?>


        <div class="account-note">

            Your account information is automatically filled in.

            <?php if ($accountPhone === ''): ?>

                Please enter your phone number once. It will be saved
                to your account for future bookings.

            <?php else: ?>

                Your name, email and phone number are taken from your account.

            <?php endif; ?>

        </div>


        <form method="POST">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION['booking_csrf_token']); ?>"
            >

            <input
                type="hidden"
                name="tour_id"
                value="<?php echo (int)$id; ?>"
            >


            <label>Your Name</label>

            <input
                type="text"
                name="customer_name"
                value="<?php echo htmlspecialchars($name); ?>"
                readonly
            >


            <label>Email Address</label>

            <input
                type="email"
                name="email"
                value="<?php echo htmlspecialchars($email); ?>"
                readonly
            >


            <label>Contact Number</label>

            <input
                type="tel"
                name="phone"
                placeholder="e.g. 03001234567"
                pattern="[0-9+\-\s()]{7,20}"
                title="Enter a valid contact number"
                value="<?php echo htmlspecialchars($phone); ?>"
                <?php echo ($accountPhone !== '') ? 'readonly' : 'required'; ?>
            >


            <label>Number of Travelers</label>

            <input
                type="number"
                name="travelers"
                min="1"
                max="50"
                placeholder="Enter number of travelers"
                value="<?php echo htmlspecialchars((string)$travelers); ?>"
                required
            >


            <label>Travel Date</label>

            <input
                type="date"
                name="travel_date"
                min="<?php echo date('Y-m-d'); ?>"
                value="<?php echo htmlspecialchars($travel_date); ?>"
                required
            >


            <button type="submit">
                Submit Booking
            </button>

            <a class="back-link" href="packagedetail.php?id=<?php echo (int)$id; ?>">
                Back to Package
            </a>

        </form>

    </div>

<?php endif; ?>

</body>
</html>
