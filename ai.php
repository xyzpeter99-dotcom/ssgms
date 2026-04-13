<?php
/**
 * AI Assistant – Simple suggestions (can be extended with Gemini)
 */
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once dirname(__DIR__) . '/config/Database.php';

$database = new Database();
$db = $database->getConnection();

$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$userQuery = "SELECT name, program, year_of_study FROM users WHERE id = :id";
$userStmt = $db->prepare($userQuery);
$userStmt->bindParam(':id', $userId);
$userStmt->execute();
$user = $userStmt->fetch();

if (!$user) {
    echo json_encode(["suggestion" => "📚 Join a study group to boost your learning!"]);
    exit();
}

$suggestions = [
    "🎯 Focus on {$user['program']} groups – peer learning improves retention by 50%!",
    "📝 Create a study schedule with your group – consistency is key.",
    "🤝 Teach someone else in your group – it reinforces your own understanding.",
    "📱 Use the voice chat feature to discuss difficult topics in real-time.",
    "🎓 Attend all scheduled meetings – your group depends on you!"
];

$random = $suggestions[array_rand($suggestions)];
echo json_encode(["suggestion" => $random]);
?>



