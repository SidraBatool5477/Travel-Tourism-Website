
<?php
session_start();

require_once __DIR__ . '/db_connect.php';

$isLoggedIn = isset($_SESSION['customer_id']);

$name = '';
$email = '';
$phone = '';


// Retrieve logged-in customer details
if ($isLoggedIn) {

    $stmt = $conn->prepare("
        SELECT full_name, email, phone
        FROM customers
        WHERE id = :id
        LIMIT 1
    ");

    $stmt->execute([
        ':id' => $_SESSION['customer_id']
    ]);

    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer) {
        die("Customer account not found. Please log in again.");
    }

    $name = $customer['full_name'];
    $email = $customer['email'];
    $phone = $customer['phone'] ?? '';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Your Package | Ticket Plan</title>

    <link rel="stylesheet" href="style.css">

    <link rel="stylesheet" href="custompackage.css">

</head>

<body>

    <!-- Navigation Bar -->

    <nav class="navbar navbar-expand-sm">

        <div class="container-fluid">

            <a class="navbar-brand" href="WADproject.php">
                Tra<span style="color: rgb(128, 0, 51)">vels</span>
            </a>

            <ul class="nav justify-content-end">

                <li class="nav-item">
                    <a href="WADproject.php" class="nav-link active">Home</a>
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

            </ul>

        </div>

    </nav>


    <!-- Page Banner -->

    <section class="custom-banner">

        <p class="small-heading">DESIGN YOUR DREAM TRIP</p>

        <h1>Create Your Own Travel Package</h1>

        <p>
            Choose your preferences and plan a trip that is perfect for you.
        </p>

    </section>


    <!-- Custom Package Form -->

    <section class="custom-form-section">

        <div class="form-heading">

            <p class="small-heading">PERSONALIZE YOUR JOURNEY</p>

            <h2>Tell Us About Your Trip</h2>

            <p>
                Fill in the details below to create your own travel package.
            </p>

        </div>


        <form id="packageForm"
              action="save_booking.php"
              method="POST"
              target="_self">

            <?php if ($isLoggedIn): ?>

                <div class="account-note">
                    Your account information has been automatically filled in.

                    <?php if ($phone === ''): ?>

                        Please enter your phone number.
                        It will be saved for future bookings.

                    <?php else: ?>

                        Your name, email and phone number are taken from your account.

                    <?php endif; ?>

                </div>

            <?php else: ?>

                <div class="account-note">
                    You can create a custom package without creating an account.
                </div>

            <?php endif; ?>


            <div class="form-row">

                <div class="form-group">

                    <label for="name">Your Name</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Enter your name"
                        minlength="2"
                        maxlength="100"
                        value="<?php echo htmlspecialchars($name); ?>"
                        <?php echo $isLoggedIn ? 'readonly' : 'required'; ?>
                    >

                </div>


                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        maxlength="150"
                        value="<?php echo htmlspecialchars($email); ?>"
                        <?php echo $isLoggedIn ? 'readonly' : 'required'; ?>
                    >

                </div>

            </div>


            <div class="form-row">

                <div class="form-group">

                    <label for="phone">Contact Number</label>

                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        placeholder="e.g. 03001234567"
                        pattern="[0-9+\-\s()]{7,20}"
                        title="Enter a valid contact number"
                        value="<?php echo htmlspecialchars($phone); ?>"
                        <?php echo ($isLoggedIn && $phone !== '') ? 'readonly' : 'required'; ?>
                    >

                </div>


                <div class="form-group">

                    <label for="destination">Choose Destination</label>

                    <select id="destination" name="destination" required>

                        <option value="">Select Destination</option>

                        <option value="Pakistan">Pakistan</option>
                        <option value="Australia">Australia</option>
                        <option value="Brazil">Brazil</option>
                        <option value="Canada">Canada</option>
                        <option value="China">China</option>
                        <option value="Egypt">Egypt</option>
                        <option value="France">France</option>
                        <option value="India">India</option>
                        <option value="Italy">Italy</option>
                        <option value="Japan">Japan</option>
                        <option value="Thailand">Thailand</option>
                        <option value="Turkiye">Turkiye</option>

                    </select>

                </div>

            </div>


            <div class="form-row">

                <div class="form-group">

                    <label for="tripType">Travel Type</label>

                    <select id="tripType" name="tripType" required>

                        <option value="">Select Travel Type</option>

                        <option>Family Trip</option>
                        <option>Romantic Getaway</option>
                        <option>Adventure Trip</option>
                        <option>Nature Retreat</option>
                        <option>Solo Travel</option>
                        <option>Friends Trip</option>

                    </select>

                </div>


                <div class="form-group">

                    <label for="duration">Trip Duration</label>

                    <select id="duration" name="duration" required>

                        <option value="">Select Duration</option>

                        <option>1 - 3 Days</option>
                        <option>4 - 6 Days</option>
                        <option>7 - 10 Days</option>
                        <option>10 - 20 Days</option>

                    </select>

                </div>

            </div>


            <div class="form-row">

                <div class="form-group">

                    <label for="travelers">Number of Travelers</label>

                    <input
                        type="number"
                        id="travelers"
                        name="travelers"
                        min="1"
                        max="50"
                        placeholder="Enter number of travelers"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="budget">Your Budget (USD)</label>

                    <select id="budget" name="budget" required>

                        <option value="">Select Your Budget</option>

                        <option>Under $500</option>
                        <option>$500 - $1000</option>
                        <option>$1000 - $2000</option>
                        <option>Above $2000</option>

                    </select>

                </div>

            </div>


            <div class="form-group">

                <label for="date">Preferred Travel Date</label>

                <input
                    type="date"
                    id="date"
                    name="date"
                    required
                >

            </div>


            <div class="form-group">

                <label for="preferences">Additional Preferences</label>

                <textarea
                    id="preferences"
                    name="preferences"
                    rows="4"
                    placeholder="Tell us about your interests or special requirements..."
                    required
                ></textarea>

            </div>


            <button type="submit" class="btn submit-btn">
                Create My Package
            </button>

        </form>


        <!-- Package Summary -->

        <div id="packageResult">

            <h2>Your Custom Package</h2>

            <p id="resultDetails"></p>

            <a href="WADTravelsContact.php" class="btn">
                Contact Us
            </a>

        </div>

    </section>


    <!-- Footer -->

    <footer class="footer">

        <div class="footer-row">

            <div class="footer-about">

                <h3 style="color: rgba(188, 126, 151, 1);">
                    Travels
                </h3>

                <p>
                    Explore beautiful destinations around the world with us
                    and make every journey unforgettable.
                </p>

            </div>


            <div class="footer-links">

                <h4 style="color: rgba(188, 126, 151, 1);">
                    Quick Links
                </h4>

                <a href="WADproject.php">Home</a>
                <a href="packages.php">Packages</a>
                <a href="WADTravelsCategories.html">Categories</a>
                <a href="about.html">About Us</a>
                <a href="WADTravelsContact.php">Contact</a>

            </div>


            <div class="footer-contact">

                <h4 style="color: rgba(188, 126, 151, 1);">
                    Contact Us
                </h4>

                <p>Email: info@travels.com</p>
                <p>Phone: +92 300 1234567</p>
                <p>Location: Islamabad, Pakistan</p>

            </div>

        </div>


        <div class="footer-bottom">

            <p class="copyright">
                &copy; 2026 Travels. All rights reserved.
            </p>

        </div>

    </footer>


    <script>

        // Set minimum travel date to today

        let dateInput = document.getElementById("date");

        let today = new Date();

        let year = today.getFullYear();

        let month = String(today.getMonth() + 1).padStart(2, "0");

        let day = String(today.getDate()).padStart(2, "0");

        dateInput.min = year + "-" + month + "-" + day;

    </script>

</body>

</html>
