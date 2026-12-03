<?php
session_start();

unset($_SESSION['customer_id']);
unset($_SESSION['customer_name']);
unset($_SESSION['customer_email']);

session_regenerate_id(true);

header("Location: WADproject.php");
exit;
?>