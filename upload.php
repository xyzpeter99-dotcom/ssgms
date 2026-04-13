
<?php
/**
 * Profile Picture Upload
 */
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['image'])) {
    $targetDir = dirname(__DIR__) . '/uploads/';
    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $fileName = time() . '_' . basename($_FILES['image']['name']);
    $targetFile = $targetDir . $fileName;

    $imageFileType = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
    $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
    if (!in_array($imageFileType, $allowedTypes)) {
        http_response_code(400);
        echo json_encode(["error" => "Only JPG, JPEG, PNG & GIF files are allowed."]);
        exit();
    }

    if ($_FILES['image']['size'] > 2000000) {
        http_response_code(400);
        echo json_encode(["error" => "File size must be less than 2MB."]);
        exit();
    }

    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
        echo json_encode(["success" => true, "file" => "uploads/" . $fileName]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Failed to upload file."]);
    }
    exit();
}

http_response_code(405);
echo json_encode(["error" => "Method not allowed."]);
?>
