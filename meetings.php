<?php
/**
 * Meetings API – Schedule study sessions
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
    $query = "SELECT m.*, u.name as creator_name 
              FROM meetings m
              JOIN users u ON m.created_by = u.id
              WHERE m.group_id = :group_id
              ORDER BY m.meeting_time ASC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':group_id', $groupId);
    $stmt->execute();
    echo json_encode($stmt->fetchAll());
    exit();
}

if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    $userId = getUserIdFromToken();

    $query = "INSERT INTO meetings (group_id, title, meeting_time, location_name, location_lat, location_lng, created_by) 
              VALUES (:group_id, :title, :meeting_time, :location_name, :location_lat, :location_lng, :created_by)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':group_id', $data->group_id);
    $stmt->bindParam(':title', $data->title);
    $stmt->bindParam(':meeting_time', $data->meeting_time);
    $stmt->bindParam(':location_name', $data->location_name);
    $stmt->bindParam(':location_lat', $data->location_lat);
    $stmt->bindParam(':location_lng', $data->location_lng);
    $stmt->bindParam(':created_by', $userId);

    if ($stmt->execute()) {
        // Notify members
        $notifyQuery = "INSERT INTO notifications (user_id, type, message, reference_id)
                        SELECT gm.user_id, 'meeting', CONCAT('New meeting: ', :title), :meeting_id
                        FROM group_members gm
                        WHERE gm.group_id = :group_id AND gm.user_id != :user_id";
        $meetingId = $db->lastInsertId();
        $notifyStmt = $db->prepare($notifyQuery);
        $notifyStmt->bindParam(':title', $data->title);
        $notifyStmt->bindParam(':meeting_id', $meetingId);
        $notifyStmt->bindParam(':group_id', $data->group_id);
        $notifyStmt->bindParam(':user_id', $userId);
        $notifyStmt->execute();

        echo json_encode(["success" => true, "meeting_id" => $meetingId]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Failed to create meeting."]);
    }
    exit();
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed."]);
?>



