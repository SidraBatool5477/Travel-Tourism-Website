
<?php
session_start();

$_SESSION = [];
session_destroy();

header("Location: admin/staff_login.php");
exit;
?>
