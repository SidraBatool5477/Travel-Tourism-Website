
<?php

$host = "localhost";
$port = "5432";
$dbname = "WADFinalProject";
$username = "wad_app";
$password = "password@123!";

try {
    $staffConn = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $username,
        $password
    );

    $staffConn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Activate the restricted Staff role
    $staffConn->exec("SET ROLE wad_staff");

} catch (PDOException $e) {
    error_log("Staff database connection failed: " . $e->getMessage());
    http_response_code(500);
    exit("Staff database connection failed.");
}
?>
