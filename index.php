<?php
/**
 * index.php
 * Main application file dengan sistem login
 */

require_once 'config.php';

// Check if already logged in
if ($current_user_id) {
    $current_page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
} else {
    $current_page = 'login';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SKILL.MAP - Student Collaboration Platform</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #E8D8F0 0%, #C8B8D8 100%);
            min-height: 100vh;
        }

        .navbar {
            background: white;
            padding: 16px 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .navbar h1 {
            color: #2A3A4E;
            font-size: 1.8em;
        }

        .navbar .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
        }

        .navbar a {
            text-decoration: none;
            color: #5A6A7E;
            font-weight: 600;
            transition: color 0.3s;
        }

        .navbar a:hover {
            color: #E8A8D0;
        }

        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: #E8A8D0;
            color: #2A3A4E;
        }

        .btn-primary:hover {
            background: #D898C0;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #C8B8D8;
            color: white;
        }

        .btn-ghost {
            background: transparent;
            border: 2px solid #DCC8E8;
            color: #5A6A7E;
        }

        /* Login Page Styles */
        .login-container {
            max-width: 500px;
            margin: 80px auto;
        }

        .login-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            text-align: center;
        }

        .login-card h2 {
            color: #2A3A4E;
            margin-bottom: 10px;
            font-size: 2em;
        }

        .login-card p {
            color: #5A6A7E;
            margin-bottom: 30px;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2A3A4E;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #DCC8E8;
            border-radius: 8px;
            font-size: 1em;
            transition: border 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #E8A8D0;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .user-info {
            background: #F8F3FB;
            padding: 16px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            background: #E8A8D0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            color: white;
            font-weight: bold;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .tab {
            padding: 12px 24px;
            background: #E8D8F0;
            border: 2px solid #DCC8E8;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            color: #5A6A7E;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .tab:hover {
            background: #DCC8E8;
        }

        .tab.active {
            background: #E8A8D0;
            color: #2A3A4E;
            border-color: #E8A8D0;
        }
    </style>
</head>
<body>
    <?php if ($current_user_id): ?>
        <!-- Logged In: Show Navigation -->
        <div class="navbar">
            <h1>🗺️ SKILL.MAP</h1>
            <div class="nav-links">
                <a href="?page=dashboard">Dashboard</a>
                <a href="?page=mapping">Mapping</a>
                <a href="?page=partner">Partner</a>
                <a href="?page=projects">Projects</a>
                <a href="?page=certificates">Certificates</a>
                <a href="?page=messages">Messages</a>
                <a href="?page=mentorship">Mentorship</a>
                <?php if (isset($current_user['is_admin']) && $current_user['is_admin'] == 1): ?>
                    <a href="admin_dashboard.php" style="color: #E8584D;">⚙️ Admin</a>
                <?php endif; ?>
                <a href="?page=logout">Logout</a>
            </div>
        </div>

        <div class="container">
            <!-- User Info Card -->
            <div class="card">
                <div class="user-info">
                    <div class="user-avatar">
                        <?php 
                        if (isset($current_user['name']) && !empty($current_user['name'])) {
                            echo strtoupper(substr($current_user['name'], 0, 1));
                        } else {
                            echo 'U';
                        }
                        ?>
                    </div>
                    <div>
                        <strong style="font-size: 1.2em; color: #2A3A4E;">
                            <?php 
                            if (isset($current_user['name']) && !empty($current_user['name'])) {
                                echo htmlspecialchars($current_user['name']);
                            } else {
                                echo 'User';
                            }
                            ?>
                        </strong>
                        <div style="color: #5A6A7E; font-size: 0.9em;">
                            <?php 
                            $nim = isset($current_user['nim']) ? htmlspecialchars($current_user['nim']) : '-';
                            $level = isset($current_user['level']) ? $current_user['level'] : 1;
                            $points = isset($current_user['points']) ? $current_user['points'] : 0;
                            
                            echo $nim . ' | Level ' . $level . ' | ' . $points . ' Points';
                            ?>
                        </div>
                    </div>
                    <div style="margin-left: auto;">
                        <button class="btn btn-ghost" onclick="openEditProfile()">Edit Profile</button>
                    </div>
                </div>
            </div>

            <!-- Load Page Content -->
            <?php
            switch($current_page) {
                case 'dashboard':
                    include 'pages/dashboard.php';
                    break;
                case 'mapping':
                    include 'pages/mapping.php';
                    break;
                case 'partner':
                    include 'pages/partner.php';
                    break;
                case 'projects':
                    include 'pages/projects.php';
                    break;
                case 'certificates':
                    include 'pages/certificates.php';
                    break;
                case 'messages':
                    include 'pages/messages.php';
                    break;
                case 'mentorship':
                    include 'pages/mentorship.php';
                    break;
                case 'logout':
                    session_destroy();
                    header('Location: index.php');
                    exit;
                default:
                    include 'pages/dashboard.php';
            }
            ?>
        </div>

    <?php else: ?>
        <!-- Not Logged In: Show Login Form -->
        <div class="login-container">
            <div class="login-card">
                <h2>🗺️ SKILL.MAP</h2>
                <p>Student Collaboration & Skill Mapping Platform</p>

                <div id="alertBox" style="display: none;"></div>

                <form id="loginForm" onsubmit="handleLogin(event)">
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" id="name" name="name" required placeholder="Masukkan nama lengkap">
                    </div>

                    <div class="form-group">
                        <label>NIM *</label>
                        <input type="text" id="nim" name="nim" required placeholder="Nomor Induk Mahasiswa">
                    </div>

                    <div class="form-group">
                        <label>Jurusan</label>
                        <input type="text" id="major" name="major" placeholder="Contoh: Teknik Informatika">
                    </div>

                    <div class="form-group">
                        <label>Skills (pisahkan dengan koma)</label>
                        <input type="text" id="skills" name="skills" placeholder="Contoh: Python, JavaScript, UI/UX">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">
                        Login / Register
                    </button>
                </form>

                <p style="margin-top: 20px; font-size: 0.85em; color: #5A6A7E;">
                    💡 Belum punya akun? Isi form di atas untuk membuat akun baru secara otomatis.
                </p>
            </div>
        </div>
    <?php endif; ?>

    <script>
        function handleLogin(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            formData.append('action', 'login');
            
            fetch('api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 500);
                } else {
                    showAlert('error', data.message);
                }
            })
            .catch(err => {
                showAlert('error', 'Terjadi kesalahan: ' + err.message);
            });
        }

        function showAlert(type, message) {
            const alertBox = document.getElementById('alertBox');
            alertBox.className = 'alert alert-' + type;
            alertBox.textContent = message;
            alertBox.style.display = 'block';
            
            setTimeout(() => {
                alertBox.style.display = 'none';
            }, 3000);
        }

        function openEditProfile() {
            // Implement edit profile modal
            alert('Edit profile functionality - to be implemented');
        }
    </script>
</body>
</html>