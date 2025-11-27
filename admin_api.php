<?php
/**
 * admin_api.php
 * API handler untuk semua CRUD operations Admin Panel
 */

require_once 'config.php';

header('Content-Type: application/json');

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Check if user is logged in (add admin check here if needed)
if (!$current_user_id) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit;
}

// Get action from POST data
$action = isset($_POST['action']) ? $_POST['action'] : '';

switch ($action) {
    
    // ===== GET STATISTICS =====
    case 'get_stats':
        $stats = [
            'users' => 0,
            'skills' => 0,
            'projects' => 0,
            'vacancies' => 0
        ];
        
        $result = $conn->query("SELECT COUNT(*) as count FROM users");
        $stats['users'] = $result->fetch_assoc()['count'];
        
        $result = $conn->query("SELECT COUNT(*) as count FROM skills");
        $stats['skills'] = $result->fetch_assoc()['count'];
        
        $result = $conn->query("SELECT COUNT(*) as count FROM projects");
        $stats['projects'] = $result->fetch_assoc()['count'];
        
        $result = $conn->query("SELECT COUNT(*) as count FROM vacancies WHERE status = 'Open'");
        $stats['vacancies'] = $result->fetch_assoc()['count'];
        
        echo json_encode(['success' => true, 'stats' => $stats]);
        break;
    
    // ===== GET ALL USERS =====
    case 'get_users':
        $stmt = $conn->prepare("SELECT id, name, nim, email, major, skills, points, level, xp, created_at FROM users ORDER BY created_at DESC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $users]);
        break;
    
    // ===== GET ALL SKILLS =====
    case 'get_skills':
        $stmt = $conn->prepare("SELECT * FROM skills ORDER BY skill_name ASC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $skills = [];
        while ($row = $result->fetch_assoc()) {
            $skills[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $skills]);
        break;
    
    // ===== GET ALL VACANCIES =====
    case 'get_vacancies':
        $stmt = $conn->prepare("
            SELECT v.*, u.name as user_name 
            FROM vacancies v 
            LEFT JOIN users u ON v.user_id = u.id 
            ORDER BY v.created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $vacancies = [];
        while ($row = $result->fetch_assoc()) {
            $vacancies[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $vacancies]);
        break;
    
    // ===== GET ALL PROJECTS =====
    case 'get_projects':
        $stmt = $conn->prepare("
            SELECT p.*, u.name as user_name 
            FROM projects p 
            LEFT JOIN users u ON p.user_id = u.id 
            ORDER BY p.created_at DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $projects = [];
        while ($row = $result->fetch_assoc()) {
            $projects[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $projects]);
        break;
    
    // ===== GET ALL CERTIFICATES =====
    case 'get_certificates':
        $stmt = $conn->prepare("
            SELECT c.*, u.name as user_name 
            FROM certificates c 
            LEFT JOIN users u ON c.user_id = u.id 
            ORDER BY c.date_obtained DESC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $certificates = [];
        while ($row = $result->fetch_assoc()) {
            $certificates[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $certificates]);
        break;
    
    // ===== GET ALL BADGES =====
    case 'get_badges':
        $stmt = $conn->prepare("SELECT * FROM badges ORDER BY id ASC");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $badges = [];
        while ($row = $result->fetch_assoc()) {
            $badges[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $badges]);
        break;
    
    // ===== GET ALL MESSAGES =====
    case 'get_messages':
        $stmt = $conn->prepare("
            SELECT m.*, 
                   u1.name as sender_name,
                   u2.name as receiver_name
            FROM messages m
            LEFT JOIN users u1 ON m.sender_id = u1.id
            LEFT JOIN users u2 ON m.receiver_id = u2.id
            ORDER BY m.created_at DESC
            LIMIT 100
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $messages = [];
        while ($row = $result->fetch_assoc()) {
            $messages[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $messages]);
        break;
    
    // ===== GET SINGLE ITEM =====
    case 'get_single':
        $type = $_POST['type'];
        $id = intval($_POST['id']);
        
        $table = '';
        switch($type) {
            case 'user': $table = 'users'; break;
            case 'skill': $table = 'skills'; break;
            case 'badge': $table = 'badges'; break;
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid type']);
                exit;
        }
        
        $stmt = $conn->prepare("SELECT * FROM $table WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $data]);
        break;
    
    // ===== ADD USER =====
    case 'add_user':
        $name = sanitize($conn, $_POST['name']);
        $nim = sanitize($conn, $_POST['nim']);
        $email = isset($_POST['email']) ? sanitize($conn, $_POST['email']) : '';
        $major = isset($_POST['major']) ? sanitize($conn, $_POST['major']) : '';
        $skills = isset($_POST['skills']) ? sanitize($conn, $_POST['skills']) : '';
        
        if (empty($name) || empty($nim)) {
            echo json_encode(['success' => false, 'message' => 'Name and NIM are required']);
            exit;
        }
        
        // Check if NIM already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE nim = ?");
        $stmt->bind_param("s", $nim);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'NIM already exists']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO users (name, nim, email, major, skills) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $nim, $email, $major, $skills);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'User added successfully']);
        break;
    
    // ===== UPDATE USER =====
    case 'update_user':
        $id = intval($_POST['id']);
        $name = sanitize($conn, $_POST['name']);
        $nim = sanitize($conn, $_POST['nim']);
        $email = isset($_POST['email']) ? sanitize($conn, $_POST['email']) : '';
        $major = isset($_POST['major']) ? sanitize($conn, $_POST['major']) : '';
        $skills = isset($_POST['skills']) ? sanitize($conn, $_POST['skills']) : '';
        
        if (empty($name) || empty($nim)) {
            echo json_encode(['success' => false, 'message' => 'Name and NIM are required']);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE users SET name = ?, nim = ?, email = ?, major = ?, skills = ? WHERE id = ?");
        $stmt->bind_param("sssssi", $name, $nim, $email, $major, $skills, $id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'User updated successfully']);
        break;
    
    // ===== DELETE USER =====
    case 'delete_user':
        $id = intval($_POST['id']);
        
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'User deleted successfully']);
        break;
    
    // ===== ADD SKILL =====
    case 'add_skill':
        $skill_name = sanitize($conn, $_POST['skill_name']);
        $category = isset($_POST['category']) ? sanitize($conn, $_POST['category']) : '';
        $description = isset($_POST['description']) ? sanitize($conn, $_POST['description']) : '';
        
        if (empty($skill_name)) {
            echo json_encode(['success' => false, 'message' => 'Skill name is required']);
            exit;
        }
        
        // Check if skill already exists
        $stmt = $conn->prepare("SELECT id FROM skills WHERE skill_name = ?");
        $stmt->bind_param("s", $skill_name);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Skill already exists']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO skills (skill_name, category, description) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $skill_name, $category, $description);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Skill added successfully']);
        break;
    
    // ===== UPDATE SKILL =====
    case 'update_skill':
        $id = intval($_POST['id']);
        $skill_name = sanitize($conn, $_POST['skill_name']);
        $category = isset($_POST['category']) ? sanitize($conn, $_POST['category']) : '';
        $description = isset($_POST['description']) ? sanitize($conn, $_POST['description']) : '';
        
        if (empty($skill_name)) {
            echo json_encode(['success' => false, 'message' => 'Skill name is required']);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE skills SET skill_name = ?, category = ?, description = ? WHERE id = ?");
        $stmt->bind_param("sssi", $skill_name, $category, $description, $id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Skill updated successfully']);
        break;
    
    // ===== DELETE SKILL =====
    case 'delete_skill':
        $id = intval($_POST['id']);
        
        $stmt = $conn->prepare("DELETE FROM skills WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Skill deleted successfully']);
        break;
    
    // ===== DELETE VACANCY =====
    case 'delete_vacancy':
        $id = intval($_POST['id']);
        
        $stmt = $conn->prepare("DELETE FROM vacancies WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Vacancy deleted successfully']);
        break;
    
    // ===== DELETE PROJECT =====
    case 'delete_project':
        $id = intval($_POST['id']);
        
        $stmt = $conn->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Project deleted successfully']);
        break;
    
    // ===== DELETE CERTIFICATE =====
    case 'delete_certificate':
        $id = intval($_POST['id']);
        
        $stmt = $conn->prepare("DELETE FROM certificates WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Certificate deleted successfully']);
        break;
    
    // ===== ADD BADGE =====
    case 'add_badge':
        $name = sanitize($conn, $_POST['name']);
        $description = isset($_POST['description']) ? sanitize($conn, $_POST['description']) : '';
        $icon = isset($_POST['icon']) ? sanitize($conn, $_POST['icon']) : '';
        $requirement = isset($_POST['requirement']) ? sanitize($conn, $_POST['requirement']) : '';
        
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Badge name is required']);
            exit;
        }
        
        $stmt = $conn->prepare("INSERT INTO badges (name, description, icon, requirement) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $description, $icon, $requirement);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Badge added successfully']);
        break;
    
    // ===== UPDATE BADGE =====
    case 'update_badge':
        $id = intval($_POST['id']);
        $name = sanitize($conn, $_POST['name']);
        $description = isset($_POST['description']) ? sanitize($conn, $_POST['description']) : '';
        $icon = isset($_POST['icon']) ? sanitize($conn, $_POST['icon']) : '';
        $requirement = isset($_POST['requirement']) ? sanitize($conn, $_POST['requirement']) : '';
        
        if (empty($name)) {
            echo json_encode(['success' => false, 'message' => 'Badge name is required']);
            exit;
        }
        
        $stmt = $conn->prepare("UPDATE badges SET name = ?, description = ?, icon = ?, requirement = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $name, $description, $icon, $requirement, $id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Badge updated successfully']);
        break;
    
    // ===== DELETE BADGE =====
    case 'delete_badge':
        $id = intval($_POST['id']);
        
        $stmt = $conn->prepare("DELETE FROM badges WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Badge deleted successfully']);
        break;
    
    // ===== DELETE MESSAGE =====
    case 'delete_message':
        $id = intval($_POST['id']);
        
        $stmt = $conn->prepare("DELETE FROM messages WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        
        echo json_encode(['success' => true, 'message' => 'Message deleted successfully']);
        break;
    
    // ===== SEARCH USERS =====
    case 'search_users':
        $query = sanitize($conn, $_POST['query']);
        
        $stmt = $conn->prepare("
            SELECT id, name, nim, email, major, skills, points, level, xp, created_at 
            FROM users 
            WHERE name LIKE ? OR nim LIKE ? OR major LIKE ?
            ORDER BY created_at DESC
        ");
        $search_term = '%' . $query . '%';
        $stmt->bind_param("sss", $search_term, $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $users]);
        break;
    
    // ===== SEARCH SKILLS =====
    case 'search_skills':
        $query = sanitize($conn, $_POST['query']);
        
        $stmt = $conn->prepare("
            SELECT * FROM skills 
            WHERE skill_name LIKE ? OR category LIKE ?
            ORDER BY skill_name ASC
        ");
        $search_term = '%' . $query . '%';
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $skills = [];
        while ($row = $result->fetch_assoc()) {
            $skills[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $skills]);
        break;
    
    // ===== SEARCH VACANCIES =====
    case 'search_vacancies':
        $query = sanitize($conn, $_POST['query']);
        
        $stmt = $conn->prepare("
            SELECT v.*, u.name as user_name 
            FROM vacancies v 
            LEFT JOIN users u ON v.user_id = u.id 
            WHERE v.project_name LIKE ? OR v.required_skills LIKE ?
            ORDER BY v.created_at DESC
        ");
        $search_term = '%' . $query . '%';
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $vacancies = [];
        while ($row = $result->fetch_assoc()) {
            $vacancies[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $vacancies]);
        break;
    
    // ===== SEARCH PROJECTS =====
    case 'search_projects':
        $query = sanitize($conn, $_POST['query']);
        
        $stmt = $conn->prepare("
            SELECT p.*, u.name as user_name 
            FROM projects p 
            LEFT JOIN users u ON p.user_id = u.id 
            WHERE p.name LIKE ? OR p.description LIKE ?
            ORDER BY p.created_at DESC
        ");
        $search_term = '%' . $query . '%';
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $projects = [];
        while ($row = $result->fetch_assoc()) {
            $projects[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $projects]);
        break;
    
    // ===== SEARCH CERTIFICATES =====
    case 'search_certificates':
        $query = sanitize($conn, $_POST['query']);
        
        $stmt = $conn->prepare("
            SELECT c.*, u.name as user_name 
            FROM certificates c 
            LEFT JOIN users u ON c.user_id = u.id 
            WHERE c.name LIKE ? OR c.issuer LIKE ?
            ORDER BY c.date_obtained DESC
        ");
        $search_term = '%' . $query . '%';
        $stmt->bind_param("ss", $search_term, $search_term);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $certificates = [];
        while ($row = $result->fetch_assoc()) {
            $certificates[] = $row;
        }
        $stmt->close();
        
        echo json_encode(['success' => true, 'data' => $certificates]);
        break;
    
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

$conn->close();
?>