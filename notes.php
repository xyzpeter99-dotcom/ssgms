<?php
/**
 * Shared Notes API
 */
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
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

// GET – list notes for a group
if ($method == 'GET') {
    $groupId = isset($_GET['group_id']) ? (int)$_GET['group_id'] : 0;
    $query = "SELECT n.*, u.name as author_name 
              FROM shared_notes n
              JOIN users u ON n.user_id = u.id
              WHERE n.group_id = :group_id
              ORDER BY n.updated_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':group_id', $groupId);
    $stmt->execute();
    echo json_encode($stmt->fetchAll());
    exit();
}

// POST – create note
if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    $userId = getUserIdFromToken();

    $query = "INSERT INTO shared_notes (group_id, user_id, title, content) 
              VALUES (:group_id, :user_id, :title, :content)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':group_id', $data->group_id);
    $stmt->bindParam(':user_id', $userId);
    $stmt->bindParam(':title', $data->title);
    $stmt->bindParam(':content', $data->content);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "note_id" => $db->lastInsertId()]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Failed to create note."]);
    }
    exit();
}

// PUT – update note
if ($method == 'PUT') {
    $data = json_decode(file_get_contents("php://input"));
    $noteId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $userId = getUserIdFromToken();

    // Check ownership
    $checkQuery = "SELECT user_id FROM shared_notes WHERE id = :id";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':id', $noteId);
    $checkStmt->execute();
    $note = $checkStmt->fetch();
    if (!$note || $note['user_id'] != $userId) {
        http_response_code(403);
        echo json_encode(["error" => "Not authorized."]);
        exit();
    }

    $query = "UPDATE shared_notes SET title = :title, content = :content WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':title', $data->title);
    $stmt->bindParam(':content', $data->content);
    $stmt->bindParam(':id', $noteId);
    $stmt->execute();
    echo json_encode(["success" => true]);
    exit();
}

// DELETE – delete note
if ($method == 'DELETE') {
    $noteId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $userId = getUserIdFromToken();

    $checkQuery = "SELECT user_id FROM shared_notes WHERE id = :id";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':id', $noteId);
    $checkStmt->execute();
    $note = $checkStmt->fetch();
    if (!$note || $note['user_id'] != $userId) {
        http_response_code(403);
        echo json_encode(["error" => "Not authorized."]);
        exit();
    }

    $query = "DELETE FROM shared_notes WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $noteId);
    $stmt->execute();
    echo json_encode(["success" => true]);
    exit();
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed."]);
?>

