
<?php
/**
 * Comments on Notes API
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
    $noteId = isset($_GET['note_id']) ? (int)$_GET['note_id'] : 0;
    $query = "SELECT c.*, u.name as user_name 
              FROM comments c
              JOIN users u ON c.user_id = u.id
              WHERE c.note_id = :note_id
              ORDER BY c.created_at ASC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':note_id', $noteId);
    $stmt->execute();
    echo json_encode($stmt->fetchAll());
    exit();
}

if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    $userId = getUserIdFromToken();

    $query = "INSERT INTO comments (note_id, user_id, comment) VALUES (:note_id, :user_id, :comment)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':note_id', $data->note_id);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':comment', $data->comment);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "id" => $db->lastInsertId()]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Failed to add comment."]);
    }
    exit();
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed."]);
?>

