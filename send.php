<?php
session_start();
require_once('config/db.php');
if ($_POST['message'] && isset($_SESSION['user_id'])) {
    $msg = sanitize($_POST['message']);
    $gid = sanitize($_POST['group_id']);
    $uid = $_SESSION['user_id'];
    $conn->query("INSERT INTO messages (group_id, user_id, message) VALUES ('$gid', '$uid', '$msg')");
}
?>
