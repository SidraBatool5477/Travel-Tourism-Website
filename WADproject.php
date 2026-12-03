
<?php
session_start();
$is_logged_in = isset($_SESSION['customer_id']);
?>

<!DOCTYPE html>
<html lang="en-US">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="WADproject.css">

    <title>Travels</title>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container-fluid">

        <a class="navbar-brand" href="WADproject.php">
            Tra<span>vels</span>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto align-items-lg-center">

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

                <?php if ($is_logged_in): ?>

                    <li class="nav-item">
                        <a href="my_account.php" class="nav-link">My Profile & Bookings</a>
                    </li>

                    <li class="nav-item">
                        <span class="nav-link">
                            Welcome, <?php echo htmlspecialchars($_SESSION['customer_name']); ?>
                        </span>
                    </li>

                    <li class="nav-item">
                        <a href="customer_logout.php" class="nav-link logout-btn">Logout</a>
                    </li>

                <?php else: ?>

                    <li class="nav-item">
                        <a href="login.php" class="nav-link login-btn">Login</a>
                    </li>

                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>

<main>

    <!-- Hero Section -->
    <section class="hero">
        <div class="left">
            <p class="h1 text-uppercase">Explore<br>beautiful<br>world with us</p>
            <p class="hero-description">Discover breathtaking destinations around the world and let us make every journey an unforgettable adventure.</p>
            <button type="button" class="btn hero-btn">
                <a href="discover.html">Discover Now</a>
            </button>
        </div>
    </section>

    <!-- Travel Search -->
    <section class="travel-search">
        <div class="search-heading">
            <h2>Plan Your Next Adventure</h2>
            <p>Find your perfect destination and start exploring.</p>
        </div>

        <form class="travel-search-form" id="travelSearchForm">
            <div class="search-field">
                <label for="travelDestination">Where to?</label>
                <input type="text" id="travelDestination" placeholder="Enter a country or destination" required>
            </div>

            <div class="search-field">
                <label for="travelDate">Travel Date</label>
                <input type="date" id="travelDate" required>
            </div>

            <button type="submit" class="search-travel-btn">Search Trips</button>
        </form>

        <p id="travelSearchMessage" class="search-message" aria-live="polite"></p>
    </section>

    <!-- Hot Deals -->
    <section id="hotdeals" class="card section-panel">
        <h2 class="section-title text-uppercase">Hot Deals</h2>
        <p class="section-subtitle">Fire up your savings with amazing trips</p>

        <div class="hot-row">

            <div id="deal1" class="card deal-card">
                <img class="card-img-top" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRClWNJjdWZgMNyhxAJ7jWbnK5jjHPPi__XS-II-AIdW6QamL2GyuGC8gFF&s=10" alt="China travel destination">
                <div class="card-img-overlay">
                    <h3 class="card-title">China</h3>
                    <p class="card-text">7 days</p>
                    <p class="card-text">Luxury</p>
                    <p class="card-text">Breakfast</p>
                    <a href="china.html" class="btn">Discover Now</a>
                </div>
            </div>

            <div id="deal2" class="card deal-card">
                <img class="card-img-top" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ1JFsnTi6QAOR_E8654MOspdIfLAsKBZzHEsdQ2GdHfw&s=10" alt="Egypt pyramids">
                <div class="card-img-overlay">
                    <h3 class="card-title">Egypt Pyramid</h3>
                    <p class="card-text">7 days</p>
                    <p class="card-text">Luxury</p>
                    <p class="card-text">Breakfast</p>
                    <a href="egypt.html" class="btn">Discover Now</a>
                </div>
            </div>

            <div id="deal3" class="card deal-card">
                <img class="card-img-top" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTbHUkCEdUMBA3U7Qe-b8Moi1UTch_ykbIjhcmF3KmkHw&s=10" alt="Taj Mahal in India">
                <div class="card-img-overlay">
                    <h3 class="card-title">Taj Mahal</h3>
                    <p class="card-text">7 days</p>
                    <p class="card-text">Luxury</p>
                    <p class="card-text">Breakfast</p>
                    <a href="india.html" class="btn">Discover Now</a>
                </div>
            </div>

            <div id="deal4" class="card deal-card">
                <img class="card-img-top" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT8Ox8toJ10E3IyxnaIkFcUADhCVoryHBHH1WB8hnigkg&s=10" alt="Faisal Mosque in Pakistan">
                <div class="card-img-overlay">
                    <h3 class="card-title">Faisal Mosque</h3>
                    <p class="card-text">7 days</p>
                    <p class="card-text">Luxury</p>
                    <p class="card-text">Breakfast</p>
                    <a href="pakistan.html" class="btn">Discover Now</a>
                </div>
            </div>

        </div>
    </section>

    <!-- Top Destinations -->
    <section id="destinations" class="container-fluid">
        <h2 class="section-title text-uppercase">Top Destinations</h2>
        <p class="section-subtitle">Experience the world's top destinations like never before</p>

        <div class="destination-row">

            <div id="destination1" class="card destination-card">
                <a href="pakistan.html"><img class="card-img-top" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ0kzAY37eKx7sJjMMdwo3493zBMWgMl4-pLgLPBkfohQ&s=10" alt="Pakistan scenery"></a>
                <div class="card-img-overlay"><h3 class="card-title">PAKISTAN</h3><p class="card-text">7 days</p></div>
            </div>

            <div id="destination2" class="card destination-card">
                <a href="india.html"><img class="card-img-top" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQAU3mAtCa2_WhRK0Oy7nChcSPysCFo9O381tdLkLEONw&s=10" alt="India destination"></a>
                <div class="card-img-overlay"><h3 class="card-title">INDIA</h3><p class="card-text">7 days</p></div>
            </div>

            <div id="destination3" class="card destination-card">
                <a href="italy.html"><img class="card-img-top" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRjGiv9erpXZ8oCc_Ns4nPjWBzW8mvGTEXqInVb7VzH8g&s=10" alt="Italy destination"></a>
                <div class="card-img-overlay"><h3 class="card-title">ITALY</h3><p class="card-text">7 days</p></div>
            </div>

            <div id="destination4" class="card destination-card">
                <a href="france.html"><img class="card-img-top" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQi4PIx9zv8Xg0Buv77deSr57IQrgHk7YLOLaH7CNqJWQ&s=10" alt="France destination"></a>
                <div class="card-img-overlay"><h3 class="card-title">FRANCE</h3><p class="card-text">7 days</p></div>
            </div>

            <div id="destination5" class="card destination-card">
                <a href="turkiye.html"><img class="card-img-top" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQHWt-tAeihXa74uY-WLerTFQ4qCUwo-3TETLpgFdjEfQ&s=10" alt="Turkiye destination"></a>
                <div class="card-img-overlay"><h3 class="card-title">TURKIYE</h3><p class="card-text">7 days</p></div>
            </div>

            <div id="destination6" class="card destination-card">
                <a href="canada.html"><img class="card-img-top" src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTs9BbL4xBGO0TbJ5_wIW0oWaPypN6SFlEx4MgfRCzMBA&s=10" alt="Canada destination"></a>
                <div class="card-img-overlay"><h3 class="card-title">CANADA</h3><p class="card-text">7 days</p></div>
            </div>

        </div>
    </section>

    <!-- Popular Experiences -->
    <section class="experiences-section">
        <div class="section-heading">
            <h2>Explore By Experience</h2>
            <p>Choose the kind of adventure you want to experience.</p>
        </div>

        <div class="experiences-row">

            <a href="WADTravelsCategories.html" class="experience-card">
                <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQYq0djjR8Oj8NyHNxHmGnHEDJ3bcJ4j93RNDQE2azp42JZn0WgtTZktZrE&s=10" alt="Mountain adventure">
                <div class="experience-overlay"><h3>Mountain Adventures</h3><p>Discover nature and breathtaking views.</p></div>
            </a>

            <a href="WADTravelsCategories.html" class="experience-card">
                <img src="https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=700&q=80" alt="Beautiful beach">
                <div class="experience-overlay"><h3>Beach Holidays</h3><p>Relax beside beautiful blue waters.</p></div>
            </a>

            <a href="WADTravelsCategories.html" class="experience-card">
                <img src="https://images.unsplash.com/photo-1516483638261-f4dbaf036963?auto=format&fit=crop&w=700&q=80" alt="Historic coastal town">
                <div class="experience-overlay"><h3>Historical Places</h3><p>Explore cultures, landmarks and history.</p></div>
            </a>

            <a href="WADTravelsCategories.html" class="experience-card">
                <img src="https://images.unsplash.com/photo-1519501025264-65ba15a82390?auto=format&fit=crop&w=700&q=80" alt="City skyline">
                <div class="experience-overlay"><h3>City Escapes</h3><p>Experience vibrant cities around the world.</p></div>
            </a>

        </div>
    </section>

    <!-- Responsibilities -->
    <section id="responsibilities" class="card">
        <h2 class="section-title text-uppercase">Our Responsibilities</h2>

        <div class="resp-row">
            <div class="card responsibility-card"><div class="responsibility-icon">♡</div><p><strong>Always Available</strong><br>For your help</p></div>
            <div class="card responsibility-card"><div class="responsibility-icon">✓</div><p><strong>Free Cancellation</strong><br>Options</p></div>
            <div class="card responsibility-card"><div class="responsibility-icon">✈</div><p><strong>Easy Train & Flight</strong><br>Bookings</p></div>
            <div class="card responsibility-card"><div class="responsibility-icon">☏</div><p><strong>Trip Planning</strong><br>Assistance for travelers</p></div>
        </div>
    </section>

    <!-- Sample Reviews -->
    <section class="reviews-section">
        <div class="section-heading">
            <h2>What Our Travelers Say</h2>
            <p>Every journey creates a special memory.</p>
        </div>

        <div class="reviews-row">

            <div class="review-card">
                <div class="review-stars" aria-label="5 out of 5 stars">★★★★★</div>
                <p>"The website made exploring destinations easy. I loved discovering new places."</p>
                <h3>Sarah Ahmed</h3><span>Travel Enthusiast</span>
            </div>

            <div class="review-card">
                <div class="review-stars" aria-label="5 out of 5 stars">★★★★★</div>
                <p>"The destination collection gave me wonderful ideas for planning my next holiday."</p>
                <h3>Ayesha Khan</h3><span>Adventure Lover</span>
            </div>

            <div class="review-card">
                <div class="review-stars" aria-label="5 out of 5 stars">★★★★★</div>
                <p>"A beautiful and easy-to-navigate website for discovering places around the world."</p>
                <h3>Hassan Ali</h3><span>Frequent Traveler</span>
            </div>

        </div>
    </section>

    <!-- Newsletter Subscription -->
    <section class="newsletter-section">
        <h2>Get Travel Inspiration</h2>
        <p>Subscribe for destination ideas, travel tips and special offers.</p>

        <form id="newsletterForm" class="newsletter-form"
              action="subscribe.php" method="POST">

            <input
                type="email"
                id="newsletterEmail"
                name="email"
                placeholder="Enter your email address"
                aria-label="Email address"
                required
            >

            <button type="submit">Subscribe</button>
        </form>

        <p id="newsletterMessage" class="newsletter-message" aria-live="polite"></p>
    </section>

</main>

<footer class="footer">
    <div class="footer-row">

        <div class="footer-about">
            <h3>Travels</h3>
            <p>Explore beautiful destinations around the world with us and make every journey unforgettable.</p>
        </div>

        <div class="footer-links">
            <h4>Quick Links</h4>
            <a href="WADproject.php">Home</a>
            <a href="packages.php">Packages</a>
            <a href="WADTravelsCategories.html">Categories</a>
            <a href="about.html">About Us</a>
            <a href="WADTravelsContact.php">Contact</a>
        </div>

        <div class="footer-contact">
            <h4>Contact Us</h4>
            <p>Email: info@travels.com</p>
            <p>Phone: +92 300 1234567</p>
            <p>Location: Islamabad, Pakistan</p>
        </div>

    </div>

    <div class="footer-bottom">
        <p class="copyright">&copy; 2026 Travels. All rights reserved.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.bundle.min.js"></script>
<script src="WADproject.js"></script>

<script>
    // Set minimum travel date to today
    const travelDateInput = document.getElementById("travelDate");

    if (travelDateInput) {
        const today = new Date();

        const localToday = today.getFullYear() + "-" +
            String(today.getMonth() + 1).padStart(2, "0") + "-" +
            String(today.getDate()).padStart(2, "0");

        travelDateInput.min = localToday;
    }

    // Travel Search
    const travelSearchForm = document.getElementById("travelSearchForm");

    if (travelSearchForm) {
        travelSearchForm.addEventListener("submit", function (event) {
            event.preventDefault();

            const destination = document.getElementById("travelDestination").value.trim();
            const date = document.getElementById("travelDate").value;
            const message = document.getElementById("travelSearchMessage");

            const cards = document.querySelectorAll("#hotdeals .deal-card, #destinations .destination-card");

            const match = Array.from(cards).find(function (card) {
                return card.innerText.toLowerCase().includes(destination.toLowerCase());
            });

            if (match) {
                message.textContent = "Destination found! Your selected date is " + date + ".";
                match.scrollIntoView({ behavior: "smooth", block: "center" });
            } else {
                window.location.href = "discover.html?destination=" +
                    encodeURIComponent(destination) +
                    "&date=" + encodeURIComponent(date);
            }
        });
    }

    // Newsletter Subscription
    const newsletterForm = document.getElementById("newsletterForm");

    if (newsletterForm) {
        newsletterForm.addEventListener("submit", async function (event) {
            event.preventDefault();

            const message = document.getElementById("newsletterMessage");
            const formData = new FormData(newsletterForm);

            message.textContent = "Submitting...";

            try {
                const response = await fetch("subscribe.php", {
                    method: "POST",
                    body: formData
                });

                const result = await response.json();

                message.textContent = result.message;

                if (result.success) {
                    newsletterForm.reset();
                }

            } catch (error) {
                message.textContent = "Unable to subscribe. Please try again.";
            }
        });
    }
</script>

</body>
</html>
