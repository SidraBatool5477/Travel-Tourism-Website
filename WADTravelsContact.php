
<?php
require_once __DIR__ . '/db_connect.php';

$successMessage = "";
$errorMessage = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (
        strlen($name) < 2 ||
        strlen($name) > 100 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150 ||
        !in_array($subject, ['destination', 'package', 'booking', 'other'], true) ||
        strlen($message) < 10 ||
        strlen($message) > 5000
    ) {
        $errorMessage = "Please enter valid information in all fields.";
    } else {
        try {
            $sql = "INSERT INTO customer_messages
                    (name, email, subject, message)
                    VALUES
                    (:name, :email, :subject, :message)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':name' => $name,
                ':email' => $email,
                ':subject' => $subject,
                ':message' => $message
            ]);

            $successMessage = "Thank you! Your message has been sent successfully.";

        } catch (PDOException $e) {
            $errorMessage = "Unable to submit your message. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us | Travels</title>

    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&display=swap"
          rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            color: #333333;
            background-color: #efe3f5;
            line-height: 1.6;
        }

        a {
            text-decoration: none;
        }

        h1, h2, h3 {
            font-family: 'Playfair Display', Georgia, serif;
            font-weight: 700;
        }

        /* Navigation Bar */

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            padding: 10px 4%;
            background-color: #ffffff;
        }

        .navbar-brand {
            color: #2a1333;
            font-size: 30px;
            font-weight: bold;
        }

        .navbar-brand span {
            color: rgb(128, 0, 51);
        }

        .nav-links {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            list-style: none;
        }

        .nav-links a {
            color: #333333;
            font-size: 15px;
            font-weight: bold;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #2a1333;
        }

        /* Contact Page */

        .contact-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            padding: 45px 24px 65px;
        }

        .contact-heading {
            text-align: center;
            margin-bottom: 38px;
        }

        .small-heading {
            color: #a8268a;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-bottom: 6px;
        }

        .contact-heading h1 {
            color: #48205d;
            font-size: 42px;
            margin-bottom: 10px;
        }

        .contact-heading > p:last-child {
            color: #6b5a75;
            max-width: 650px;
            margin: 0 auto;
        }

        .contact-layout {
            display: grid;
            grid-template-columns: 0.9fr 1.1fr;
            gap: 30px;
            align-items: stretch;
        }

        /* Contact Information */

        .contact-info {
            background: linear-gradient(145deg, #57216e, #8b329c);
            color: #ffffff;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 6px 22px rgba(50, 20, 60, 0.12);
        }

        .contact-info h2 {
            font-size: 28px;
            margin-bottom: 14px;
        }

        .contact-description {
            color: #f0e5f5;
            font-size: 15px;
            margin-bottom: 30px;
        }

        .contact-detail {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .contact-icon {
            width: 48px;
            height: 48px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(255, 255, 255, 0.16);
            border: 1px solid rgba(255, 255, 255, 0.25);
            border-radius: 12px;
            font-size: 25px;
        }

        .contact-detail h3 {
            font-size: 17px;
            margin-bottom: 3px;
        }

        .contact-detail p {
            color: #f0e5f5;
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .contact-note {
            margin-top: 35px;
            padding: 20px;
            border-radius: 12px;
            background-color: rgba(255, 255, 255, 0.12);
        }

        .contact-note h3 {
            font-size: 19px;
            margin-bottom: 8px;
        }

        .contact-note p {
            color: #f0e5f5;
            font-size: 14px;
        }

        /* Contact Form */

        .contact-form-box {
            background-color: #ffffff;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 5px 22px rgba(50, 20, 60, 0.09);
        }

        .contact-form-box h2 {
            color: #48205d;
            font-size: 28px;
            margin-bottom: 8px;
        }

        .form-intro {
            color: #6b5a75;
            font-size: 14px;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            color: #281538;
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #ddd0e4;
            border-radius: 9px;
            background-color: #ffffff;
            color: #444444;
            font-family: Arial, sans-serif;
            font-size: 14px;
            outline: none;
            transition: 0.3s;
        }

        .form-group input,
        .form-group select {
            height: 48px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 130px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #a8268a;
            box-shadow: 0 0 0 3px rgba(214, 51, 166, 0.10);
        }

        .contact-submit {
            width: 100%;
            padding: 13px 24px;
            border: none;
            border-radius: 7px;
            background: linear-gradient(135deg, #702b8d, #d633a6);
            color: #ffffff;
            font-family: Arial, sans-serif;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            transition: 0.3s;
        }

        .contact-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(112, 43, 141, 0.25);
        }

        /* Error and Success Messages */

        .error {
            display: block;
            color: #d93025;
            font-size: 12px;
            margin-top: 5px;
        }

        .form-message {
            display: none;
            margin-top: 15px;
            padding: 12px;
            border-radius: 7px;
            font-size: 14px;
            text-align: center;
        }

        .form-message.success {
            display: block;
            background-color: #e6f6ec;
            color: #1e7e45;
            border: 1px solid #b7e1c6;
        }

        .form-message.error-msg {
            display: block;
            background-color: #fdecea;
            color: #b3261e;
            border: 1px solid #f5c2be;
        }

        /* Footer */

        .footer {
            background-color: #2e1538;
            color: #ffffff;
            padding-top: 40px;
        }

        .footer-row {
            display: flex;
            justify-content: space-around;
            gap: 40px;
            padding: 0 50px 30px;
        }

        .footer-about {
            width: 35%;
        }

        .footer-about h3 {
            font-size: 28px;
            margin-bottom: 15px;
        }

        .footer-about p {
            line-height: 1.8;
            max-width: 350px;
        }

        .footer-row h4 {
            font-size: 18px;
            margin-bottom: 15px;
        }

        .footer-links {
            margin-right: 100px;
            display: flex;
            flex-direction: column;
        }

        .footer-links a {
            color: #ffffff;
            margin-bottom: 10px;
        }

        .footer-links a:hover {
            text-decoration: underline;
        }

        .footer-contact p {
            margin-bottom: 10px;
        }

        .footer-bottom {
            text-align: center;
            border-top: 1px solid rgba(255, 255, 255, 0.3);
            padding: 15px 0 5px;
        }

        .footer-bottom p {
            margin-bottom: 10px;
        }

        /* Responsive */

        @media (max-width: 800px) {
            .contact-layout {
                grid-template-columns: 1fr;
            }

            .contact-heading h1 {
                font-size: 34px;
            }

            .contact-info,
            .contact-form-box {
                padding: 25px;
            }

            .footer-row {
                flex-direction: column;
                padding: 0 25px 30px;
            }

            .footer-about {
                width: 100%;
            }

            .footer-links {
                margin-right: 0;
            }
        }

        @media (max-width: 480px) {
            .contact-wrapper {
                padding: 30px 16px 45px;
            }

            .contact-heading h1 {
                font-size: 30px;
            }

            .contact-info h2,
            .contact-form-box h2 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

    <!-- Navigation Bar -->

    <header class="navbar">
        <a href="WADproject.php" class="navbar-brand">Tra<span>vels</span></a>

        <ul class="nav-links">
            <li><a href="WADproject.php">Home</a></li>
            <li><a href="packages.php">Packages</a></li>
            <li><a href="WADTravelsCategories.html">Categories</a></li>
            <li><a href="WADTravelsContact.php" class="active">Contact</a></li>
            <li><a href="about.html">About Us</a></li>
        </ul>
    </header>

    <!-- Contact Page -->

    <main class="contact-wrapper">

        <section class="contact-heading">
            <p class="small-heading">WE WOULD LOVE TO HEAR FROM YOU</p>
            <h1>Contact Us</h1>
            <p>Have a question about your next adventure? We are here to help you plan your journey.</p>
        </section>

        <section class="contact-layout">

            <!-- Contact Information -->

            <div class="contact-info">
                <h2>Let's Talk Travel!</h2>

                <p class="contact-description">
                    Whether you need help choosing a destination,
                    understanding a travel package, or planning your
                    next trip, feel free to get in touch with us.
                </p>

                <div class="contact-detail">
                    <div class="contact-icon">&#9993;</div>
                    <div>
                        <h3>Email Us</h3>
                        <p>info@travels.com</p>
                    </div>
                </div>

                <div class="contact-detail">
                    <div class="contact-icon">&#9742;</div>
                    <div>
                        <h3>Call Us</h3>
                        <p>+92 300 1234567</p>
                    </div>
                </div>

                <div class="contact-detail">
                    <div class="contact-icon">&#9906;</div>
                    <div>
                        <h3>Our Location</h3>
                        <p>Islamabad, Pakistan</p>
                    </div>
                </div>

                <div class="contact-note">
                    <h3>Your Journey Starts Here!</h3>
                    <p>Tell us where you want to go, and let us help you plan your next memorable trip.</p>
                </div>
            </div>

            <!-- Contact Form -->

            <div class="contact-form-box">
                <h2>Send Us a Message</h2>
                <p class="form-intro">Fill out the form below and share your travel questions with us.</p>

                <form id="contactForm" method="POST"
                      action="WADTravelsContact.php" novalidate>

                    <div class="form-group">
                        <label for="name">Full Name</label>
                        <input type="text" id="name" name="name"
                               placeholder="Enter your full name"
                               minlength="2" maxlength="100" required>
                        <small class="error" id="nameError"></small>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email"
                               placeholder="Enter your email address"
                               maxlength="150" required>
                        <small class="error" id="emailError"></small>
                    </div>

                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <select id="subject" name="subject" required>
                            <option value="" disabled selected>Select a subject</option>
                            <option value="destination">Destination Information</option>
                            <option value="package">Travel Packages</option>
                            <option value="booking">Booking Inquiry</option>
                            <option value="other">Other Questions</option>
                        </select>
                        <small class="error" id="subjectError"></small>
                    </div>

                    <div class="form-group">
                        <label for="message">Your Message</label>
                        <textarea id="message" name="message" rows="5"
                                  placeholder="Write your message here..."
                                  minlength="10" maxlength="5000"
                                  required></textarea>
                        <small class="error" id="messageError"></small>
                    </div>

                    <button type="submit" class="contact-submit">
                        Send Message
                    </button>

                    <div id="formMessage" class="form-message
                        <?php echo $successMessage ? 'success' : ($errorMessage ? 'error-msg' : ''); ?>">
                        <?php
                        echo htmlspecialchars($successMessage ?: $errorMessage);
                        ?>
                    </div>

                </form>
            </div>

        </section>

    </main>

    <!-- Footer -->

    <footer class="footer">
        <div class="footer-row">

            <div class="footer-about">
                <h3 style="color: rgba(188, 126, 151, 1);">Travels</h3>
                <p>Explore beautiful destinations around the world with us and make every journey unforgettable.</p>
            </div>

            <div class="footer-links">
                <h4 style="color: rgba(188, 126, 151, 1);">Quick Links</h4>
                <a href="WADproject.php">Home</a>
                <a href="packages.php">Packages</a>
                <a href="WADTravelsCategories.html">Categories</a>
                <a href="about.html">About Us</a>
                <a href="WADTravelsContact.php">Contact</a>
            </div>

            <div class="footer-contact">
                <h4 style="color: rgba(188, 126, 151, 1);">Contact Us</h4>
                <p>Email: info@travels.com</p>
                <p>Phone: +92 300 1234567</p>
                <p>Location: Islamabad, Pakistan</p>
            </div>

        </div>

        <div class="footer-bottom">
            <p>&copy; <span id="year">2026</span> Travels. All rights reserved.</p>
        </div>
    </footer>

    <script>
        var form = document.getElementById("contactForm");
        var formMessage = document.getElementById("formMessage");

        form.addEventListener("submit", function (event) {

            var name = document.getElementById("name").value.trim();
            var email = document.getElementById("email").value.trim();
            var subject = document.getElementById("subject").value;
            var message = document.getElementById("message").value.trim();

            var isValid = true;

            document.getElementById("nameError").textContent = "";
            document.getElementById("emailError").textContent = "";
            document.getElementById("subjectError").textContent = "";
            document.getElementById("messageError").textContent = "";

            formMessage.textContent = "";
            formMessage.className = "form-message";

            if (name.length < 2 || name.length > 100) {
                document.getElementById("nameError").textContent =
                    "Name must be between 2 and 100 characters.";
                isValid = false;
            }

            if (email === "") {
                document.getElementById("emailError").textContent =
                    "Please enter your email.";
                isValid = false;
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                document.getElementById("emailError").textContent =
                    "Please enter a valid email.";
                isValid = false;
            }

            if (subject === "") {
                document.getElementById("subjectError").textContent =
                    "Please select a subject.";
                isValid = false;
            }

            if (message.length < 10 || message.length > 5000) {
                document.getElementById("messageError").textContent =
                    "Message must be between 10 and 5000 characters.";
                isValid = false;
            }

            if (!isValid) {
                event.preventDefault();
                formMessage.textContent = "Please fix the errors above.";
                formMessage.className = "form-message error-msg";
            }
        });

        document.getElementById("year").textContent =
            new Date().getFullYear();
    </script>

</body>
</html>
