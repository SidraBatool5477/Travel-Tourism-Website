
<?php
session_start();
require_once __DIR__ . '/db_connect.php';

$error = '';
$success = '';

if (isset($_SESSION['signup_success'])) {
    $success = $_SESSION['signup_success'];
    unset($_SESSION['signup_success']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name = trim($_POST['fullname'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirmPassword'] ?? '';

    if (
        $full_name === '' ||
        $email === '' ||
        $phone === '' ||
        $password === '' ||
        $confirm_password === ''
    ) {

        $error = "Please fill in all fields.";

    } elseif (strlen($full_name) < 2 || strlen($full_name) > 100) {

        $error = "Name must be between 2 and 100 characters.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {

        $error = "Please enter a valid email address.";

    } elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {

        $error = "Please enter a valid phone number.";

    } elseif (strlen($password) < 8) {

        $error = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirm_password) {

        $error = "Passwords do not match.";

    } else {

        try {

            // Check whether this email is already registered.
            // Email comparison is case-insensitive.

            $stmt = $conn->prepare("
                SELECT id
                FROM customers
                WHERE LOWER(email) = LOWER(:email)
                LIMIT 1
            ");

            $stmt->execute([
                ':email' => $email
            ]);

            if ($stmt->fetch()) {

                $error = "An account with this email already exists. Please log in or use another email address.";

            } else {

                // Securely hash the password.

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // Full names are allowed to be repeated.
                // Only email addresses must be unique.

                $stmt = $conn->prepare("
                    INSERT INTO customers
                    (full_name, email, phone, password)
                    VALUES
                    (:full_name, :email, :phone, :password)
                ");

                $stmt->execute([
                    ':full_name' => $full_name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':password' => $hashed_password
                ]);

                // Preserve the requested booking page in the session.
                // Customer will continue after logging in.

                $_SESSION['signup_success'] =
                    "Your account has been created successfully! Please log in to continue with your booking.";

                header("Location: signup.php");
                exit;
            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            // PostgreSQL duplicate key error.
            if ($e->getCode() === '23505') {
                $error = "An account with this email already exists. Please log in or use another email address.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | Travels</title>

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
            color: rgb(128,0,51);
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
            color: rgb(128,0,51);
        }

        .signup-section {
            max-width: 1100px;
            min-height: 600px;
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

        .signup-box {
            background: white;
            width: 100%;
            max-width: 480px;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }

        .signup-box h2 {
            text-align: center;
            color: #2a1333;
            margin-bottom: 12px;
            font-size: 28px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 28px;
        }

        .input-group {
            margin-bottom: 19px;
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

        .signup-btn {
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

        .signup-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        #message {
            text-align: center;
            margin-top: 18px;
            font-size: 14px;
        }

        .error {
            color: #a12626;
            background: #ffe8e8;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .success {
            color: #27632c;
            background: #e8f5e9;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .login-link {
            text-align: center;
            margin-top: 23px;
            color: #666;
        }

        .login-link a {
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

            .signup-section {
                margin: 30px 15px 40px;
                padding: 20px;
            }

            .signup-box {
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

    <section class="signup-section">

        <div class="signup-box">

            <h2>Create Account</h2>

            <p class="subtitle">
                Join Travels and start your journey!
            </p>

            <?php if ($error): ?>
                <div class="error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form id="signupForm" method="POST" action="signup.php">

                <div class="input-group">
                    <label for="fullname">Full Name</label>

                    <input
                        type="text"
                        id="fullname"
                        name="fullname"
                        placeholder="Enter your full name"
                        maxlength="100"
                        required
                        value="<?php echo htmlspecialchars($_POST['fullname'] ?? ''); ?>"
                    >
                </div>

                <div class="input-group">
                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        maxlength="150"
                        required
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    >
                </div>

                <div class="input-group">
                    <label for="phone">Phone Number</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="Enter your phone number"
                        maxlength="20"
                        pattern="[0-9+\-\s()]{7,20}"
                        required
                        value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                    >
                </div>

                <div class="input-group">
                    <label for="password">Password</label>

                    <div class="password-field">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create a password"
                            minlength="8"
                            required
                        >

                        <button type="button" class="show-btn" id="showPassword">
                            Show
                        </button>
                    </div>
                </div>

                <div class="input-group">
                    <label for="confirmPassword">Confirm Password</label>

                    <input
                        type="password"
                        id="confirmPassword"
                        name="confirmPassword"
                        placeholder="Confirm your password"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit" class="signup-btn">
                    Create Account
                </button>

            </form>

            <p class="login-link">
                Already have an account?
                <a href="login.php">Login</a>
            </p>

        </div>

    </section>

    <footer>
        <p>© 2026 Travels | Explore the World with Us</p>
    </footer>

    <script>
        const password = document.getElementById("password");
        const confirmPassword = document.getElementById("confirmPassword");
        const showPassword = document.getElementById("showPassword");

        showPassword.addEventListener("click", function() {

            if (password.type === "password") {
                password.type = "text";
                confirmPassword.type = "text";
                showPassword.innerText = "Hide";
            } else {
                password.type = "password";
                confirmPassword.type = "password";
                showPassword.innerText = "Show";
            }

        });
    </script>

</body>
</html>
