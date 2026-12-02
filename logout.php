<?php
session_start();

$_SESSION = [];
session_regenerate_id(true);

$_SESSION["flash_success"] = "You have logged out successfully.";

header("Location: index.php");
exit();
?>