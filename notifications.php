<?php
/**
 * Notifications API
 */
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, PUT, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once dirname(__DIR__) . '/config/Database.php';

$database = new Database();
$db = $database->getConnection();

function getUserIdFromToken() {
    $headers = getallheaders();
    $auth = isset($headers['Authorization']) ? $headers['Authorization'] : '';
    $token = str_replace('Bearer ', '', $auth);
    if (empty($token)) return 0;
    $decoded = base64_decode($token);
    $parts = explode(':', $decoded);
    return (int)($parts[0] ?? 0);
}

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : getUserIdFromToken();
    $unreadOnly = isset($_GET['unread']) ? true : false;

    $query = "SELECT * FROM notifications WHERE user_id = :user_id";
    if ($unreadOnly) $query .= " AND is_read = 0";
    $query .= " ORDER BY created_at DESC LIMIT 50";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    echo json_encode($stmt->fetchAll());
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'PUT') {
    $data = json_decode(file_get_contents("php://input"));
    $userId = getUserIdFromToken();

    if (isset($data->mark_all_read)) {
        $query = "UPDATE notifications SET is_read = 1 WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        echo json_encode(["success" => true]);
        exit();
    }

    $notificationId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $query = "UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $notificationId);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    echo json_encode(["success" => true]);
    exit();
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed."]);
?>



