
<?php
require_once "db_connect.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare("
    SELECT * FROM tours
    WHERE id = :id AND is_active = TRUE
");
$stmt->execute([':id' => $id]);

$package = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$package) {
    die("Package not found. Please return to our Packages page.");
}

$title = htmlspecialchars($package['title']);
$country = htmlspecialchars($package['country']);
$price = number_format((float)$package['price'], 2);
$duration = htmlspecialchars($package['duration']);
$category = htmlspecialchars($package['category'] ?? 'Travel Package');
$description = htmlspecialchars($package['description'] ?? '');
$image = htmlspecialchars($package['image'] ?? '');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?> | WAD Travels</title>

    <style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html {
    scroll-behavior: smooth;
}

body {
    font-family: Arial, sans-serif;
    background: #faf6fa;
    color: #30203b;
}

/* NAVBAR */

.navbar {
    background-color: white;
    padding: 18px 4%;
    min-height: 72px;
    position: sticky;
    top: 0;
    z-index: 100;
}

.navbar .container-fluid {
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar-brand {
    color: #2a1333;
    font-size: 30px;
    font-weight: bold;
    text-decoration: none;
}

.navbar-brand:hover {
    color: #2a1333;
}

.navbar .nav {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    list-style: none;
    margin: 0;
    padding: 0;
}

.nav-item {
    list-style: none;
}

.nav-item .nav-link {
    display: block;
    text-decoration: none;
    color: #333;
    font-size: 15px;
    font-weight: bold;
    margin-left: 15px;
    padding: 8px 5px;
}

.nav-item .nav-link:hover,
.nav-item .nav-link.active {
    color: #2a1333;
}

/* BUTTON */

.btn {
    display: inline-block;
    background: #a82e91;
    color: white;
    text-decoration: none;
    padding: 13px 25px;
    border-radius: 6px;
    transition: 0.3s;
    border: none;
    cursor: pointer;
    font-size: 15px;
}

.btn:hover {
    background: #7f206e;
    transform: translateY(-2px);
}

/* HERO */

.details-hero {
    min-height: 480px;
    background:
        linear-gradient(rgba(35,19,48,0.72), rgba(35,19,48,0.72)),
        url("https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1600&q=80");
    background-size: cover;
    background-position: center;
    display: flex;
    align-items: center;
    padding: 60px 8%;
    color: white;
}

.hero-content h1 {
    font-size: 43px;
    margin-bottom: 12px;
}

.hero-content p {
    font-size: 17px;
}

.small-heading {
    color: #c65bb2;
    font-size: 13px;
    font-weight: bold;
    letter-spacing: 2px;
    margin-bottom: 13px;
}

/* MAIN DETAILS */

.details-section {
    padding: 65px 7%;
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 35px;
    align-items: start;
}

.details-main {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(48,32,59,0.08);
}

#packageImage {
    width: 100%;
    height: 370px;
    object-fit: cover;
    display: block;
}

.package-heading {
    padding: 25px;
    display: flex;
    justify-content: space-between;
    gap: 20px;
    align-items: center;
}

.tag {
    display: inline-block;
    background: #f7e8f5;
    color: #a82e91;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    margin-bottom: 10px;
}

.package-heading h2 {
    font-size: 27px;
}

.price {
    text-align: right;
}

.price strong {
    display: block;
    font-size: 27px;
    color: #a82e91;
}

.price span {
    font-size: 13px;
    color: #777;
}

/* QUICK INFO */

.quick-info {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    background: #faf3fa;
    margin: 0 25px;
    padding: 20px;
    border-radius: 8px;
    gap: 15px;
}

.quick-info div {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.quick-info span {
    color: #777;
    font-size: 13px;
}

.quick-info strong {
    font-size: 14px;
}

/* DETAIL BLOCKS */

.detail-block {
    padding: 28px 25px;
    border-bottom: 1px solid #eee;
}

.detail-block h2 {
    font-size: 23px;
    margin-bottom: 15px;
}

.detail-block p {
    color: #777;
    line-height: 1.8;
}

.detail-block ul {
    padding-left: 22px;
    color: #777;
    line-height: 2;
}

/* BOOKING BOX */

.booking-box {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(48,32,59,0.08);
    position: sticky;
    top: 100px;
}

.booking-box h2 {
    font-size: 25px;
    margin-bottom: 15px;
}

.booking-box > p:not(.small-heading) {
    color: #777;
    line-height: 1.7;
    margin-bottom: 22px;
}

.booking-price {
    border-top: 1px solid #eee;
    border-bottom: 1px solid #eee;
    padding: 18px 0;
    margin-bottom: 20px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.booking-price span {
    color: #777;
    font-size: 14px;
}

.booking-price strong {
    color: #a82e91;
    font-size: 29px;
}

.booking-box .btn {
    display: block;
    width: 100%;
    text-align: center;
}

.back-link {
    display: block;
    text-align: center;
    margin-top: 20px;
    color: #a82e91;
    text-decoration: none;
    font-size: 14px;
}

/* CTA */

.cta-section {
    text-align: center;
    padding: 65px 20px;
    background: #30203b;
    color: white;
}

.cta-section h2 {
    font-size: 31px;
    margin-bottom: 12px;
}

.cta-section p {
    color: #e2d8e6;
    margin-bottom: 25px;
}

/* FOOTER */

.footer {
    background-color: #2e1538;
    color: white;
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
    font-weight: bold;
    margin-bottom: 15px;
}

.footer-row h4 {
    font-size: 18px;
    margin-bottom: 15px;
}

.footer-about p {
    line-height: 1.8;
    max-width: 350px;
}

.footer-links {
    margin-right: 100px;
    display: flex;
    flex-direction: column;
}

.footer-links a {
    color: white;
    text-decoration: none;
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

.footer-bottom .copyright {
    margin-bottom: 10px;
}

/* RESPONSIVE */

@media (max-width: 900px) {
    .details-section {
        grid-template-columns: 1fr;
    }

    .booking-box {
        position: static;
    }

    .navbar .container-fluid {
        flex-direction: column;
        gap: 18px;
    }

    .navbar .nav {
        flex-wrap: wrap;
        justify-content: center;
        gap: 10px;
    }

    .footer-row {
        flex-wrap: wrap;
    }
}

@media (max-width: 600px) {
    .hero-content h1 {
        font-size: 32px;
    }

    .details-hero {
        min-height: 280px;
    }

    .details-section {
        padding: 40px 5%;
    }

    #packageImage {
        height: 240px;
    }

    .package-heading {
        flex-direction: column;
        align-items: flex-start;
    }

    .price {
        text-align: left;
    }

    .quick-info {
        grid-template-columns: 1fr;
    }

    .navbar {
        padding: 15px 4%;
    }

    .navbar .nav {
        justify-content: center;
        gap: 5px;
    }

    .navbar .nav-link {
        font-size: 13px;
        margin-left: 8px;
    }

    .footer-row {
        flex-direction: column;
        gap: 25px;
        padding: 0 25px 30px;
    }

    .footer-about {
        width: 100%;
    }

    .footer-links {
        margin-right: 0;
    }
}
    </style>
</head>

<body>

<!-- NAVBAR -->

<nav class="navbar">
    <div class="container-fluid">

        <a class="navbar-brand" href="WADproject.php">
            Tra<span style="color: rgb(128, 0, 51)">vels</span>
        </a>

        <ul class="nav">
            <li class="nav-item">
                <a href="WADproject.php" class="nav-link">Home</a>
            </li>

            <li class="nav-item">
                <a href="packages.php" class="nav-link active">Packages</a>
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


<!-- PACKAGE HERO -->

<section class="details-hero"
style="background-image: linear-gradient(rgba(35,19,48,0.72), rgba(35,19,48,0.72)), url('<?php echo $image; ?>');">

    <div class="hero-content">

        <p class="small-heading">EXPLORE YOUR DESTINATION</p>

        <h1><?php echo $title; ?></h1>

        <p>Discover the beauty and experiences of <?php echo $country; ?></p>

    </div>

</section>


<!-- PACKAGE DETAILS -->

<section class="details-section">

    <div class="details-main">

        <img
            id="packageImage"
            src="<?php echo $image; ?>"
            alt="<?php echo $title; ?>"
        >

        <div class="package-heading">

            <div>

                <span class="tag">
                    <?php echo $category; ?>
                </span>

                <h2><?php echo $title; ?></h2>

            </div>

            <div class="price">

                <strong>$<?php echo $price; ?></strong>

                <span>Per Person</span>

            </div>

        </div>


        <!-- QUICK INFO -->

        <div class="quick-info">

            <div>
                <span>Duration</span>
                <strong><?php echo $duration; ?></strong>
            </div>

            <div>
                <span>Package Type</span>
                <strong><?php echo $category; ?></strong>
            </div>

            <div>
                <span>Destination</span>
                <strong><?php echo $country; ?></strong>
            </div>

        </div>


        <!-- OVERVIEW -->

        <div class="detail-block">

            <h2>Package Overview</h2>

            <p><?php echo nl2br($description); ?></p>

        </div>


        <!-- ITINERARY -->

        <div class="detail-block">

            <h2>Travel Itinerary</h2>

            <p>
                Contact our team for the complete day-by-day travel itinerary
                for this package.
            </p>

        </div>


        <!-- INCLUDED SERVICES -->

        <div class="detail-block">

            <h2>What's Included?</h2>

            <ul>
                <li>Travel itinerary</li>
                <li>Hotel accommodation</li>
                <li>Destination sightseeing</li>
                <li>Travel guidance</li>
                <li>Customer assistance</li>
            </ul>

        </div>


        <!-- EXCLUDED SERVICES -->

        <div class="detail-block">

            <h2>What's Not Included?</h2>

            <ul>
                <li>Personal shopping expenses</li>
                <li>Additional activities not mentioned</li>
                <li>Personal travel expenses</li>
            </ul>

        </div>

    </div>


    <!-- BOOKING BOX -->

    <aside class="booking-box">

        <p class="small-heading">PLAN YOUR JOURNEY</p>

        <h2>Interested in this Package?</h2>

        <p>
            Contact our team to get more information about this travel package.
        </p>

        <div class="booking-price">

            <span>Starting From</span>

            <strong>$<?php echo $price; ?></strong>

        </div>

        <a
            href="book_tour.php?id=<?php echo (int)$package['id']; ?>"
            class="btn"
        >
            Book This Package
        </a>

        <a href="packages.php" class="back-link">
            Back to All Packages
        </a>

    </aside>

</section>


<!-- CTA -->

<section class="cta-section">

    <h2>Ready for Your Next Adventure?</h2>

    <p>Let us help you plan your dream vacation.</p>

    <a href="WADTravelsContact.php" class="btn">
        Contact Us
    </a>

</section>


<!-- FOOTER -->

<footer class="footer">

    <div class="footer-row">

        <div class="footer-about">

            <h3 style="color: rgba(188, 126, 151, 1);">Travels</h3>

            <p>
                Explore beautiful destinations around the world with us
                and make every journey unforgettable.
            </p>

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

        <p class="copyright">
            &copy; 2026 Travels. All rights reserved.
        </p>

    </div>

</footer>

</body>
</html>
