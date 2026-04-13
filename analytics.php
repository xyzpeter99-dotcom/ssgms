<?php
/**
 * Admin Analytics API
 */
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once dirname(__DIR__) . '/config/Database.php';

$database = new Database();
$db = $database->getConnection();

$totalUsers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$activeGroups = $db->query("SELECT COUNT(*) FROM study_groups WHERE is_active = 1")->fetchColumn();
$totalMessages = $db->query("SELECT COUNT(*) FROM group_messages")->fetchColumn();
$activeUsers = $db->query("SELECT COUNT(*) FROM users WHERE last_active > DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$engagementRate = $totalUsers > 0 ? round(($activeUsers / $totalUsers) * 100, 1) : 0;

echo json_encode([
    "totalUsers" => (int)$totalUsers,
    "activeGroups" => (int)$activeGroups,
    "totalMessages" => (int)$totalMessages,
    "activeUsers" => (int)$activeUsers,
    "engagementRate" => $engagementRate
]);
?>



