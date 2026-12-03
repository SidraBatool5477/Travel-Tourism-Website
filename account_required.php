
<?php
session_start();


// Validate requested destination
$redirect = $_GET['redirect'] ?? 'packages.php';

$allowedPages = [
    'custompackage.php',
    'book_tour.php',
    'packages.php'
];

if (!in_array($redirect, $allowedPages, true)) {
    $redirect = 'packages.php';
}


// Preserve selected tour ID for ready-made bookings
if ($redirect === 'book_tour.php') {

    $tourId = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($tourId === false) {
        $redirect = 'packages.php';
    } else {
        $redirect .= '?id=' . $tourId;
    }
}


// If customer is already logged in, continue to requested page
if (isset($_SESSION['customer_id'])) {

    header("Location: " . $redirect);
    exit;
}


// Save destination for after login
$_SESSION['booking_redirect'] = $redirect;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Account Required | Travels</title>

    <link rel="stylesheet" href="style.css">

    <style>

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f4f7;
            font-family: Arial, sans-serif;
        }

        .account-container {
            width: 90%;
            max-width: 520px;
            padding: 45px 35px;
            text-align: center;
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(69, 23, 75, 0.12);
        }

        .account-icon {
            font-size: 48px;
            color: #812855;
            margin-bottom: 15px;
        }

        .account-container h1 {
            color: #45174b;
            font-size: 27px;
            margin-bottom: 15px;
        }

        .account-container p {
            color: #666;
            line-height: 1.7;
            margin-bottom: 28px;
        }

        .account-buttons {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .account-buttons a {
            display: block;
            padding: 13px 20px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
            transition: 0.3s;
        }

        .signup-button {
            background: #45174b;
            color: white;
        }

        .signup-button:hover {
            background: #812855;
            color: white;
        }

        .login-button {
            border: 2px solid #45174b;
            color: #45174b;
        }

        .login-button:hover {
            background: #45174b;
            color: white;
        }

        .back-link {
            display: inline-block;
            margin-top: 25px;
            color: #812855;
            text-decoration: none;
        }

        @media (max-width: 480px) {

            .account-container {
                padding: 35px 22px;
            }

            .account-container h1 {
                font-size: 23px;
            }
        }

    </style>

</head>

<body>

    <div class="account-container">

        <div class="account-icon">✈</div>

        <h1>Account Required</h1>

        <p>
            Please create an account first to book or customize a travel package.
            If you already have an account, please log in to continue.
        </p>

        <div class="account-buttons">

            <a href="signup.php" class="signup-button">
                Create Account
            </a>

            <a href="login.php" class="login-button">
                Already Have an Account? Login
            </a>

        </div>

        <a href="packages.php" class="back-link">
            ← Back to Packages
        </a>

    </div>

</body>
</html>
