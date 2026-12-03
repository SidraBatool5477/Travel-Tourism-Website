
<?php
require_once "db_connect.php";

$stmt = $conn->query("SELECT * FROM tours WHERE is_active = TRUE ORDER BY id ASC");
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Travel Packages | Ticket Plan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Navigation Bar -->
    <nav class="navbar navbar-expand-sm">
        <div class="container-fluid">
            <a class="navbar-brand" href="WADproject.php">
                Tra<span style="color: rgb(128, 0, 51)">vels</span>
            </a>

            <ul class="nav justify-content-end">
                <li class="nav-item"><a href="WADproject.php" class="nav-link active">Home</a></li>
                <li class="nav-item"><a href="packages.php" class="nav-link">Packages</a></li>
                <li class="nav-item"><a href="WADTravelsCategories.html" class="nav-link">Categories</a></li>
                <li class="nav-item"><a href="WADTravelsContact.php" class="nav-link">Contact</a></li>
                <li class="nav-item"><a href="about.html" class="nav-link">About Us</a></li>
            </ul>
        </div>
    </nav>

    <!-- Page Banner -->
    <section class="page-banner">
        <div class="banner-content">
            <p class="small-heading">MAKE YOUR NEXT TRIP SPECIAL</p>
            <h1>Explore Our Travel Packages</h1>
            <p>Discover amazing places and plan your perfect getaway.</p>
            <a href="#packages" class="btn">Explore Packages</a>
        </div>
    </section>

    <!-- Packages Section -->
    <section class="section" id="packages">

        <div class="section-heading">
            <p class="small-heading">YOUR NEXT ADVENTURE</p>
            <h2>Popular Travel Packages</h2>
            <p>Choose a package and start planning your dream vacation.</p>
        </div>

        <!-- Search and Filters -->
        <div class="filter-box">
            <h3>Find Your Perfect Package</h3>

            <div class="filter-controls">

                <input type="text" id="searchInput"
                    placeholder="Search destination...">

                <select id="categoryFilter">
                    <option value="all">All Package Types</option>
                    <option value="romantic">Romantic Getaway</option>
                    <option value="city">City Escape</option>
                    <option value="island">Island Holiday</option>
                    <option value="nature">Nature Retreat</option>
                    <option value="tropical">Tropical Escape</option>
                    <option value="adventure">Adventure Trip</option>
                </select>

                <select id="sortFilter">
                    <option value="default">Sort By</option>
                    <option value="low">Price: Low to High</option>
                    <option value="high">Price: High to Low</option>
                </select>

                <button type="button" id="resetBtn" class="reset-btn">
                    Reset Filters
                </button>

            </div>
        </div>

        <!-- Package Cards -->
        <div class="card-container" id="cardContainer">

            <?php foreach ($packages as $package): ?>

                <div class="travel-card"
                    data-category="<?php echo htmlspecialchars($package['category'] ?? ''); ?>"
                    data-price="<?php echo htmlspecialchars($package['price']); ?>">

                    <img
                        src="<?php echo htmlspecialchars($package['image'] ?? ''); ?>"
                        alt="<?php echo htmlspecialchars($package['title']); ?>">

                    <div class="card-content">

                        <span class="tag">
                            <?php
                            echo htmlspecialchars(
                                ucwords(str_replace('_', ' ', $package['category'] ?? ''))
                            );
                            ?>
                        </span>

                        <h3><?php echo htmlspecialchars($package['title']); ?></h3>

                        <p><?php echo htmlspecialchars($package['description'] ?? ''); ?></p>

                        <div class="package-info">
                            <span><?php echo htmlspecialchars($package['duration']); ?></span>
                            <strong>$<?php echo htmlspecialchars($package['price']); ?></strong>
                        </div>

                        <a href="packagedetail.php?id=<?php echo (int)$package['id']; ?>" class="btn card-btn">
                            View Details
                        </a>

                    </div>
                </div>

            <?php endforeach; ?>

        </div>

        <p id="noResults" style="display:none;">
            No packages found. Try another search.
        </p>

    </section>

    <!-- What's Included -->
    <section class="included-section">

        <div class="section-heading">
            <p class="small-heading">TRAVEL WITH EASE</p>
            <h2>What's Included in Our Packages?</h2>
            <p>Helpful features to make your travel planning easier.</p>
        </div>

        <div class="included-container">

            <div class="included-card">
                <img src="https://img.icons8.com/fluency/96/map.png" alt="Travel itinerary icon">
                <h3>Travel Itinerary</h3>
                <p>Organized plans to help you explore your destination.</p>
            </div>

            <div class="included-card">
                <img src="https://img.icons8.com/fluency/96/visit.png" alt="Sightseeing icon">
                <h3>Sightseeing</h3>
                <p>Discover popular attractions and interesting places.</p>
            </div>

            <div class="included-card">
                <img src="https://img.icons8.com/fluency/96/backpack.png" alt="Travel guidance icon">
                <h3>Travel Guidance</h3>
                <p>Helpful information to make planning easier.</p>
            </div>

            <div class="included-card">
                <img src="https://img.icons8.com/fluency/96/chat.png" alt="Travel assistance icon">
                <h3>Travel Assistance</h3>
                <p>Contact our team for package-related information.</p>
            </div>

        </div>

    </section>

    <!-- Custom Package and FAQ Section -->
    <section class="custom-faq-section">

        <div class="custom-package-box">

            <p class="small-heading">YOUR TRIP, YOUR WAY</p>

            <h2>Create Your Own Travel Package</h2>

            <p>
                Have a dream destination in mind?
                Create a travel package that matches your interests,
                budget and travel preferences.
            </p>

            <div class="custom-features">

    <p><span class="feature-icon">✓</span> Choose your destination</p>
    <p><span class="feature-icon">✓</span> Set your travel budget</p>
    <p><span class="feature-icon">✓</span> Select your trip duration</p>
    <p><span class="feature-icon">✓</span> Pick your travel style</p>

            </div>

            <a href="custompackage.php" class="btn">
                Create My Package
            </a>

        </div>

        <div class="faq-side">

            <div class="section-heading">
                <p class="small-heading">NEED HELP?</p>
                <h2>Frequently Asked Questions</h2>
                <p>Find answers to common questions about our packages.</p>
            </div>

            <div class="faq-container">

                <div class="faq-item">
                    <button class="faq-question">
                        How can I choose a travel package?
                        <span>+</span>
                    </button>

                    <div class="faq-answer">
                        <p>You can explore our packages, compare destinations, durations and prices, and choose the one you prefer.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        Can I ask for more details about a package?
                        <span>+</span>
                    </button>

                    <div class="faq-answer">
                        <p>Yes. Visit our Contact Us page to ask questions about any travel package.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        Can I customize my travel package?
                        <span>+</span>
                    </button>

                    <div class="faq-answer">
                        <p>You can create your own package by selecting your preferred destination, budget and travel duration.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <button class="faq-question">
                        Are the displayed prices final?
                        <span>+</span>
                    </button>

                    <div class="faq-answer">
                        <p>The displayed prices are sample prices for this website project. Contact us for further package information.</p>
                    </div>
                </div>

            </div>

        </div>

    </section>

    <!-- Call To Action -->
    <section class="cta-section">
        <h2>Your Next Adventure Starts Here!</h2>
        <p>Have a destination in mind? Contact us to plan your journey.</p>
        <a href="WADTravelsContact.php" class="btn">Contact Us</a>
    </section>

    <!-- Footer -->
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

    

    <script>

        // Get HTML elements
        let searchInput = document.getElementById("searchInput");
        let categoryFilter = document.getElementById("categoryFilter");
        let sortFilter = document.getElementById("sortFilter");
        let resetBtn = document.getElementById("resetBtn");
        let cardContainer = document.getElementById("cardContainer");
        let noResults = document.getElementById("noResults");

        // Get all package cards from the database
        let cards = Array.from(document.querySelectorAll(".travel-card"));

        // Search and Filter Function
        function filterPackages() {

            let searchValue = searchInput.value.toLowerCase().trim();
            let categoryValue = categoryFilter.value;

            let visibleCards = [];

            cards.forEach(function(card) {

                let destination = card.querySelector("h3").textContent.toLowerCase();
                let category = card.getAttribute("data-category");

                let matchesSearch = destination.includes(searchValue);

                let matchesCategory =
                    categoryValue === "all" || category === categoryValue;

                if (matchesSearch && matchesCategory) {
                    visibleCards.push(card);
                }
            });

            // Sort packages according to price
            let sortValue = sortFilter.value;

            if (sortValue === "low") {
                visibleCards.sort(function(a, b) {
                    return Number(a.getAttribute("data-price")) -
                           Number(b.getAttribute("data-price"));
                });
            }

            else if (sortValue === "high") {
                visibleCards.sort(function(a, b) {
                    return Number(b.getAttribute("data-price")) -
                           Number(a.getAttribute("data-price"));
                });
            }

            // Display matching cards
            visibleCards.forEach(function(card) {
                cardContainer.appendChild(card);
                card.style.display = "block";
            });

            // Hide cards that do not match
            cards.forEach(function(card) {
                if (!visibleCards.includes(card)) {
                    card.style.display = "none";
                }
            });

            // Show message if no package matches
            if (visibleCards.length === 0) {
                noResults.style.display = "block";
            } else {
                noResults.style.display = "none";
            }
        }

        // Search when user types
        searchInput.addEventListener("input", filterPackages);

        // Filter when category changes
        categoryFilter.addEventListener("change", filterPackages);

        // Sort when price option changes
        sortFilter.addEventListener("change", filterPackages);

        // Reset all filters
        resetBtn.addEventListener("click", function() {

            searchInput.value = "";
            categoryFilter.value = "all";
            sortFilter.value = "default";

            cards.forEach(function(card) {
                cardContainer.appendChild(card);
                card.style.display = "block";
            });

            noResults.style.display = "none";
        });

        // FAQ Function
        let faqQuestions = document.querySelectorAll(".faq-question");

        faqQuestions.forEach(function(question) {

            question.addEventListener("click", function() {

                let faqItem = question.parentElement;
                let icon = question.querySelector("span");

                faqItem.classList.toggle("active");

                if (faqItem.classList.contains("active")) {
                    icon.textContent = "−";
                } else {
                    icon.textContent = "+";
                }

            });

        });

        // Back To Top Function
        let topBtn = document.getElementById("topBtn");

        window.addEventListener("scroll", function() {

            if (window.scrollY > 300) {
                topBtn.style.display = "block";
            } else {
                topBtn.style.display = "none";
            }

        });

        topBtn.addEventListener("click", function() {

            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });

        });

    </script>

</body>
</html>
