
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/../db_connect.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    die("Invalid tour ID.");
}

$stmt = $conn->prepare("SELECT * FROM tours WHERE id = :id");
$stmt->execute([':id' => $id]);
$tour = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tour) {
    die("Tour not found.");
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $title = trim($_POST['title'] ?? '');
    $country = trim($_POST['country'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $duration = trim($_POST['duration'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $image = trim($_POST['image'] ?? '');

    if (
        $title === '' || $country === '' || $price === '' ||
        $duration === '' || $category === '' ||
        $description === '' || $image === ''
    ) {
        $message = "Please fill in all fields.";
    } elseif (!is_numeric($price) || (float)$price < 0) {
        $message = "Please enter a valid price.";
    } else {

        $update = $conn->prepare("
            UPDATE tours
            SET title = :title,
                country = :country,
                price = :price,
                duration = :duration,
                category = :category,
                description = :description,
                image = :image
            WHERE id = :id
        ");

        $update->execute([
            ':title' => $title,
            ':country' => $country,
            ':price' => $price,
            ':duration' => $duration,
            ':category' => strtolower($category),
            ':description' => $description,
            ':image' => $image,
            ':id' => $id
        ]);

        header("Location: manage_tours.php?updated=1");
        exit;
    }

    $tour['title'] = $title;
    $tour['country'] = $country;
    $tour['price'] = $price;
    $tour['duration'] = $duration;
    $tour['category'] = $category;
    $tour['description'] = $description;
    $tour['image'] = $image;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tour</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f7f4f8;
            margin: 0;
            padding: 30px 15px;
        }

        .form-container {
            max-width: 650px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }

        h2 {
            color: #30203b;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
            color: #333;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 18px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
        }

        textarea {
            min-height: 110px;
            resize: vertical;
        }

        button, .back-btn {
            display: inline-block;
            padding: 12px 22px;
            border: none;
            border-radius: 6px;
            background: #a82e91;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background: #7f206e;
        }

        .back-btn {
            background: #555;
            margin-left: 8px;
        }

        .message {
            color: #b00020;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

<div class="form-container">

    <h2>Edit Tour</h2>

    <?php if ($message !== ''): ?>
        <p class="message">
            <?php echo htmlspecialchars($message); ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Tour Title</label>
        <input type="text" name="title"
            value="<?php echo htmlspecialchars($tour['title']); ?>" required>

        <label>Country</label>
        <input type="text" name="country"
            value="<?php echo htmlspecialchars($tour['country']); ?>" required>

        <label>Price ($)</label>
        <input type="number" name="price" min="0" step="0.01"
            value="<?php echo htmlspecialchars($tour['price']); ?>" required>

        <label>Duration</label>
        <input type="text" name="duration"
            value="<?php echo htmlspecialchars($tour['duration']); ?>" required>

        <label>Category</label>
        <select name="category" required>
            <?php
            $categories = [
                'romantic' => 'Romantic',
                'city' => 'City',
                'island' => 'Island',
                'nature' => 'Nature',
                'tropical' => 'Tropical',
                'adventure' => 'Adventure'
            ];

            foreach ($categories as $value => $label):
            ?>
                <option value="<?php echo $value; ?>"
                    <?php echo strtolower($tour['category'] ?? '') === $value ? 'selected' : ''; ?>>
                    <?php echo $label; ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Description</label>
        <textarea name="description" required><?php echo htmlspecialchars($tour['description'] ?? ''); ?></textarea>

        <label>Image URL</label>
        <input type="text" name="image"
            value="<?php echo htmlspecialchars($tour['image'] ?? ''); ?>" required>

        <button type="submit">Save Changes</button>

        <a href="manage_tours.php" class="back-btn">Cancel</a>

    </form>

</div>

</body>
</html>
