<?php
/**
 * api.php - UPDATED VERSION
 * Menambahkan endpoint get_skill_stats untuk mapping.php
 */

require_once 'config.php';

header('Content-Type: application/json');

// Check if request method is POST or GET
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

switch ($action) {
    
    // ===== SKILL STATS - NEW ENDPOINT =====
    case 'get_skill_stats':
        // Get all skills from all users and count them
        $query = "SELECT skills FROM users WHERE skills IS NOT NULL AND skills != ''";
        $result = $conn->query($query);
        
        $skill_count = [];
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // Split skills by comma
                $skills_array = array_map('trim', explode(',', $row['skills']));
                
                foreach ($skills_array as $skill) {
                    if (!empty($skill)) {
                        // Normalize skill name (capitalize first letter)
                        $skill = ucfirst(strtolower($skill));
                        
                        if (isset($skill_count[$skill])) {
                            $skill_count[$skill]++;
                        } else {
                            $skill_count[$skill] = 1;
                        }
                    }
                }
            }
        }
        
        // Convert to array and sort by count (descending)
        $skills_output = [];
        $id = 1;
        foreach ($skill_count as $name => $count) {
            $skills_output[] = [
                'id' => $id++,
                'name' => $name,
                'count' => $count
            ];
        }
        
        // Sort by count descending
        usort($skills_output, function($a, $b) {
            return $b['count'] - $a['count'];
        });
        
        // Limit to top 20 skills
        $skills_output = array_slice($skills_output, 0, 20);
        
        echo json_encode([
            'success' => true, 
            'skills' => $skills_output,
            'total_skills' => count($skill_count)
        ]);
        break;
    
    // ===== USER ACTIONS =====
    case 'login':
        $name = sanitize($conn, $_POST['name']);
        $nim = sanitize($conn, $_POST['nim']);
        $major = isset($_POST['major']) ? sanitize($conn, $_POST['major']) : '';
        $skills = isset($_POST['skills']) ? sanitize($conn, $_POST['skills']) : '';
        
        if (empty($name) || empty($nim)) {
            echo json_encode(['success' => false, 'message' => 'Nama dan NIM wajib diisi']);
            exit;
        }
        
        // Check if user exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE nim = ?");
        $stmt->bind_param("s", $nim);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            // Update existing user
            $user = $result->fetch_assoc();
            $stmt = $conn->prepare("UPDATE users SET name = ?, major = ?, skills = ?, updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("sssi", $name, $major, $skills, $user['id']);
            $stmt->execute();
            $_SESSION['user_id'] = $user['id'];
            
            addPoints($conn, $user['id'], 10, 'Profile updated');
        } else {
            // Create new user
            $stmt = $conn->prepare("INSERT INTO users (name, nim, major, skills) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $nim, $major, $skills);
            $stmt->execute();
            $_SESSION['user_id'] = $conn->insert_id;
            
            addPoints($conn, $_SESSION['user_id'], 50, 'Profile created');
            checkAndAwardBadges($conn, $_SESSION['user_id']);
        }
        
        $stmt->close();
        echo json_encode(['success' => true, 'message' => 'Profile saved successfully']);
        break;
    
    case 'logout':
        session_destroy();
        echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
        break;
    
    // ===== VACANCY ACTIONS =====
    case 'add_vacancy':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $project_name = sanitize($conn, $_POST['project_name']);
        $required_skills = sanitize($conn, $_POST['required_skills']);
        $description = sanitize($conn, $_POST['description']);
        
        if (empty($project_name) || empty($required_skills)) {
            echo json_encode(['success' => false, 'message' => 'Project name and skills are required']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO vacancies (user_id, project_name, required_skills, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $current_user_id, $project_name, $required_skills, $description);
        $stmt->execute();
        $vacancy_id = $conn->insert_id;
        $stmt->close();
        
        addPoints($conn, $current_user_id, 15, 'Vacancy published: ' . $project_name);
        
        echo json_encode(['success' => true, 'message' => 'Vacancy published', 'vacancy_id' => $vacancy_id]);
        break;
    
    case 'get_vacancies':
        $limit = isset($_POST['limit']) ? intval($_POST['limit']) : 10;
        
        $stmt = $conn->prepare("
            SELECT v.*, u.name as user_name 
            FROM vacancies v 
            LEFT JOIN users u ON v.user_id = u.id 
            WHERE v.status = 'Open'
            ORDER BY v.created_at DESC 
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $vacancies = [];
        while ($row = $result->fetch_assoc()) {
            $vacancies[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'vacancies' => $vacancies]);
        break;
    
    case 'apply_vacancy':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $vacancy_id = intval($_POST['vacancy_id']);
        $message = isset($_POST['message']) ? sanitize($conn, $_POST['message']) : '';
        
        // Check if already applied
        $stmt = $conn->prepare("SELECT id FROM vacancy_applications WHERE vacancy_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $vacancy_id, $current_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'You have already applied to this vacancy']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO vacancy_applications (vacancy_id, user_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $vacancy_id, $current_user_id, $message);
        $stmt->execute();
        $stmt->close();
        
        addPoints($conn, $current_user_id, 5, 'Applied to vacancy');
        
        echo json_encode(['success' => true, 'message' => 'Application submitted']);
        break;
    
    // ===== NOTIFICATIONS =====
    case 'get_notifications':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $stmt = $conn->prepare("
            SELECT * FROM notifications 
            WHERE user_id = ? 
            ORDER BY created_at DESC 
            LIMIT 10
        ");
        $stmt->bind_param("i", $current_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $notifications = [];
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'notifications' => $notifications]);
        break;
    
    case 'respond_application':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $application_id = intval($_POST['application_id']);
        $status = sanitize($conn, $_POST['status']);
        $notification_id = isset($_POST['notification_id']) ? intval($_POST['notification_id']) : 0;
        
        // Update application status
        $stmt = $conn->prepare("UPDATE vacancy_applications SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $application_id);
        $stmt->execute();
        $stmt->close();
        
        // Mark notification as read
        if ($notification_id > 0) {
            $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
            $stmt->bind_param("i", $notification_id);
            $stmt->execute();
            $stmt->close();
        }
        
        echo json_encode(['success' => true, 'message' => 'Application updated']);
        break;
    
    // ===== PROJECT ACTIONS =====
    case 'add_project':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $project_name = sanitize($conn, $_POST['project_name']);
        $description = isset($_POST['description']) ? sanitize($conn, $_POST['description']) : '';
        
        if (empty($project_name)) {
            echo json_encode(['success' => false, 'message' => 'Project name is required']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO projects (user_id, name, description) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $current_user_id, $project_name, $description);
        $stmt->execute();
        $project_id = $conn->insert_id;
        $stmt->close();
        
        // Add default milestones
        $default_milestones = [
            'Project Planning',
            'Design Phase',
            'Development',
            'Testing',
            'Deployment'
        ];
        
        foreach ($default_milestones as $index => $milestone) {
            $stmt = $conn->prepare("INSERT INTO project_milestones (project_id, title, order_position) VALUES (?, ?, ?)");
            $stmt->bind_param("isi", $project_id, $milestone, $index);
            $stmt->execute();
        }
        $stmt->close();
        
        addPoints($conn, $current_user_id, 20, 'Project created: ' . $project_name);
        checkAndAwardBadges($conn, $current_user_id);
        
        echo json_encode(['success' => true, 'message' => 'Project created', 'project_id' => $project_id]);
        break;
    
    case 'get_projects':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $stmt = $conn->prepare("SELECT * FROM projects WHERE user_id = ? ORDER BY created_at DESC");
        $stmt->bind_param("i", $current_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $projects = [];
        while ($row = $result->fetch_assoc()) {
            // Get milestones
            $stmt2 = $conn->prepare("SELECT * FROM project_milestones WHERE project_id = ? ORDER BY order_position");
            $stmt2->bind_param("i", $row['id']);
            $stmt2->execute();
            $result2 = $stmt2->get_result();
            
            $row['milestones'] = [];
            while ($milestone = $result2->fetch_assoc()) {
                $row['milestones'][] = $milestone;
            }
            $stmt2->close();
            
            $projects[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'projects' => $projects]);
        break;
    
    case 'update_milestone':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $milestone_id = intval($_POST['milestone_id']);
        $completed = intval($_POST['completed']);
        
        $stmt = $conn->prepare("UPDATE project_milestones SET completed = ? WHERE id = ?");
        $stmt->bind_param("ii", $completed, $milestone_id);
        $stmt->execute();
        $stmt->close();
        
        if ($completed) {
            addPoints($conn, $current_user_id, 10, 'Milestone completed');
        }
        
        echo json_encode(['success' => true, 'message' => 'Milestone updated']);
        break;
    
    case 'delete_project':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $project_id = intval($_POST['project_id']);
        
        $stmt = $conn->prepare("DELETE FROM projects WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $project_id, $current_user_id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Project deleted']);
        break;
    
    // ===== CERTIFICATE ACTIONS =====
    case 'add_certificate':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $cert_name = sanitize($conn, $_POST['cert_name']);
        $issuer = sanitize($conn, $_POST['issuer']);
        $date_obtained = isset($_POST['date_obtained']) ? sanitize($conn, $_POST['date_obtained']) : null;
        $credential_id = isset($_POST['credential_id']) ? sanitize($conn, $_POST['credential_id']) : '';
        
        if (empty($cert_name) || empty($issuer)) {
            echo json_encode(['success' => false, 'message' => 'Certificate name and issuer are required']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO certificates (user_id, name, issuer, date_obtained, credential_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $current_user_id, $cert_name, $issuer, $date_obtained, $credential_id);
        $stmt->execute();
        $cert_id = $conn->insert_id;
        $stmt->close();
        
        addPoints($conn, $current_user_id, 25, 'Certificate added: ' . $cert_name);
        checkAndAwardBadges($conn, $current_user_id);
        
        echo json_encode(['success' => true, 'message' => 'Certificate added', 'cert_id' => $cert_id]);
        break;
    
    case 'get_certificates':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $stmt = $conn->prepare("SELECT * FROM certificates WHERE user_id = ? ORDER BY date_obtained DESC");
        $stmt->bind_param("i", $current_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $certificates = [];
        while ($row = $result->fetch_assoc()) {
            $certificates[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'certificates' => $certificates]);
        break;
    
    case 'delete_certificate':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $cert_id = intval($_POST['cert_id']);
        
        $stmt = $conn->prepare("DELETE FROM certificates WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $cert_id, $current_user_id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Certificate deleted']);
        break;
    
    // ===== MESSAGE ACTIONS =====
    case 'get_all_users':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        // Get all users except current user
        $stmt = $conn->prepare("SELECT id, name, email, major, skills, level FROM users WHERE id != ? ORDER BY name ASC");
        $stmt->bind_param("i", $current_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'users' => $users]);
        break;
    
    case 'get_conversations':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        // Get all conversations with last message and unread count
        $query = "
            SELECT DISTINCT
                CASE 
                    WHEN m.sender_id = ? THEN m.receiver_id 
                    ELSE m.sender_id 
                END as user_id,
                CASE 
                    WHEN m.sender_id = ? THEN u2.name 
                    ELSE u1.name 
                END as user_name,
                (SELECT MAX(created_at) FROM messages 
                 WHERE (sender_id = ? AND receiver_id = user_id) 
                    OR (receiver_id = ? AND sender_id = user_id)) as last_message_time,
                (SELECT message FROM messages 
                 WHERE (sender_id = ? AND receiver_id = user_id) 
                    OR (receiver_id = ? AND sender_id = user_id)
                 ORDER BY created_at DESC LIMIT 1) as last_message,
                (SELECT COUNT(*) FROM messages 
                 WHERE receiver_id = ? 
                   AND sender_id = user_id 
                   AND is_read = 0) as unread_count
            FROM messages m
            LEFT JOIN users u1 ON m.sender_id = u1.id
            LEFT JOIN users u2 ON m.receiver_id = u2.id
            WHERE m.sender_id = ? OR m.receiver_id = ?
            ORDER BY last_message_time DESC
        ";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("iiiiiiiii", 
            $current_user_id, $current_user_id, 
            $current_user_id, $current_user_id,
            $current_user_id, $current_user_id,
            $current_user_id,
            $current_user_id, $current_user_id
        );
        $stmt->execute();
        $result = $stmt->get_result();
        
        $conversations = [];
        $seen_users = [];
        while ($row = $result->fetch_assoc()) {
            if (!in_array($row['user_id'], $seen_users)) {
                $conversations[] = $row;
                $seen_users[] = $row['user_id'];
            }
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'conversations' => $conversations]);
        break;
    
    case 'get_messages':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $user_id = intval($_POST['user_id']);
        
        $stmt = $conn->prepare("
            SELECT m.*,
                   u1.name as sender_name,
                   u2.name as receiver_name,
                   (m.sender_id = ?) as is_sender,
                   DATE_FORMAT(m.created_at, '%H:%i %d/%m') as created_at
            FROM messages m
            LEFT JOIN users u1 ON m.sender_id = u1.id
            LEFT JOIN users u2 ON m.receiver_id = u2.id
            WHERE (m.sender_id = ? AND m.receiver_id = ?)
               OR (m.sender_id = ? AND m.receiver_id = ?)
            ORDER BY m.created_at ASC
        ");
        $stmt->bind_param("iiiii", $current_user_id, $current_user_id, $user_id, $user_id, $current_user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            $messages[] = $row;
        }
        $stmt->close();
        
        // Mark messages as read
        $stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?");
        $stmt->bind_param("ii", $current_user_id, $user_id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'messages' => $messages]);
        break;
    
    case 'send_message':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $receiver_id = intval($_POST['receiver_id']);
        $message = sanitize($conn, $_POST['message']);
        
        if (empty($message)) {
            echo json_encode(['success' => false, 'message' => 'Message cannot be empty']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->bind_param("iis", $current_user_id, $receiver_id, $message);
        $stmt->execute();
        $message_id = $conn->insert_id;
        $stmt->close();
        
        addPoints($conn, $current_user_id, 2, 'Message sent');
        
        echo json_encode(['success' => true, 'message_id' => $message_id]);
        break;
    
    // ===== PARTNER DETAIL =====
    case 'get_user_detail':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Please login first']);
            exit;
        }
        
        $user_id = intval($_POST['user_id']);
        
        // Get user basic info
        $stmt = $conn->prepare("
            SELECT 
                id, 
                name, 
                email, 
                nim, 
                major, 
                skills, 
                level, 
                points,
                bio,
                created_at
            FROM users 
            WHERE id = ?
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            exit;
        }
        
        $user = $result->fetch_assoc();
        $stmt->close();
        
        // Get projects completed count
        $stmt = $conn->prepare("
            SELECT COUNT(*) as total 
            FROM projects 
            WHERE user_id = ? AND status = 'completed'
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $projects_data = $result->fetch_assoc();
        $user['projects_completed'] = $projects_data['total'];
        $stmt->close();
        
        // Get certificates count
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM certificates WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $certs_data = $result->fetch_assoc();
        $user['certificates_count'] = $certs_data['total'];
        $stmt->close();
        
        // Get badges (if table exists)
        $user['badges'] = [];
        $check_table = $conn->query("SHOW TABLES LIKE 'user_badges'");
        if ($check_table->num_rows > 0) {
            $stmt = $conn->prepare("
                SELECT b.name, b.description, b.icon 
                FROM user_badges ub
                LEFT JOIN badges b ON ub.badge_id = b.id
                WHERE ub.user_id = ?
                ORDER BY ub.awarded_at DESC
            ");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            $badges = [];
            while ($row = $result->fetch_assoc()) {
                $badges[] = $row;
            }
            $user['badges'] = $badges;
            $stmt->close();
        }
        
        echo json_encode(['success' => true, 'user' => $user]);
        break;
    
    // ===== SEARCH & STATS =====
    case 'search_partners':
        $search_query = isset($_POST['search']) ? sanitize($conn, $_POST['search']) : '';
        
        if (empty($search_query)) {
            echo json_encode(['success' => false, 'message' => 'Search query is required']);
            exit;
        }
        
        $skills_array = array_map('trim', explode(',', $search_query));
        $partners = searchPartners($conn, $skills_array, $current_user_id);
        
        echo json_encode(['success' => true, 'partners' => $partners]);
        break;
    
    case 'get_user_data':
        if (!$current_user_id) {
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
            exit;
        }
        
        $user = getCurrentUser($conn, $current_user_id);
        $badges = getUserBadges($conn, $current_user_id);
        $activities = getUserActivities($conn, $current_user_id, 10);
        $unread_count = getUnreadMessageCount($conn, $current_user_id);
        
        echo json_encode([
            'success' => true,
            'user' => $user,
            'badges' => $badges,
            'activities' => $activities,
            'unread_count' => $unread_count
        ]);
        break;
    
    // ===== DASHBOARD STATS =====
    case 'get_dashboard_stats':
        $stats = [];
        
        // Get member count
        $result = $conn->query("SELECT COUNT(*) as total FROM users");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['memberCount'] = $row['total'];
        }
        
        // Get vacancy count
        $result = $conn->query("SELECT COUNT(*) as total FROM vacancies WHERE status = 'Open'");
        if ($result) {
            $row = $result->fetch_assoc();
            $stats['vacancyCount'] = $row['total'];
        }
        
        // Get project count
        if ($current_user_id) {
            $stmt = $conn->prepare("SELECT COUNT(*) as total FROM projects WHERE user_id = ?");
            $stmt->bind_param("i", $current_user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result) {
                $row = $result->fetch_assoc();
                $stats['projectCount'] = $row['total'];
            }
            $stmt->close();
        }
        
        echo json_encode(['success' => true, 'data' => $stats]);
        break;
    
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

$conn->close();
?>