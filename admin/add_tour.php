
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../db_connect.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST['title']);
    $country = trim($_POST['country']);
    $price = $_POST['price'];
    $duration = trim($_POST['duration']);
    $category = trim($_POST['category']);
    $description = trim($_POST['description']);
    $image = trim($_POST['image']);

    try {
        $stmt = $conn->prepare("
            INSERT INTO tours
            (title, country, price, duration, category, description, image)
            VALUES
            (:title, :country, :price, :duration, :category, :description, :image)
        ");

        $stmt->execute([
            ':title' => $title,
            ':country' => $country,
            ':price' => $price,
            ':duration' => $duration,
            ':category' => $category,
            ':description' => $description,
            ':image' => $image
        ]);

        $message = "Tour added successfully!";
    } catch (PDOException $e) {
        $message = "Error adding tour. Please check your details.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add New Tour</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f7f4f8;
        }

        .container {
            max-width: 650px;
            margin: 20px auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }

        h2 {
            color: #45174b;
            margin-top: 0;
        }

        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }

        input, textarea, select {
            width: 100%;
            padding: 11px;
            margin-top: 7px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        textarea {
            height: 100px;
            resize: vertical;
        }

        button {
            margin-top: 20px;
            padding: 12px 22px;
            background: #45174b;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background: #63236b;
        }

        .message {
            color: green;
            margin-bottom: 15px;
        }

        a {
            display: inline-block;
            margin-left: 12px;
            color: #45174b;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="container">

    <h2>Add New Tour</h2>

    <?php if ($message != ""): ?>
        <p class="message"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form method="POST">

        <label>Tour Title</label>
        <input type="text" name="title" required>

        <label>Country</label>
        <input type="text" name="country" required>

        <label>Price</label>
        <input type="number" name="price" step="0.01" min="0" required>

        <label>Duration</label>
        <input type="text" name="duration" placeholder="e.g. 5 Days / 4 Nights" required>

        <label>Category</label>
        <select name="category" required>
            <option value="">Select Category</option>
            <option value="romantic">Romantic</option>
            <option value="city">City</option>
            <option value="island">Island</option>
            <option value="nature">Nature</option>
            <option value="tropical">Tropical</option>
            <option value="adventure">Adventure</option>
        </select>

        <label>Description</label>
        <textarea name="description"></textarea>

        <label>Image Path</label>
        <input type="text" name="image" placeholder="Enter image URL or path">

        <button type="submit">Add Tour</button>

        <a href="manage_tours.php">Back to Manage Tours</a>

    </form>

</div>

</body>
</html>
