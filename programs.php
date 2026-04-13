<?php
/**
 * Returns all Nalikule College programs
 */
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

require_once dirname(__DIR__) . '/config/Database.php';

$database = new Database();
$db = $database->getConnection();

$query = "SELECT * FROM programs ORDER BY faculty, name";
$stmt = $db->prepare($query);
$stmt->execute();

$programs = $stmt->fetchAll();
echo json_encode($programs);
?>



