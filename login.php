
<?php
session_start();
require_once __DIR__ . '/db_connect.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($fullname === '' || $email === '' || $password === '') {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        try {
            $stmt = $conn->prepare("
                SELECT id, full_name, email, password, is_active
                FROM customers
                WHERE LOWER(email) = LOWER(:email)
                LIMIT 1
            ");

            $stmt->execute([':email' => $email]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$customer ||
                strcasecmp($customer['full_name'], $fullname) !== 0 ||
                !password_verify($password, $customer['password'])
            ) {
                $error = "Invalid name, email, or password.";
            } elseif (
                !in_array($customer['is_active'], [true, 1, '1', 't', 'true'], true)
            ) {
                $error = "Your account is inactive. Please contact support.";
            } else {

                // Save the customer's login session
                session_regenerate_id(true);

                $_SESSION['customer_id'] = $customer['id'];
                $_SESSION['customer_name'] = $customer['full_name'];
                $_SESSION['customer_email'] = $customer['email'];

                // Get the originally requested page
                $redirect = $_SESSION['booking_redirect'] ?? 'WADproject.php';

                $allowedPages = [
                    'custompackage.php',
                    'book_tour.php',
                    'packages.php',
                    'WADproject.php'
                ];

                // Validate destination and preserve selected tour ID
                $destination = 'WADproject.php';

                if (in_array($redirect, $allowedPages, true)) {

                    $destination = $redirect;

                } elseif (
                    preg_match('/^book_tour\.php\?id=([1-9][0-9]*)$/', $redirect, $matches)
                ) {

                    $tourId = filter_var(
                        $matches[1],
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                    if ($tourId !== false) {
                        $destination = 'book_tour.php?id=' . $tourId;
                    }
                }

                unset($_SESSION['booking_redirect']);

                header("Location: " . $destination);
                exit;
            }

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = "Login failed. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Travels</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #f7f5f8;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 5%;
            background-color: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .navbar-brand {
            color: #2a1333;
            font-size: 30px;
            font-weight: bold;
            text-decoration: none;
        }

        .navbar-brand span {
            color: rgb(128, 0, 51);
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 22px;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-size: 15px;
            font-weight: bold;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: rgb(128, 0, 51);
        }

        .login-section {
            max-width: 1100px;
            min-height: 550px;
            margin: 45px auto 55px;
            padding: 35px;
            display: flex;
            justify-content: center;
            align-items: center;
            background:
                linear-gradient(rgba(43,18,76,0.55), rgba(128,0,51,0.55)),
                url("https://images.unsplash.com/photo-1501785888041-af3ef285b470?auto=format&fit=crop&w=1600&q=85");
            background-size: cover;
            background-position: center;
            border-radius: 12px;
        }

        .login-box {
            background: white;
            width: 100%;
            max-width: 450px;
            padding: 45px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }

        .login-box h2 {
            text-align: center;
            color: #2a1333;
            margin-bottom: 12px;
            font-size: 28px;
        }

        .login-box .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 30px;
        }

        .input-group {
            margin-bottom: 22px;
        }

        .input-group label {
            display: block;
            margin-bottom: 9px;
            color: #333;
            font-weight: bold;
        }

        .input-group input {
            width: 100%;
            padding: 13px;
            border: 1px solid #ccc;
            border-radius: 6px;
            outline: none;
            font-size: 15px;
        }

        .input-group input:focus {
            border-color: rgb(128,0,51);
        }

        .password-field {
            display: flex;
            gap: 8px;
        }

        .password-field input {
            flex: 1;
            min-width: 0;
        }

        .show-btn {
            padding: 0 10px;
            border: 1px solid #ccc;
            background: white;
            border-radius: 6px;
            cursor: pointer;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 25px;
            color: #555;
        }

        .login-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(to right, #531e63, rgb(128,0,51));
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .login-btn:hover {
            background: linear-gradient(to right, #531e63, rgb(128,0,51));
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        #message {
            text-align: center;
            color: #666;
            margin-top: 18px;
            font-size: 14px;
        }

        .error-message {
            color: #b00020;
            text-align: center;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .signup-link {
            text-align: center;
            margin-top: 25px;
            color: #666;
        }

        .signup-link a {
            color: rgb(128,0,51);
            font-weight: bold;
            text-decoration: none;
        }

        footer {
            background-color: #2a1333;
            color: white;
            text-align: center;
            padding: 20px;
        }

        @media (max-width: 750px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
                gap: 12px;
            }

            .login-section {
                margin: 30px 15px 40px;
                padding: 20px;
            }

            .login-box {
                padding: 30px 22px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <a href="WADproject.php" class="navbar-brand">
            Tra<span>vels</span>
        </a>

        <ul class="nav-links">
            <li><a href="WADproject.php">Home</a></li>
            <li><a href="packages.php">Packages</a></li>
            <li><a href="WADTravelsCategories.html">Categories</a></li>
            <li><a href="WADTravelsContact.php">Contact</a></li>
            <li><a href="about.html">About Us</a></li>
        </ul>
    </nav>

    <section class="login-section">

        <div class="login-box">
            <h2>Welcome Back!</h2>
            <p class="subtitle">Login to explore the world with us.</p>

            <form id="loginForm" method="POST" action="login.php">

                <?php if ($error !== ''): ?>
                    <p class="error-message">
                        <?php echo htmlspecialchars($error); ?>
                    </p>
                <?php endif; ?>

                <div class="input-group">
                    <label for="fullname">Full Name</label>
                    <input
                        type="text"
                        id="fullname"
                        name="fullname"
                        placeholder="Enter your full name"
                        value="<?php echo htmlspecialchars($_POST['fullname'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="input-group">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="input-group">
                    <label for="password">Password</label>

                    <div class="password-field">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                        >

                        <button type="button" class="show-btn" id="showPassword">
                            Show
                        </button>
                    </div>
                </div>

                <div class="remember">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">Remember Me</label>
                </div>

                <button type="submit" class="login-btn">Login</button>

            </form>

            <p class="signup-link">
                Don't have an account?
                <a href="signup.php">Create New Account</a>
            </p>
        </div>

    </section>

    <footer>
        <p>© 2026 Travels | Explore the World with Us</p>
    </footer>

    <script>
        const password = document.getElementById("password");
        const showPassword = document.getElementById("showPassword");

        showPassword.addEventListener("click", function() {
            if (password.type === "password") {
                password.type = "text";
                showPassword.innerText = "Hide";
            } else {
                password.type = "password";
                showPassword.innerText = "Show";
            }
        });
    </script>

</body>
</html>
