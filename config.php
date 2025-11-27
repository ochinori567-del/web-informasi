<?php
/**
 * config.php
 * File konfigurasi database dan session untuk Skill Map
 */

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');              // Username MySQL kamu
define('DB_PASS', '');                  // Password MySQL (kosong kalau default XAMPP)
define('DB_NAME', 'skill_map');         // Nama database

// Site Configuration
define('SITE_NAME', 'SKILL MAP');
define('SITE_URL', 'http://localhost/skill_map');

// Create database connection (URUTAN PENTING: host, user, pass, dbname)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

// Get current user ID from session
$current_user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

// Function to get current user data
function getCurrentUser($conn, $user_id) {
    if (!$user_id) return null;
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    return $user;
}

// Function to add points and update level
function addPoints($conn, $user_id, $points, $activity_description) {
    // Get current user data
    $stmt = $conn->prepare("SELECT points, level, xp FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    
    if (!$user) return false;
    
    $new_points = $user['points'] + $points;
    $new_xp = $user['xp'] + $points;
    $new_level = $user['level'];
    
    // Calculate level up (100 XP per level)
    $xp_for_next_level = $new_level * 100;
    while ($new_xp >= $xp_for_next_level) {
        $new_level++;
        $new_xp -= $xp_for_next_level;
        $xp_for_next_level = $new_level * 100;
    }
    
    // Update user
    $stmt = $conn->prepare("UPDATE users SET points = ?, level = ?, xp = ? WHERE id = ?");
    $stmt->bind_param("iiii", $new_points, $new_level, $new_xp, $user_id);
    $stmt->execute();
    $stmt->close();
    
    // Log activity
    $stmt = $conn->prepare("INSERT INTO activities (user_id, activity_type, description, points_earned) VALUES (?, 'points', ?, ?)");
    $stmt->bind_param("isi", $user_id, $activity_description, $points);
    $stmt->execute();
    $stmt->close();
    
    return true;
}

// Function to check and award badges
function checkAndAwardBadges($conn, $user_id) {
    // Get user stats
    $stmt = $conn->prepare("
        SELECT 
            u.points,
            u.level,
            COUNT(DISTINCT us.id) as skill_count,
            COUNT(DISTINCT p.id) as project_count,
            COUNT(DISTINCT c.id) as cert_count,
            COUNT(DISTINCT m.id) as message_count
        FROM users u
        LEFT JOIN user_skills us ON u.id = us.user_id
        LEFT JOIN projects p ON u.id = p.user_id
        LEFT JOIN certificates c ON u.id = c.user_id
        LEFT JOIN messages m ON u.id = m.sender_id
        WHERE u.id = ?
        GROUP BY u.id
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats = $result->fetch_assoc();
    $stmt->close();
    
    // Define badge conditions
    $badge_conditions = [
        ['id' => 1, 'condition' => true], // First Step - always awarded after profile
        ['id' => 2, 'condition' => $stats['skill_count'] >= 5], // Skill Master
        ['id' => 3, 'condition' => $stats['project_count'] >= 1], // Project Starter
        ['id' => 4, 'condition' => $stats['cert_count'] >= 3], // Certificate Collector
        ['id' => 6, 'condition' => $stats['level'] >= 5], // Level 5
        ['id' => 7, 'condition' => $stats['level'] >= 10], // Level 10
        ['id' => 9, 'condition' => $stats['message_count'] >= 50], // Social Butterfly
    ];
    
    foreach ($badge_conditions as $badge) {
        if ($badge['condition']) {
            // Check if user already has this badge
            $stmt = $conn->prepare("SELECT id FROM user_badges WHERE user_id = ? AND badge_id = ?");
            $stmt->bind_param("ii", $user_id, $badge['id']);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 0) {
                // Award badge
                $stmt = $conn->prepare("INSERT INTO user_badges (user_id, badge_id) VALUES (?, ?)");
                $stmt->bind_param("ii", $user_id, $badge['id']);
                $stmt->execute();
            }
            $stmt->close();
        }
    }
}

// Function to get user badges
function getUserBadges($conn, $user_id) {
    $stmt = $conn->prepare("
        SELECT b.name, b.description, b.icon, ub.earned_at
        FROM user_badges ub
        JOIN badges b ON ub.badge_id = b.id
        WHERE ub.user_id = ?
        ORDER BY ub.earned_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $badges = [];
    while ($row = $result->fetch_assoc()) {
        $badges[] = $row;
    }
    $stmt->close();
    return $badges;
}

// Function to get user activities
function getUserActivities($conn, $user_id, $limit = 20) {
    $stmt = $conn->prepare("
        SELECT activity_type, description, points_earned, created_at
        FROM activities
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT ?
    ");
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $activities = [];
    while ($row = $result->fetch_assoc()) {
        $activities[] = $row;
    }
    $stmt->close();
    return $activities;
}

// Function to get community statistics
function getCommunityStats($conn) {
    $stats = [];
    
    // Total users
    $result = $conn->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $result->fetch_assoc()['count'];
    
    // Total vacancies
    $result = $conn->query("SELECT COUNT(*) as count FROM vacancies WHERE status = 'Open'");
    $stats['total_vacancies'] = $result->fetch_assoc()['count'];
    
    // Total projects
    $result = $conn->query("SELECT COUNT(*) as count FROM projects");
    $stats['total_projects'] = $result->fetch_assoc()['count'];
    
    // Total certificates
    $result = $conn->query("SELECT COUNT(*) as count FROM certificates");
    $stats['total_certificates'] = $result->fetch_assoc()['count'];
    
    return $stats;
}

// Function to get skill statistics
function getSkillStats($conn, $limit = 10) {
    $stmt = $conn->prepare("
        SELECT skill_name, user_count, category
        FROM community_stats
        ORDER BY user_count DESC
        LIMIT ?
    ");
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $skills = [];
    while ($row = $result->fetch_assoc()) {
        $skills[] = $row;
    }
    $stmt->close();
    return $skills;
}

// Function to search partners by skills
function searchPartners($conn, $skills_array, $exclude_user_id = null) {
    if (empty($skills_array)) return [];
    
    $skill_placeholders = implode(',', array_fill(0, count($skills_array), '?'));
    
    $query = "
        SELECT DISTINCT u.id, u.name, u.skills, u.major, u.level
        FROM users u
        WHERE u.id != ? AND (";
    
    $conditions = [];
    foreach ($skills_array as $skill) {
        $conditions[] = "u.skills LIKE ?";
    }
    $query .= implode(' OR ', $conditions) . ")";
    
    $stmt = $conn->prepare($query);
    
    // Bind parameters
    $types = 'i' . str_repeat('s', count($skills_array));
    $params = [$exclude_user_id];
    foreach ($skills_array as $skill) {
        $params[] = '%' . $skill . '%';
    }
    
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $partners = [];
    while ($row = $result->fetch_assoc()) {
        $partners[] = $row;
    }
    $stmt->close();
    
    return $partners;
}

// Function to get unread message count
function getUnreadMessageCount($conn, $user_id) {
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_assoc()['count'];
    $stmt->close();
    return $count;
}

// Function to sanitize input
function sanitize($conn, $data) {
    return $conn->real_escape_string(trim($data));
}

// Function to validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Get current user data if logged in
$current_user = getCurrentUser($conn, $current_user_id);

// Get community statistics
$stats = getCommunityStats($conn);
?>