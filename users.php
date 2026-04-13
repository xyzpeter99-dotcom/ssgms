<?php
/**
 * User Profile API – Get, Update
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
$method = $_SERVER['REQUEST_METHOD'];

// Helper: Extract user ID from Bearer token
function getUserIdFromToken() {
    $headers = getallheaders();
    $auth = isset($headers['Authorization']) ? $headers['Authorization'] : '';
    $token = str_replace('Bearer ', '', $auth);
    if (empty($token)) return 0;
    $decoded = base64_decode($token);
    $parts = explode(':', $decoded);
    return (int)($parts[0] ?? 0);
}

// =============================================
// GET – Fetch user(s)
// =============================================
if ($method == 'GET') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id > 0) {
        $query = "SELECT id, name, email, role, faculty, program, year_of_study, 
                  learning_style, profile_pic, bio, interests, last_active, created_at 
                  FROM users WHERE id = :id LIMIT 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $user = $stmt->fetch();
        if ($user) {
            echo json_encode($user);
        } else {
            http_response_code(404);
            echo json_encode(["error" => "User not found."]);
        }
    } else {
        // List all users (for admin / messaging)
        $query = "SELECT id, name, email, role, faculty, program, profile_pic 
                  FROM users ORDER BY name";
        $stmt = $db->prepare($query);
        $stmt->execute();
        echo json_encode($stmt->fetchAll());
    }
    exit();
}

// =============================================
// PUT – Update own profile
// =============================================
if ($method == 'PUT') {
    $userId = getUserIdFromToken();
    if (!$userId) {
        http_response_code(401);
        echo json_encode(["error" => "Unauthorized."]);
        exit();
    }

    $data = json_decode(file_get_contents("php://input"));

    $query = "UPDATE users SET 
              name = :name,
              bio = :bio,
              interests = :interests,
              learning_style = :learning_style,
              profile_pic = :profile_pic
              WHERE id = :id";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':name', $data->name);
    $stmt->bindParam(':bio', $data->bio);
    $stmt->bindParam(':interests', $data->interests);
    $stmt->bindParam(':learning_style', $data->learning_style);
    $stmt->bindParam(':profile_pic', $data->profile_pic);
    $stmt->bindParam(':id', $userId);

    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Profile updated."]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Update failed."]);
    }
    exit();
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed."]);
?>


