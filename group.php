<?php
session_start();
require_once('config/db.php');
if (!isset($_SESSION['user_id'])) header("Location: index.php");

$user_id = $_SESSION['user_id'];

// Handle Creation
if (isset($_POST['create_group'])) {
    $name = sanitize($_POST['group_name']);
    $course = sanitize($_POST['course_id']);
    $conn->query("INSERT INTO student_groups (group_name, course_id, created_by) VALUES ('$name', '$course', '$user_id')");
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Nalikule Groups</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #eaeff2; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: auto; }
        .card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 3px solid #003366; padding-bottom: 10px; }
        .group-list { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .group-item { background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 5px solid #b38b00; text-decoration: none; color: #333; display: block; }
        .btn { background: #003366; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <h2><i class="fas fa-users"></i> Discussion Groups</h2>
                <button class="btn" onclick="document.getElementById('modal').style.display='block'">+ New Group</button>
            </div>
            
            <div class="group-list" style="margin-top:20px;">
                <?php
                $res = $conn->query("SELECT g.*, c.course_name FROM student_groups g JOIN courses c ON g.course_id = c.id");
                while($row = $res->fetch_assoc()): ?>
                    <a href="chat.php?id=<?php echo $row['id']; ?>" class="group-item">
                        <strong><?php echo $row['group_name']; ?></strong><br>
                        <small><?php echo $row['course_name']; ?></small>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <div id="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
        <div style="background:white; width:400px; margin:100px auto; padding:30px; border-radius:10px;">
            <h3>Create Study Group</h3>
            <form method="POST">
                <input type="text" name="group_name" placeholder="Group Name (e.g. Science Lab A)" required style="width:100%; padding:10px; margin-bottom:10px;">
                <select name="course_id" style="width:100%; padding:10px; margin-bottom:20px;">
                    <?php 
                    $courses = $conn->query("SELECT * FROM courses");
                    while($c = $courses->fetch_assoc()) echo "<option value='".$c['id']."'>".$c['course_name']."</option>";
                    ?>
                </select>
                <button type="submit" name="create_group" class="btn">Confirm Creation</button>
                <button type="button" onclick="document.getElementById('modal').style.display='none'" style="background:none; border:none; color:red; cursor:pointer;">Cancel</button>
            </form>
        </div>
    </div>
</body>
</html>
