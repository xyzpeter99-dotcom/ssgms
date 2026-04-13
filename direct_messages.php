<?php
/**
 * Direct Messages (1-on-1) API
 */
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once dirname(__DIR__) . '/config/Database.php';

$database = new Database();
$db = $database->getConnection();
$method = $_SERVER['REQUEST_METHOD'];

function getUserIdFromToken() {
    $headers = getallheaders();
    $auth = isset($headers['Authorization']) ? $headers['Authorization'] : '';
    $token = str_replace('Bearer ', '', $auth);
    if (empty($token)) return 0;
    $decoded = base64_decode($token);
    $parts = explode(':', $decoded);
    return (int)($parts[0] ?? 0);
}

if ($method == 'GET') {
    $user1 = isset($_GET['user1']) ? (int)$_GET['user1'] : getUserIdFromToken();
    $user2 = isset($_GET['user2']) ? (int)$_GET['user2'] : 0;

    if (!$user1 || !$user2) {
        http_response_code(400);
        echo json_encode(["error" => "Both user IDs required."]);
        exit();
    }

    $query = "SELECT m.*, u.name as sender_name, u.profile_pic 
              FROM direct_messages m
              JOIN users u ON m.sender_id = u.id
              WHERE (sender_id = :user1 AND receiver_id = :user2)
                 OR (sender_id = :user2 AND receiver_id = :user1)
              ORDER BY created_at ASC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user1', $user1);
    $stmt->bindParam(':user2', $user2);
    $stmt->execute();
    echo json_encode($stmt->fetchAll());
    exit();
}

if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    $senderId = isset($data->sender_id) ? (int)$data->sender_id : getUserIdFromToken();
    $receiverId = $data->receiver_id;
    $message = $data->message;

    $query = "INSERT INTO direct_messages (sender_id, receiver_id, message) VALUES (:sender_id, :receiver_id, :message)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':sender_id', $senderId);
    $stmt->bindParam(':receiver_id', $receiverId);
    $stmt->bindParam(':message', $message);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "id" => $db->lastInsertId()]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Failed to send message."]);
    }
    exit();
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed."]);
?>



