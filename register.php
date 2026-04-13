<?php
require_once("../config/db.php");

$message = "";

if (isset($_POST['register'])) {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users(name, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $name, $email, $password);

    if ($stmt->execute()) {
        $message = "Registration successful";
    } else {
        $message = "Error occurred";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
</head>

<body style="display:flex;justify-content:center;align-items:center;height:100vh;background:#2a5298;color:white;font-family:Arial;">

<div style="background:rgba(255,255,255,0.1);padding:25px;border-radius:10px;width:300px;text-align:center;">
    <h2>Register</h2>

    <p><?php echo $message; ?></p>

    <form method="POST">
        <input type="text" name="name" placeholder="Full Name" required style="width:100%;padding:10px;margin:10px 0;">
        <input type="email" name="email" placeholder="Email" required style="width:100%;padding:10px;margin:10px 0;">
        <input type="password" name="password" placeholder="Password" required style="width:100%;padding:10px;margin:10px 0;">
        <button name="register" style="width:100%;padding:10px;">Register</button>
    </form>

    <a href="login.php" style="color:white;">Login</a>
</div>

</body>
</html>
