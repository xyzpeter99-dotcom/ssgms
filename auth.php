<?php
/**
 * Authentication API – Login / Register
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once dirname(__DIR__) . '/config/Database.php';

$database = new Database();
$db = $database->getConnection();
$data = json_decode(file_get_contents("php://input"));
$action = isset($_GET['action']) ? $_GET['action'] : '';

// =============================================
// REGISTER
// =============================================
if ($action == 'register') {
    // Validate required fields
    if (
        empty($data->name) || empty($data->email) || empty($data->password) ||
        empty($data->faculty) || empty($data->program) || empty($data->year)
    ) {
        http_response_code(400);
        echo json_encode(["error" => "All fields are required."]);
        exit();
    }

    // Check if email already exists
    $checkQuery = "SELECT id FROM users WHERE email = :email";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':email', $data->email);
    $checkStmt->execute();
    if ($checkStmt->rowCount() > 0) {
        http_response_code(409);
        echo json_encode(["error" => "Email already registered."]);
        exit();
    }

    // Hash password
    $hashedPassword = password_hash($data->password, PASSWORD_BCRYPT);

    // Insert new user
    $query = "INSERT INTO users 
              (name, email, password, role, faculty, program, year_of_study, learning_style, interests) 
              VALUES 
              (:name, :email, :password, :role, :faculty, :program, :year, :learning_style, :interests)";

    $stmt = $db->prepare($query);

    $role = isset($data->role) ? $data->role : 'student';
    $learningStyle = isset($data->learning_style) ? $data->learning_style : null;
    $interests = isset($data->interests) ? $data->interests : null;
    $year = $data->year;

    $stmt->bindParam(':name', $data->name);
    $stmt->bindParam(':email', $data->email);
    $stmt->bindParam(':password', $hashedPassword);
    $stmt->bindParam(':role', $role);
    $stmt->bindParam(':faculty', $data->faculty);
    $stmt->bindParam(':program', $data->program);
    $stmt->bindParam(':year', $year);
    $stmt->bindParam(':learning_style', $learningStyle);
    $stmt->bindParam(':interests', $interests);

    if ($stmt->execute()) {
        $userId = $db->lastInsertId();
        // Create welcome notification
        $notifQuery = "INSERT INTO notifications (user_id, type, message) VALUES (:user_id, 'welcome', '🎉 Welcome to Nalikule SSGMS! Complete your profile to find study partners.')";
        $notifStmt = $db->prepare($notifQuery);
        $notifStmt->bindParam(':user_id', $userId);
        $notifStmt->execute();

        http_response_code(201);
        echo json_encode([
            "success" => true,
            "message" => "Account created successfully!",
            "user_id" => $userId
        ]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Unable to create account."]);
    }
    exit();
}

// =============================================
// LOGIN
// =============================================
if ($action == 'login') {
    if (empty($data->email) || empty($data->password)) {
        http_response_code(400);
        echo json_encode(["error" => "Email and password are required."]);
        exit();
    }

    $query = "SELECT id, name, email, password, role, faculty, program, year_of_study, 
              learning_style, profile_pic, bio, interests 
              FROM users WHERE email = :email LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $data->email);
    $stmt->execute();

    if ($stmt->rowCount() == 1) {
        $user = $stmt->fetch();

        if (password_verify($data->password, $user['password'])) {
            // Update last active timestamp
            $updateQuery = "UPDATE users SET last_active = NOW() WHERE id = :id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bindParam(':id', $user['id']);
            $updateStmt->execute();

            // Remove password from response
            unset($user['password']);

            // Generate token (simple base64 – for production use JWT)
            $token = base64_encode($user['id'] . ':' . time() . ':' . bin2hex(random_bytes(16)));

            http_response_code(200);
            echo json_encode([
                "success" => true,
                "message" => "Login successful.",
                "user" => $user,
                "token" => $token
            ]);
        } else {
            http_response_code(401);
            echo json_encode(["error" => "Invalid email or password."]);
        }
    } else {
        http_response_code(401);
        echo json_encode(["error" => "Invalid email or password."]);
    }
    exit();
}

// If no action matched
http_response_code(404);
echo json_encode(["error" => "Invalid action."]);
?>

