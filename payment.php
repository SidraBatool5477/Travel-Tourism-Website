
<?php
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/db_connect.php';

$customerEmail = $_SESSION['customer_email'] ?? '';

$type = $_GET['type'] ?? '';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || !in_array($type, ['tour', 'custom'], true)) {
    die("Invalid booking details.");
}

if ($type === 'tour') {
    $stmt = $conn->prepare("
        SELECT
            tb.id,
            tb.customer_name,
            tb.email,
            tb.status,
            tb.final_price,
            tb.payment_status,
            tb.payment_rejection_reason,
            t.title AS booking_title
        FROM tour_bookings tb
        LEFT JOIN tours t ON tb.tour_id = t.id
        WHERE tb.id = :id
        AND LOWER(TRIM(tb.email)) = LOWER(TRIM(:email))
        LIMIT 1
    ");
} else {
    $stmt = $conn->prepare("
        SELECT
            id,
            name AS customer_name,
            email,
            status,
            final_price,
            payment_status,
            payment_rejection_reason,
            destination AS booking_title
        FROM custom_bookings
        WHERE id = :id
        AND LOWER(TRIM(email)) = LOWER(TRIM(:email))
        LIMIT 1
    ");
}

$stmt->execute([
    ':id' => $id,
    ':email' => $customerEmail
]);

$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking not found.");
}

if (strtolower($booking['status']) !== 'approved') {
    die("Payment is available only for approved bookings.");
}

$paymentStatus = strtolower(trim($booking['payment_status'] ?? ''));

if (!in_array($paymentStatus, ['unpaid', 'rejected'], true)) {
    die("This booking is not currently available for payment.");
}

$amount = (float)$booking['final_price'];

if ($amount <= 0) {
    die("The final payment amount has not been set by the admin.");
}

$isResubmission = ($paymentStatus === 'rejected');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo $isResubmission ? 'Resubmit Payment' : 'Make Payment'; ?> | Travels</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="WADproject.css">

    <style>
        body {
            background: #fff8fc;
            font-family: Arial, sans-serif;
            color: #333;
        }

        .payment-container {
            max-width: 650px;
            margin: 55px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(142,68,173,.10);
        }

        h2 {
            color: #4c215e;
            font-weight: 700;
            margin-bottom: 25px;
        }

        .booking-info {
            background: #fff3fa;
            padding: 20px;
            border-left: 4px solid #812855;
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .booking-info p {
            margin: 8px 0;
        }

        .amount {
            font-size: 27px;
            color: #812855;
            font-weight: bold;
        }

        .form-label {
            font-weight: 600;
            color: #401f4e;
        }

        .submit-btn {
            background: #812855;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 6px;
            font-weight: bold;
            width: 100%;
        }

        .submit-btn:hover {
            background: #5f2453;
            color: white;
        }

        .back-link {
            color: #812855;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .rejection-box {
            background: #fff0f0;
            border-left: 4px solid #c0392b;
            padding: 18px;
            border-radius: 8px;
            margin-bottom: 22px;
        }

        .rejection-box strong {
            color: #a52828;
        }
    </style>
</head>

<body>

<div class="payment-container">

    <h2>
        <?php echo $isResubmission ? 'Resubmit Payment Details' : 'Complete Your Payment'; ?>
    </h2>

    <?php if ($isResubmission): ?>
        <div class="rejection-box">
            <strong>Previous Payment Rejected</strong>
            <p class="mb-0 mt-2">
                <?php
                echo htmlspecialchars(
                    $booking['payment_rejection_reason'] ?: 'Your previous payment could not be verified. Please submit your payment details again.'
                );
                ?>
            </p>
        </div>
    <?php endif; ?>

    <div class="booking-info">

        <p>
            <strong>Booking ID:</strong>
            #<?php echo (int)$booking['id']; ?>
        </p>

        <p>
            <strong>Booking Type:</strong>
            <?php echo htmlspecialchars(ucfirst($type)); ?>
        </p>

        <p>
            <strong>Package / Destination:</strong>
            <?php echo htmlspecialchars($booking['booking_title'] ?? ''); ?>
        </p>

        <p><strong>Final Amount:</strong></p>

        <div class="amount">
            $<?php echo number_format($amount, 2); ?>
        </div>

    </div>

    <form action="submit_payment.php"
          method="POST"
          enctype="multipart/form-data"
          id="paymentForm">

        <input type="hidden" name="booking_id" value="<?php echo (int)$id; ?>">
        <input type="hidden" name="booking_type" value="<?php echo htmlspecialchars($type); ?>">

        <div class="mb-3">
            <label class="form-label">Select Payment Method</label>

            <select name="payment_method"
                    id="payment_method"
                    class="form-select"
                    required>

                <option value="">Select a payment method</option>
                <option value="JazzCash">JazzCash</option>
                <option value="Easypaisa">Easypaisa</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="Pay at Office">Pay at Office</option>

            </select>
        </div>

        <div id="online-payment-fields">

            <div class="mb-3">
                <label class="form-label">Transaction ID</label>

                <input type="text"
                       name="transaction_id"
                       id="transaction_id"
                       class="form-control"
                       maxlength="150"
                       placeholder="Enter your transaction reference number">
            </div>

            <div class="mb-3">
                <label class="form-label">Payment Receipt (Optional)</label>

                <input type="file"
                       name="payment_receipt"
                       id="payment_receipt"
                       class="form-control"
                       accept=".jpg,.jpeg,.png,.pdf">
            </div>

            <small class="text-muted">
                For online payments, a Transaction ID is required.
                Uploading a receipt is optional.
            </small>

        </div>

        <div id="office-message"
             class="alert alert-info"
             style="display:none;">

            You can pay at our office.
            No transaction ID or receipt is required.

        </div>

        <button type="submit" class="submit-btn">
            <?php echo $isResubmission ? 'Resubmit Payment Details' : 'Submit Payment Details'; ?>
        </button>

    </form>

    <div class="text-center mt-3">
        <a href="my_account.php" class="back-link">Back to My Account</a>
    </div>

</div>

<script>
const paymentMethod = document.getElementById('payment_method');
const onlineFields = document.getElementById('online-payment-fields');
const officeMessage = document.getElementById('office-message');
const transactionId = document.getElementById('transaction_id');
const paymentForm = document.getElementById('paymentForm');

function updatePaymentFields() {
    if (paymentMethod.value === 'Pay at Office') {
        onlineFields.style.display = 'none';
        officeMessage.style.display = 'block';
    } else {
        onlineFields.style.display = 'block';
        officeMessage.style.display = 'none';
    }
}

paymentMethod.addEventListener('change', updatePaymentFields);
updatePaymentFields();

paymentForm.addEventListener('submit', function(event) {
    if (paymentMethod.value !== 'Pay at Office' &&
        transactionId.value.trim() === '') {

        event.preventDefault();

        alert('Please enter your Transaction ID for the online payment.');
    }
});
</script>

</body>
</html>
