<?php
/**
 * Group Messages API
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
    $groupId = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

    $query = "SELECT m.*, u.name as sender_name, u.profile_pic 
              FROM group_messages m
              JOIN users u ON m.user_id = u.id
              WHERE m.group_id = :group_id
              ORDER BY m.created_at DESC
              LIMIT :limit OFFSET :offset";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':group_id', $groupId);
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $messages = $stmt->fetchAll();
    // Return in chronological order
    echo json_encode(array_reverse($messages));
    exit();
}

if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    $userId = isset($data->user_id) ? (int)$data->user_id : getUserIdFromToken();

    $query = "INSERT INTO group_messages (group_id, user_id, message) VALUES (:group_id, :user_id, :message)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':group_id', $data->group_id);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':message', $data->message);

    if ($stmt->execute()) {
        $messageId = $db->lastInsertId();
        $fetchQuery = "SELECT m.*, u.name as sender_name, u.profile_pic 
                       FROM group_messages m
                       JOIN users u ON m.user_id = u.id
                       WHERE m.id = :id";
        $fetchStmt = $db->prepare($fetchQuery);
        $fetchStmt->bindParam(':id', $messageId);
        $fetchStmt->execute();
        echo json_encode($fetchStmt->fetch());
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Failed to send message."]);
    }
    exit();
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed."]);
?>


