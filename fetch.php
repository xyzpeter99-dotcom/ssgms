<?php
session_start();
require_once('config/db.php');
$gid = sanitize($_GET['group_id']);
$res = $conn->query("SELECT m.*, u.full_name FROM messages m JOIN users u ON m.user_id = u.id WHERE m.group_id = '$gid' ORDER BY m.sent_at ASC");

while($row = $res->fetch_assoc()) {
    $class = ($row['user_id'] == $_SESSION['user_id']) ? 'my-msg' : 'their-msg';
    echo "<div class='msg $class'><strong>{$row['full_name']}</strong><br>{$row['message']}<br><small>".date('H:i', strtotime($row['sent_at']))."</small></div>";
}
?>
