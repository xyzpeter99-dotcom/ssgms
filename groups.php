<?php
/**
 * Groups API – Smart matching, create, join, list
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

// Helper: Get user ID from token (simplified)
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
// GET – List groups, smart match, my groups
// =============================================
if ($method == 'GET') {
    $action = isset($_GET['action']) ? $_GET['action'] : '';
    $userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : getUserIdFromToken();

    // Smart Match – groups matching user's program and interests
    if ($action == 'smart_match') {
        // Fetch user details
        $userQuery = "SELECT program, interests FROM users WHERE id = :id";
        $userStmt = $db->prepare($userQuery);
        $userStmt->bindParam(':id', $userId);
        $userStmt->execute();
        $user = $userStmt->fetch();
        if (!$user) {
            echo json_encode([]);
            exit();
        }

        $interests = array_filter(array_map('trim', explode(',', $user['interests'] ?? '')));

        // Get groups with same program that user hasn't joined
        $query = "SELECT g.*, p.name as program_name, u.name as leader_name,
                  (SELECT COUNT(*) FROM group_members WHERE group_id = g.id) as member_count
                  FROM study_groups g
                  JOIN programs p ON g.program_code = p.code
                  JOIN users u ON g.leader_id = u.id
                  WHERE g.is_active = 1 AND g.program_code = :program
                  AND g.id NOT IN (SELECT group_id FROM group_members WHERE user_id = :user_id)";

        $stmt = $db->prepare($query);
        $stmt->bindParam(':program', $user['program']);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        $groups = $stmt->fetchAll();

        // Calculate match score based on interest overlap
        foreach ($groups as &$group) {
            $score = 50; // base
            $desc = $group['description'] . ' ' . $group['name'];
            foreach ($interests as $interest) {
                if (stripos($desc, $interest) !== false) {
                    $score += 15;
                }
            }
            $group['match_score'] = min($score, 100);
        }

        // Sort by match score descending
        usort($groups, function($a, $b) {
            return $b['match_score'] <=> $a['match_score'];
        });

        echo json_encode($groups);
        exit();
    }

    // My Groups – groups the user belongs to
    if ($action == 'my') {
        $query = "SELECT g.*, p.name as program_name, u.name as leader_name
                  FROM study_groups g
                  JOIN group_members gm ON g.id = gm.group_id
                  JOIN programs p ON g.program_code = p.code
                  JOIN users u ON g.leader_id = u.id
                  WHERE gm.user_id = :user_id AND gm.status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        echo json_encode($stmt->fetchAll());
        exit();
    }

    // Recommended – simple recommended groups (not joined)
    $query = "SELECT g.*, p.name as program_name, u.name as leader_name,
              (SELECT COUNT(*) FROM group_members WHERE group_id = g.id) as member_count
              FROM study_groups g
              JOIN programs p ON g.program_code = p.code
              JOIN users u ON g.leader_id = u.id
              WHERE g.is_active = 1
              AND g.id NOT IN (SELECT group_id FROM group_members WHERE user_id = :user_id)
              ORDER BY g.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    echo json_encode($stmt->fetchAll());
    exit();
}

// =============================================
// POST – Create group or join group
// =============================================
if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"));
    $action = isset($_GET['action']) ? $_GET['action'] : '';

    if ($action == 'create') {
        $userId = isset($data->leader_id) ? (int)$data->leader_id : getUserIdFromToken();
        if (!$userId) {
            http_response_code(401);
            echo json_encode(["error" => "Unauthorized."]);
            exit();
        }

        $query = "INSERT INTO study_groups (name, program_code, description, leader_id) 
                  VALUES (:name, :program_code, :description, :leader_id)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $data->name);
        $stmt->bindParam(':program_code', $data->program_code);
        $stmt->bindParam(':description', $data->description);
        $stmt->bindParam(':leader_id', $userId);

        if ($stmt->execute()) {
            $groupId = $db->lastInsertId();
            // Add leader as member
            $memberQuery = "INSERT INTO group_members (group_id, user_id, status) VALUES (:group_id, :user_id, 'active')";
            $memberStmt = $db->prepare($memberQuery);
            $memberStmt->bindParam(':group_id', $groupId);
            $memberStmt->bindParam(':user_id', $userId);
            $memberStmt->execute();

            echo json_encode(["success" => true, "group_id" => $groupId]);
        } else {
            http_response_code(500);
            echo json_encode(["error" => "Failed to create group."]);
        }
        exit();
    }

    if ($action == 'join') {
        $userId = isset($data->user_id) ? (int)$data->user_id : getUserIdFromToken();
        $groupId = $data->group_id;

        // Check if already member
        $checkQuery = "SELECT id FROM group_members WHERE group_id = :group_id AND user_id = :user_id";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':group_id', $groupId);
        $checkStmt->bindParam(':user_id', $userId);
        $checkStmt->execute();
        if ($checkStmt->rowCount() > 0) {
            echo json_encode(["success" => false, "message" => "Already a member."]);
            exit();
        }

        // Check capacity
        $capQuery = "SELECT max_members, (SELECT COUNT(*) FROM group_members WHERE group_id = :group_id AND status = 'active') as current_count 
                     FROM study_groups WHERE id = :group_id";
        $capStmt = $db->prepare($capQuery);
        $capStmt->bindParam(':group_id', $groupId);
        $capStmt->execute();
        $cap = $capStmt->fetch();
        if ($cap['current_count'] >= $cap['max_members']) {
            http_response_code(400);
            echo json_encode(["error" => "Group is full."]);
            exit();
        }

        $query = "INSERT INTO group_members (group_id, user_id, status) VALUES (:group_id, :user_id, 'active')";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':group_id', $groupId);
        $stmt->bindParam(':user_id', $userId);

        if ($stmt->execute()) {
            // Notify leader
            $leaderQuery = "SELECT leader_id FROM study_groups WHERE id = :group_id";
            $leaderStmt = $db->prepare($leaderQuery);
            $leaderStmt->bindParam(':group_id', $groupId);
            $leaderStmt->execute();
            $leader = $leaderStmt->fetch();

            $notifQuery = "INSERT INTO notifications (user_id, type, message, reference_id) 
                           VALUES (:user_id, 'group_join', 'A new member joined your group.', :group_id)";
            $notifStmt = $db->prepare($notifQuery);
            $notifStmt->bindParam(':user_id', $leader['leader_id']);
            $notifStmt->bindParam(':group_id', $groupId);
            $notifStmt->execute();

            echo json_encode(["success" => true, "message" => "Joined group."]);
        } else {
            http_response_code(500);
            echo json_encode(["error" => "Failed to join group."]);
        }
        exit();
    }

    http_response_code(400);
    echo json_encode(["error" => "Invalid action."]);
    exit();
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed."]);
?>



