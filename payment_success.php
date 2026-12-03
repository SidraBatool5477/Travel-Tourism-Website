
<?php
session_start();

if (!isset($_SESSION['customer_id'])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Payment Submitted</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #fff8fc;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .success-box {
            background: white;
            padding: 40px;
            max-width: 550px;
            width: 90%;
            text-align: center;
            border-radius: 12px;
            box-shadow: 0 4px 18px rgba(0,0,0,.08);
        }

        .success-icon {
            font-size: 55px;
            color: #28a745;
        }

        h2 {
            color: #4c215e;
            margin: 15px 0;
        }

        .btn-custom {
            background: #812855;
            color: white;
            padding: 11px 25px;
            text-decoration: none;
            border-radius: 6px;
            display: inline-block;
            margin-top: 15px;
        }

        .btn-custom:hover {
            background: #5f2453;
            color: white;
        }
    </style>
</head>

<body>

<div class="success-box">

    <div class="success-icon">✓</div>

    <h2>Payment Details Submitted!</h2>

    <p>
        Your payment details have been submitted successfully.
    </p>

    <p>
        Our admin will verify your payment.
        Your booking will be confirmed after successful verification.
    </p>

    <a href="my_account.php" class="btn-custom">
        Go to My Account
    </a>

</div>

</body>
</html>
