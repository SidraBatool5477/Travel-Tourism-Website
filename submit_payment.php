
<?php
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/db_connect.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: my_account.php");
    exit;
}

function showError($message) {
    echo '<!DOCTYPE html>
    <html>
    <head>
        <title>Payment Error</title>
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body style="background:#fff8fc;padding:40px;font-family:Arial,sans-serif;">
        <div class="container" style="max-width:600px;background:white;padding:30px;border-radius:10px;box-shadow:0 4px 18px rgba(142,68,173,.10);">
            <h3 style="color:#812855;">Payment Submission Error</h3>
            <p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>
            <a href="javascript:history.back()" class="btn btn-secondary">Go Back</a>
            <a href="my_account.php" class="btn btn-primary">My Account</a>
        </div>
    </body>
    </html>';
    exit;
}

// Get submitted information
$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$type = $_POST['booking_type'] ?? '';
$paymentMethod = trim($_POST['payment_method'] ?? '');
$transactionId = trim($_POST['transaction_id'] ?? '');

$customerEmail = $_SESSION['customer_email'] ?? '';

$allowedTypes = ['tour', 'custom'];

$allowedMethods = [
    'JazzCash',
    'Easypaisa',
    'Bank Transfer',
    'Pay at Office'
];

// Validate basic information
if (!$bookingId || !in_array($type, $allowedTypes, true)) {
    showError("Invalid booking information.");
}

if ($customerEmail === '') {
    showError("Your account information is missing. Please log in again.");
}

if (!in_array($paymentMethod, $allowedMethods, true)) {
    showError("Please select a valid payment method.");
}

if (strlen($transactionId) > 150) {
    showError("Transaction ID cannot exceed 150 characters.");
}

$isOfficePayment = ($paymentMethod === 'Pay at Office');

// Online payments require a transaction ID.
// Receipt upload is optional.
if (!$isOfficePayment && $transactionId === '') {
    showError("Please enter your Transaction ID.");
}

// Select the correct booking table
$table = ($type === 'tour') ? 'tour_bookings' : 'custom_bookings';

$uploadedFilePath = null;
$oldReceiptPath = null;

try {

    // Find booking belonging to the logged-in customer
    $stmt = $conn->prepare("
        SELECT
            id,
            email,
            status,
            final_price,
            payment_status,
            payment_receipt
        FROM $table
        WHERE id = :id
        AND LOWER(TRIM(email)) = LOWER(TRIM(:email))
        LIMIT 1
    ");

    $stmt->execute([
        ':id' => $bookingId,
        ':email' => $customerEmail
    ]);

    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        showError("Booking not found or it does not belong to your account.");
    }

    // Only approved bookings can be paid
    if (strtolower(trim($booking['status'])) !== 'approved') {
        showError("Your booking must be approved before payment.");
    }

    // Allow new payment or resubmission after rejection
    $currentPaymentStatus = strtolower(
        trim($booking['payment_status'] ?? '')
    );

    if (!in_array($currentPaymentStatus, ['unpaid', 'rejected'], true)) {
        showError("Payment details have already been submitted or this booking is not available for payment.");
    }

    // Check final amount
    if ((float)$booking['final_price'] <= 0) {
        showError("The final payment amount is not available.");
    }

    // Store previous receipt path
    $oldReceiptPath = $booking['payment_receipt'] ?? null;

    // Prepare new receipt upload
    $receiptPath = null;

    $hasReceipt = isset($_FILES['payment_receipt']) &&
                  $_FILES['payment_receipt']['error'] !== UPLOAD_ERR_NO_FILE;

    if (!$isOfficePayment && $hasReceipt) {

        if ($_FILES['payment_receipt']['error'] !== UPLOAD_ERR_OK) {
            showError("There was an error uploading your receipt. Please try again.");
        }

        $file = $_FILES['payment_receipt'];

        // Maximum file size: 5 MB
        $maxSize = 5 * 1024 * 1024;

        if ($file['size'] > $maxSize) {
            showError("Receipt must not be larger than 5 MB.");
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            showError("Invalid uploaded file.");
        }

        // Allowed extensions and MIME types
        $allowedFiles = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'pdf' => 'application/pdf'
        ];

        $extension = strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );

        if (!array_key_exists($extension, $allowedFiles)) {
            showError("Only JPG, JPEG, PNG and PDF receipts are allowed.");
        }

        // Verify actual file MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        if (!$finfo) {
            showError("Unable to verify the uploaded receipt.");
        }

        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if ($mimeType !== $allowedFiles[$extension]) {
            showError("The uploaded file type does not match its extension.");
        }

        // Create upload directory
        $uploadDir = __DIR__ . '/uploads/payment_receipts';

        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0755, true)) {
                showError("Unable to create the receipt upload folder.");
            }
        }

        // Prevent directory listing and PHP execution
        $htaccess = $uploadDir . '/.htaccess';

        $htaccessContent = "
Options -Indexes
<FilesMatch \"\\.(php[0-9]?|phtml|phar)$\">
    Require all denied
</FilesMatch>
";

        if (file_put_contents($htaccess, $htaccessContent) === false) {
            showError("Unable to secure the receipt upload folder.");
        }

        // Generate a safe random filename
        $newFileName = bin2hex(random_bytes(16)) . '.' . $extension;

        $destination = $uploadDir . '/' . $newFileName;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            showError("Unable to save your payment receipt.");
        }

        $uploadedFilePath = $destination;

        // Save relative path in database
        $receiptPath = 'uploads/payment_receipts/' . $newFileName;
    }

    // Pay at Office does not need online transaction details
    if ($isOfficePayment) {
        $transactionId = '';
        $receiptPath = null;
    }

    // Save payment submission or resubmission
    $update = $conn->prepare("
        UPDATE $table
        SET
            payment_status = 'Submitted',
            payment_method = :method,
            transaction_id = :transaction_id,
            payment_receipt = :receipt,
            payment_submitted_at = CURRENT_TIMESTAMP,
            payment_rejection_reason = NULL,
            payment_rejected_at = NULL,
            payment_verified_at = NULL
        WHERE id = :id
        AND LOWER(TRIM(email)) = LOWER(TRIM(:email))
        AND status = 'Approved'
        AND payment_status IN ('Unpaid', 'Rejected')
    ");

    $update->execute([
        ':method' => $paymentMethod,
        ':transaction_id' => $transactionId !== '' ? $transactionId : null,
        ':receipt' => $receiptPath,
        ':id' => $bookingId,
        ':email' => $customerEmail
    ]);

    // Make sure exactly one booking was updated
    if ($update->rowCount() !== 1) {

        if ($uploadedFilePath && file_exists($uploadedFilePath)) {
            unlink($uploadedFilePath);
        }

        showError("Your payment could not be submitted. Please refresh your account and try again.");
    }

    // Delete the previous receipt only after successful submission
    if ($oldReceiptPath && $oldReceiptPath !== $receiptPath) {

        $oldFile = __DIR__ . '/' . $oldReceiptPath;

        if (is_file($oldFile)) {
            unlink($oldFile);
        }
    }

    // Redirect to confirmation page
    header("Location: payment_success.php");
    exit;

} catch (PDOException $e) {

    if ($uploadedFilePath && file_exists($uploadedFilePath)) {
        unlink($uploadedFilePath);
    }

    showError("A database error occurred. Please try again.");
}
?>
