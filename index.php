<?php
session_start();

// Mock database and security helper
if (!function_exists('sanitize')) {
    function sanitize($data) { return htmlspecialchars(strip_tags(trim($data))); }
}

$error = ""; $success = "";

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['login'])) {
        $_SESSION['user_id'] = rand(1000, 9999);
        $_SESSION['name'] = sanitize($_POST['identifier']);
        $_SESSION['role'] = ($_POST['identifier'] == 'admin') ? 'admin' : 'student';
        $_SESSION['faculty'] = "Science & Tech";
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nalikule Elite | Next-Gen Learning</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --glass: rgba(255, 255, 255, 0.85);
            --primary: #0f172a;
            --accent: #b38b00;
            --neon-blue: #3b82f6;
            --grad: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        }

        * { box-sizing: border-box; transition: all 0.3s ease; }
        
        body { 
            margin: 0; 
            font-family: 'Outfit', 'Segoe UI', sans-serif; 
            background: url('https://images.unsplash.com/photo-1523050335102-c89b1c7e6f27?auto=format&fit=crop&q=80&w=1920') no-repeat center center fixed;
            background-size: cover;
            color: #334155;
        }

        /* Next Level Glass Effect */
        .glass-panel {
            background: var(--glass);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 24px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
        }

        /* --- AUTH SECTION --- */
        .auth-overlay {
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: rgba(15, 23, 42, 0.7);
        }

        .auth-box {
            width: 480px;
            padding: 40px;
            text-align: center;
            animation: slideUp 0.6s ease-out;
        }

        .input-container {
            position: relative;
            margin-bottom: 20px;
            text-align: left;
        }

        .input-container input, .input-container select {
            width: 100%;
            padding: 14px 15px;
            border-radius: 12px;
            border: 2px solid transparent;
            background: #f1f5f9;
            font-size: 1rem;
        }

        .input-container input:focus {
            border-color: var(--neon-blue);
            outline: none;
            background: #fff;
        }

        .eye-toggle {
            position: absolute;
            right: 15px;
            top: 42px;
            cursor: pointer;
            color: #64748b;
        }

        /* --- DASHBOARD SECTION --- */
        .top-nav {
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .main-grid {
            display: grid;
            grid-template-columns: 300px 1fr 320px;
            gap: 25px;
            padding: 0 40px 40px;
        }

        .card { padding: 25px; margin-bottom: 20px; position: relative; overflow: hidden; }

        .btn-glow {
            background: var(--grad);
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
        }

        .btn-glow:hover { transform: scale(1.05); box-shadow: 0 6px 20px rgba(59, 130, 246, 0.6); }

        /* Notification Dot */
        .notify-bell { position: relative; cursor: pointer; font-size: 1.4rem; }
        .dot { height: 10px; width: 10px; background: #ef4444; border-radius: 50%; position: absolute; top: 0; right: 0; border: 2px solid white; }

        /* AI Floating Chat */
        .ai-fab {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: var(--grad);
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            box-shadow: 0 10px 25px rgba(0,0,0,0.3);
            z-index: 1000;
        }

        .status-pill {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: bold;
        }

        .session-time { color: var(--neon-blue); font-weight: 700; font-family: 'Courier New', monospace; }

        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        
        .tab-btn { padding: 10px 20px; border-radius: 10px; cursor: pointer; font-weight: 600; }
        .tab-btn.active { background: var(--grad); color: white; }
    </style>
</head>
<body>

<?php if(!isset($_SESSION['user_id'])): ?>
    <div class="auth-overlay">
        <div class="glass-panel auth-box">
            <h1 style="margin:0; color:var(--primary);">🚀 NALIKULE ELITE</h1>
            <p style="color:#64748b; margin-bottom:30px;">The Next-Gen Smart Campus Hub</p>

            <div style="display:flex; gap:10px; margin-bottom:25px; justify-content:center;">
                <div class="tab-btn active" onclick="toggleAuth('login')">SignIn</div>
                <div class="tab-btn" onclick="toggleAuth('reg')">Register</div>
            </div>

            <div id="loginSection">
                <form method="POST">
                    <div class="input-container">
                        <label>👤 Student ID / Username</label>
                        <input type="text" name="identifier" placeholder="Enter credentials" required>
                    </div>
                    <div class="input-container">
                        <label>🔒 Password</label>
                        <input type="password" name="password" id="p1" required>
                        <i class="fas fa-eye eye-toggle" onclick="togglePass('p1')"></i>
                    </div>
                    <button type="submit" name="login" class="btn-glow" style="width:100%">UNLOCK PORTAL</button>
                </form>
            </div>

            <div id="regSection" style="display:none;">
                <form method="POST">
                    <div class="input-container"><label>Full Name</label><input type="text" required></div>
                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px;">
                        <div class="input-container">
                            <label>Faculty</label>
                            <select id="facultySelect" onchange="updatePrograms()">
                                <option value="Sci">Science</option>
                                <option value="Edu">Education</option>
                                <option value="Hum">Humanities</option>
                            </select>
                        </div>
                        <div class="input-container">
                            <label>Year</label>
                            <select><option>Year 1</option><option>Year 2</option><option>Year 3</option><option>Year 4</option></select>
                        </div>
                    </div>
                    <div class="input-container">
                        <label>Program</label>
                        <select id="programSelect">
                            <option>BSc. Computer Science</option>
                            <option>BSc. Statistics</option>
                        </select>
                    </div>
                    <div class="input-container">
                        <label>Special Interest Class</label>
                        <select>
                            <option>Artificial Intelligence</option>
                            <option>Photography & Media</option>
                            <option>Public Speaking</option>
                            <option>Entrepreneurship</option>
                        </select>
                    </div>
                    <button type="submit" name="register" class="btn-glow" style="width:100%">CREATE PROFILE</button>
                </form>
            </div>
        </div>
    </div>

<?php else: ?>
    <nav class="top-nav glass-panel" style="margin: 20px 40px; border-radius: 15px;">
        <div style="font-weight:900; font-size:1.4rem;">🏛️ NALIKULE</div>
        <div style="display:flex; align-items:center; gap:25px;">
            <div class="notify-bell"><i class="fas fa-bell"></i><span class="dot"></span></div>
            <div style="text-align:right;">
                <div style="font-weight:700;"><?php echo $_SESSION['name']; ?></div>
                <small style="color:var(--neon-blue); font-weight:bold;">✨ <?php echo $_SESSION['faculty']; ?></small>
            </div>
            <a href="?logout=1" class="btn-glow" style="background:#ef4444; padding:8px 15px;"><i class="fas fa-power-off"></i></a>
        </div>
    </nav>

    <div class="main-grid">
        <aside>
            <div class="glass-panel card">
                <h3>🤖 AI Mentor</h3>
                <p style="font-size:0.85rem; color:#64748b;">Ask anything about your courses or timetable.</p>
                <input type="text" placeholder="Type a prompt..." style="width:100%; padding:10px; border-radius:8px; border:1px solid #ddd;">
                <button class="btn-glow" style="margin-top:10px; width:100%; font-size:0.8rem;">ASK AI</button>
            </div>

            <div class="glass-panel card">
                <h3>🎯 Special Classes</h3>
                <div style="background:rgba(59, 130, 246, 0.1); padding:10px; border-radius:10px; margin-bottom:10px;">
                    <strong>AI & Python 101</strong><br>
                    <small>Matching your interest in 'Coding'</small>
                </div>
                <div style="background:rgba(179, 139, 0, 0.1); padding:10px; border-radius:10px;">
                    <strong>Debate Club</strong><br>
                    <small>Soft Skills Workshop</small>
                </div>
            </div>
        </aside>

        <main>
            <div class="glass-panel card">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <h2>📅 Upcoming Live Sessions</h2>
                    <span class="status-pill" style="background:#dcfce7; color:#16a34a;">3 Meetings Today</span>
                </div>
                <hr style="border:0; border-top:1px solid #eee;">
                
                <div style="display:flex; justify-content:space-between; align-items:center; padding:15px 0;">
                    <div>
                        <strong>MAT310: Abstract Algebra</strong><br>
                        <span class="session-time"><i class="far fa-clock"></i> 14:30 PM - 15:30 PM</span>
                    </div>
                    <button class="btn-glow">Join Zoom</button>
                </div>

                <div style="display:flex; justify-content:space-between; align-items:center; padding:15px 0;">
                    <div>
                        <strong>EDU112: Curriculum Dev.</strong><br>
                        <span class="session-time"><i class="far fa-clock"></i> 16:00 PM - 17:00 PM</span>
                    </div>
                    <button class="btn-glow">Join Meet</button>
                </div>
            </div>

            <div class="glass-panel card" style="background: var(--grad); color:white;">
                <h3>🔔 Reminder</h3>
                <p>Don't forget to submit your 'Year 2 Education Research' project by midnight! ⏳</p>
            </div>
        </main>

        <aside>
            <div class="glass-panel card">
                <h3>📢 Faculty Feed</h3>
                <div style="border-left:3px solid var(--accent); padding-left:10px; margin-bottom:15px;">
                    <small>10 mins ago</small><br>
                    <strong>New Resource!</strong><br>
                    <p style="font-size:0.8rem;">Physics Lab Manual 2026 has been uploaded.</p>
                </div>
                <div style="border-left:3px solid var(--neon-blue); padding-left:10px;">
                    <small>1 hour ago</small><br>
                    <strong>Exam Update</strong><br>
                    <p style="font-size:0.8rem;">Draft timetable for end of semester is out.</p>
                </div>
            </div>
        </aside>
    </div>

    <div class="ai-fab">
        <i class="fas fa-robot"></i>
    </div>
<?php endif; ?>

<script>
    function togglePass(id) {
        const x = document.getElementById(id);
        x.type = (x.type === "password") ? "text" : "password";
    }

    function toggleAuth(mode) {
        document.getElementById('loginSection').style.display = (mode === 'login') ? 'block' : 'none';
        document.getElementById('regSection').style.display = (mode === 'reg') ? 'block' : 'none';
        const tabs = document.querySelectorAll('.tab-btn');
        tabs[0].classList.toggle('active', mode === 'login');
        tabs[1].classList.toggle('active', mode === 'reg');
    }

    function updatePrograms() {
        const fac = document.getElementById('facultySelect').value;
        const prog = document.getElementById('programSelect');
        prog.innerHTML = "";
        
        let options = [];
        if(fac === 'Sci') options = ["BSc. Computer Science", "BSc. Biology", "BSc. Mathematics"];
        if(fac === 'Edu') options = ["BEd. Primary", "BEd. Secondary (Languages)"];
        if(fac === 'Hum') options = ["BA. Theology", "BA. African Languages"];

        options.forEach(o => {
            let el = document.createElement("option");
            el.textContent = o;
            prog.appendChild(el);
        });
    }
</script>

</body>
</html>
