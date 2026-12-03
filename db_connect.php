
<?php

$host = "localhost";
$port = "5432";
$dbname = "YOUR_DATABASE_NAME";
$username = "postgres";
$password = "YOUR_DATABSE_PASSWORD";

try {

    $conn = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $username,
        $password
    );

     $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

}
catch (PDOException $e) {

    echo "Connection Failed: " . $e->getMessage();

}

?>
