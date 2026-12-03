
<?php
header('Content-Type: application/json');

require_once __DIR__ . '/db_connect.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);
    exit;
}

$email = trim($_POST["email"] ?? "");

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        "success" => false,
        "message" => "Please enter a valid email address."
    ]);
    exit;
}

try {
    $stmt = $conn->prepare("
        INSERT INTO newsletter_subscribers (email)
        VALUES (:email)
        ON CONFLICT (email) DO NOTHING
    ");

    $stmt->execute(['email' => $email]);

    if ($stmt->rowCount() > 0) {
        echo json_encode([
            "success" => true,
            "message" => "Thank you! You have successfully subscribed."
        ]);
    } else {
        echo json_encode([
            "success" => true,
            "message" => "This email is already subscribed."
        ]);
    }

} catch (PDOException $e) {
    echo json_encode([
        "success" => false,
        "message" => "Something went wrong. Please try again."
    ]);
}
?>
