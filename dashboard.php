<?php
session_start();
require_once('config/db.php');
if (!isset($_SESSION['user_id'])) header("Location: index.php");

$role = $_SESSION['role'];
$name = $_SESSION['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Nalikule Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --blue: #003366; --gold: #b38b00; }
        body { margin: 0; display: flex; font-family: 'Segoe UI', sans-serif; background: #eaeff2; }
        .sidebar { width: 250px; background: var(--blue); color: white; height: 100vh; position: fixed; }
        .sidebar-head { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .menu-item { padding: 15px 25px; display: block; color: #cbd5e0; text-decoration: none; border-left: 4px solid transparent; }
        .menu-item:hover { background: var(--gold); color: white; border-left: 4px solid white; }
        .main { margin-left: 250px; width: 100%; padding: 40px; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .jitsi-frame { height: 600px; width: 100%; border-radius: 10px; overflow: hidden; background: #000; }
        .btn-action { padding: 10px 20px; background: var(--blue); color: white; border: none; border-radius: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-head"><h3>NALIKULE CE</h3></div>
        <a href="?v=home" class="menu-item"><i class="fas fa-home"></i> Home</a>
        <a href="?v=notes" class="menu-item"><i class="fas fa-file-alt"></i> Tutorials & Notes</a>
        <a href="?v=video" class="menu-item"><i class="fas fa-video"></i> Live Class & Screen Share</a>
        <?php if($role == 'admin'): ?>
            <a href="?v=users" class="menu-item"><i class="fas fa-users-cog"></i> Admin Management</a>
        <?php endif; ?>
        <a href="logout.php" class="menu-item" style="color:#ff7675;"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="main">
        <div class="card">
            <h2>Welcome, <?php echo $name; ?> (<?php echo ucfirst($role); ?>)</h2>
            <p>Current GPS: Area 44, Lilongwe, Malawi | Time: <?php echo date('H:i'); ?></p>
        </div>

        <?php if($_GET['v'] == 'notes'): ?>
            <div class="card">
                <h3>Materials & Tutorials</h3>
                <?php if($role != 'admin'): ?>
                    <button class="btn-action" onclick="alert('Upload Modal Here')">Upload New Note/Tutorial</button>
                <?php endif; ?>
                <table width="100%" style="margin-top:20px; border-collapse: collapse;">
                    <tr style="background:#eee;"><th>Title</th><th>Type</th><th>By</th><th>Action</th></tr>
                    <tr><td>Cell Biology 101</td><td>Note</td><td>Lecturer Phiri</td><td><a href="#">Download</a></td></tr>
                    <tr><td>Maths Intro</td><td>Tutorial</td><td>Student Banda</td><td><a href="#">Download</a></td></tr>
                </table>
            </div>

        <?php elseif($_GET['v'] == 'video'): ?>
            <div class="card">
                <h3>Live Jitsi Learning Session</h3>
                <p><i class="fas fa-info-circle"></i> Use the "Share Screen" icon inside the video window below to share your notes on screen.</p>
                <div class="jitsi-frame">
                    <iframe src="https://meet.jit.si/NalikuleAcademicRoom2026" allow="camera; microphone; fullscreen; display-capture; autoplay"></iframe>
                </div>
            </div>

        <?php else: ?>
            <div class="card">
                <h3>Quick Programs</h3>
                <div style="display:flex; gap:20px;">
                    <div style="flex:1; background:#e3f2fd; padding:15px; border-radius:10px;"><h4>Science</h4><p>BIO, PHY, MAT</p></div>
                    <div style="flex:1; background:#fff3e0; padding:15px; border-radius:10px;"><h4>Languages</h4><p>ENG, CHI, LING</p></div>
                </div>
            </div>
            <div class="card">
                <h3>Campus Location</h3>
                <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3864.832960811!2d33.7820!3d-13.9144!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMTPCsDU0JzUxLjgiUyAzM8KwNDYnNTUuMiJF!5e0!3m2!1sen!2smw!4v1620000000000" width="100%" height="250" style="border:0;"></iframe>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
