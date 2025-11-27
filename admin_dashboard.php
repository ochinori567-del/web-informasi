<?php
/**
 * admin_dashboard.php
 * Admin Panel untuk CRUD Management Database SKILL MAP
 */

require_once 'config.php';

// Check if user is admin (you can add admin field to users table)
// For now, just check if logged in
if (!$current_user_id) {
    header('Location: index.php');
    exit;
}

$page_title = 'Admin Dashboard';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - SKILL MAP</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #E8D8F0 0%, #C8B8D8 100%);
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #E8A8D0;
        }

        .header h1 {
            color: #2A3A4E;
            font-size: 2em;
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

        .btn-success {
            background: #8BC34A;
            color: white;
        }

        .btn-danger {
            background: #E8584D;
            color: white;
        }

        .btn-warning {
            background: #FFC107;
            color: #2A3A4E;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 0.85em;
        }

        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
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
        }

        .tab:hover {
            background: #DCC8E8;
        }

        .tab.active {
            background: #E8A8D0;
            color: #2A3A4E;
            border-color: #E8A8D0;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #E8A8D0 0%, #C898B8 100%);
            padding: 20px;
            border-radius: 12px;
            color: white;
            text-align: center;
        }

        .stat-card h3 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .stat-card p {
            font-size: 0.9em;
            opacity: 0.9;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .data-table thead {
            background: #E8A8D0;
            color: #2A3A4E;
        }

        .data-table th,
        .data-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }

        .data-table tbody tr:hover {
            background: #F8F3FB;
        }

        .data-table th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85em;
            letter-spacing: 0.5px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 16px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .form-group {
            margin-bottom: 20px;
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

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .search-bar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search-bar input {
            flex: 1;
            padding: 12px;
            border: 2px solid #DCC8E8;
            border-radius: 8px;
            font-size: 1em;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
        }

        .badge-success {
            background: #8BC34A;
            color: white;
        }

        .badge-danger {
            background: #E8584D;
            color: white;
        }

        .badge-warning {
            background: #FFC107;
            color: #2A3A4E;
        }

        .badge-info {
            background: #3D6BA3;
            color: white;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
        }

        .alert.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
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

        .actions {
            display: flex;
            gap: 8px;
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #5A6A7E;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #5A6A7E;
        }

        .empty-state h3 {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>🛠️ Admin Dashboard</h1>
                <p style="color: #5A6A7E; margin-top: 5px;">Manage SKILL MAP Database</p>
            </div>
            <div>
                <a href="index.php" class="btn btn-primary">← Back to Main</a>
            </div>
        </div>

        <!-- Alert Messages -->
        <div id="alertMessage" class="alert"></div>

        <!-- Statistics -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <h3 id="totalUsers">0</h3>
                <p>Total Users</p>
            </div>
            <div class="stat-card">
                <h3 id="totalSkills">0</h3>
                <p>Total Skills</p>
            </div>
            <div class="stat-card">
                <h3 id="totalProjects">0</h3>
                <p>Total Projects</p>
            </div>
            <div class="stat-card">
                <h3 id="totalVacancies">0</h3>
                <p>Active Vacancies</p>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <div class="tab active" onclick="switchTab('users')">👥 Users</div>
            <div class="tab" onclick="switchTab('skills')">💡 Skills</div>
            <div class="tab" onclick="switchTab('vacancies')">📋 Vacancies</div>
            <div class="tab" onclick="switchTab('projects')">📊 Projects</div>
            <div class="tab" onclick="switchTab('certificates')">🎓 Certificates</div>
            <div class="tab" onclick="switchTab('badges')">🏆 Badges</div>
            <div class="tab" onclick="switchTab('messages')">💬 Messages</div>
        </div>

        <!-- Tab Content: Users -->
        <div id="users-tab" class="tab-content active">
            <div class="search-bar">
                <input type="text" id="searchUsers" placeholder="Search users by name or NIM...">
                <button class="btn btn-primary" onclick="searchData('users')">Search</button>
                <button class="btn btn-success" onclick="openModal('user')">+ Add User</button>
            </div>
            <div id="usersTable"></div>
        </div>

        <!-- Tab Content: Skills -->
        <div id="skills-tab" class="tab-content">
            <div class="search-bar">
                <input type="text" id="searchSkills" placeholder="Search skills...">
                <button class="btn btn-primary" onclick="searchData('skills')">Search</button>
                <button class="btn btn-success" onclick="openModal('skill')">+ Add Skill</button>
            </div>
            <div id="skillsTable"></div>
        </div>

        <!-- Tab Content: Vacancies -->
        <div id="vacancies-tab" class="tab-content">
            <div class="search-bar">
                <input type="text" id="searchVacancies" placeholder="Search vacancies...">
                <button class="btn btn-primary" onclick="searchData('vacancies')">Search</button>
            </div>
            <div id="vacanciesTable"></div>
        </div>

        <!-- Tab Content: Projects -->
        <div id="projects-tab" class="tab-content">
            <div class="search-bar">
                <input type="text" id="searchProjects" placeholder="Search projects...">
                <button class="btn btn-primary" onclick="searchData('projects')">Search</button>
            </div>
            <div id="projectsTable"></div>
        </div>

        <!-- Tab Content: Certificates -->
        <div id="certificates-tab" class="tab-content">
            <div class="search-bar">
                <input type="text" id="searchCertificates" placeholder="Search certificates...">
                <button class="btn btn-primary" onclick="searchData('certificates')">Search</button>
            </div>
            <div id="certificatesTable"></div>
        </div>

        <!-- Tab Content: Badges -->
        <div id="badges-tab" class="tab-content">
            <div class="search-bar">
                <button class="btn btn-success" onclick="openModal('badge')">+ Add Badge</button>
            </div>
            <div id="badgesTable"></div>
        </div>

        <!-- Tab Content: Messages -->
        <div id="messages-tab" class="tab-content">
            <div id="messagesTable"></div>
        </div>
    </div>

    <!-- Modal for Add/Edit -->
    <div id="formModal" class="modal">
        <div class="modal-content">
            <h2 id="modalTitle">Add Item</h2>
            <div id="modalForm"></div>
            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button class="btn btn-success" onclick="submitForm()">Save</button>
                <button class="btn btn-danger" onclick="closeModal()">Cancel</button>
            </div>
        </div>
    </div>

    <script>
        let currentTab = 'users';
        let currentEditId = null;
        let currentEditType = null;

        // Load stats on page load
        window.onload = function() {
            loadStats();
            loadData('users');
        };

        // Switch between tabs
        function switchTab(tab) {
            currentTab = tab;
            
            // Update tab buttons
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            event.target.classList.add('active');
            
            // Update tab content
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            document.getElementById(tab + '-tab').classList.add('active');
            
            // Load data for the tab
            loadData(tab);
        }

        // Load statistics
        function loadStats() {
            fetch('admin_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=get_stats'
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('totalUsers').textContent = data.stats.users;
                    document.getElementById('totalSkills').textContent = data.stats.skills;
                    document.getElementById('totalProjects').textContent = data.stats.projects;
                    document.getElementById('totalVacancies').textContent = data.stats.vacancies;
                }
            });
        }

        // Load data for specific table
        function loadData(type) {
            const tableId = type + 'Table';
            document.getElementById(tableId).innerHTML = '<div class="loading">Loading...</div>';
            
            fetch('admin_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'action=get_' + type
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    renderTable(type, data.data);
                }
            });
        }

        // Render table based on type
        function renderTable(type, data) {
            const tableId = type + 'Table';
            
            if (data.length === 0) {
                document.getElementById(tableId).innerHTML = `
                    <div class="empty-state">
                        <h3>No data available</h3>
                        <p>Add your first ${type} to get started</p>
                    </div>
                `;
                return;
            }

            let html = '<table class="data-table"><thead><tr>';
            
            // Table headers based on type
            switch(type) {
                case 'users':
                    html += '<th>ID</th><th>Name</th><th>NIM</th><th>Major</th><th>Level</th><th>Points</th><th>Actions</th>';
                    break;
                case 'skills':
                    html += '<th>ID</th><th>Skill Name</th><th>Category</th><th>Description</th><th>Actions</th>';
                    break;
                case 'vacancies':
                    html += '<th>ID</th><th>Project</th><th>Owner</th><th>Skills Needed</th><th>Status</th><th>Actions</th>';
                    break;
                case 'projects':
                    html += '<th>ID</th><th>Name</th><th>Owner</th><th>Status</th><th>Progress</th><th>Actions</th>';
                    break;
                case 'certificates':
                    html += '<th>ID</th><th>Name</th><th>Owner</th><th>Issuer</th><th>Date</th><th>Actions</th>';
                    break;
                case 'badges':
                    html += '<th>ID</th><th>Name</th><th>Description</th><th>Icon</th><th>Actions</th>';
                    break;
                case 'messages':
                    html += '<th>ID</th><th>From</th><th>To</th><th>Message</th><th>Read</th><th>Date</th><th>Actions</th>';
                    break;
            }
            
            html += '</tr></thead><tbody>';
            
            // Table rows
            data.forEach(item => {
                html += '<tr>';
                switch(type) {
                    case 'users':
                        html += `
                            <td>${item.id}</td>
                            <td><strong>${item.name}</strong></td>
                            <td>${item.nim}</td>
                            <td>${item.major || '-'}</td>
                            <td><span class="badge badge-info">Lvl ${item.level}</span></td>
                            <td>${item.points}</td>
                            <td class="actions">
                                <button class="btn btn-warning btn-small" onclick="editItem('user', ${item.id})">Edit</button>
                                <button class="btn btn-danger btn-small" onclick="deleteItem('user', ${item.id})">Delete</button>
                            </td>
                        `;
                        break;
                    case 'skills':
                        html += `
                            <td>${item.id}</td>
                            <td><strong>${item.skill_name}</strong></td>
                            <td>${item.category || '-'}</td>
                            <td>${item.description ? item.description.substring(0, 50) + '...' : '-'}</td>
                            <td class="actions">
                                <button class="btn btn-warning btn-small" onclick="editItem('skill', ${item.id})">Edit</button>
                                <button class="btn btn-danger btn-small" onclick="deleteItem('skill', ${item.id})">Delete</button>
                            </td>
                        `;
                        break;
                    case 'vacancies':
                        html += `
                            <td>${item.id}</td>
                            <td><strong>${item.project_name}</strong></td>
                            <td>${item.user_name || 'Unknown'}</td>
                            <td>${item.required_skills}</td>
                            <td><span class="badge badge-${item.status === 'Open' ? 'success' : 'danger'}">${item.status}</span></td>
                            <td class="actions">
                                <button class="btn btn-danger btn-small" onclick="deleteItem('vacancy', ${item.id})">Delete</button>
                            </td>
                        `;
                        break;
                    case 'projects':
                        html += `
                            <td>${item.id}</td>
                            <td><strong>${item.name}</strong></td>
                            <td>${item.user_name || 'Unknown'}</td>
                            <td><span class="badge badge-info">${item.status}</span></td>
                            <td>${item.progress}%</td>
                            <td class="actions">
                                <button class="btn btn-danger btn-small" onclick="deleteItem('project', ${item.id})">Delete</button>
                            </td>
                        `;
                        break;
                    case 'certificates':
                        html += `
                            <td>${item.id}</td>
                            <td><strong>${item.name}</strong></td>
                            <td>${item.user_name || 'Unknown'}</td>
                            <td>${item.issuer}</td>
                            <td>${item.date_obtained || '-'}</td>
                            <td class="actions">
                                <button class="btn btn-danger btn-small" onclick="deleteItem('certificate', ${item.id})">Delete</button>
                            </td>
                        `;
                        break;
                    case 'badges':
                        html += `
                            <td>${item.id}</td>
                            <td><strong>${item.name}</strong></td>
                            <td>${item.description}</td>
                            <td>${item.icon || '-'}</td>
                            <td class="actions">
                                <button class="btn btn-warning btn-small" onclick="editItem('badge', ${item.id})">Edit</button>
                                <button class="btn btn-danger btn-small" onclick="deleteItem('badge', ${item.id})">Delete</button>
                            </td>
                        `;
                        break;
                    case 'messages':
                        html += `
                            <td>${item.id}</td>
                            <td>${item.sender_name}</td>
                            <td>${item.receiver_name}</td>
                            <td>${item.message.substring(0, 50)}...</td>
                            <td><span class="badge badge-${item.is_read ? 'success' : 'warning'}">${item.is_read ? 'Read' : 'Unread'}</span></td>
                            <td>${new Date(item.created_at).toLocaleDateString()}</td>
                            <td class="actions">
                                <button class="btn btn-danger btn-small" onclick="deleteItem('message', ${item.id})">Delete</button>
                            </td>
                        `;
                        break;
                }
                html += '</tr>';
            });
            
            html += '</tbody></table>';
            document.getElementById(tableId).innerHTML = html;
        }

        // Open modal for add/edit
        function openModal(type, id = null) {
            currentEditType = type;
            currentEditId = id;
            
            document.getElementById('modalTitle').textContent = id ? 'Edit ' + type : 'Add ' + type;
            
            let formHtml = '';
            
            switch(type) {
                case 'user':
                    formHtml = `
                        <div class="form-group">
                            <label>Name *</label>
                            <input type="text" id="form_name" required>
                        </div>
                        <div class="form-group">
                            <label>NIM *</label>
                            <input type="text" id="form_nim" required>
                        </div>
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" id="form_email">
                        </div>
                        <div class="form-group">
                            <label>Major</label>
                            <input type="text" id="form_major">
                        </div>
                        <div class="form-group">
                            <label>Skills (comma separated)</label>
                            <input type="text" id="form_skills">
                        </div>
                    `;
                    break;
                case 'skill':
                    formHtml = `
                        <div class="form-group">
                            <label>Skill Name *</label>
                            <input type="text" id="form_skill_name" required>
                        </div>
                        <div class="form-group">
                            <label>Category</label>
                            <select id="form_category">
                                <option value="">Select Category</option>
                                <option value="Frontend">Frontend</option>
                                <option value="Backend">Backend</option>
                                <option value="Database">Database</option>
                                <option value="Design">Design</option>
                                <option value="DevOps">DevOps</option>
                                <option value="AI/ML">AI/ML</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea id="form_description"></textarea>
                        </div>
                    `;
                    break;
                case 'badge':
                    formHtml = `
                        <div class="form-group">
                            <label>Badge Name *</label>
                            <input type="text" id="form_name" required>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea id="form_description"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Icon (emoji)</label>
                            <input type="text" id="form_icon" placeholder="🏆">
                        </div>
                        <div class="form-group">
                            <label>Requirement</label>
                            <input type="text" id="form_requirement">
                        </div>
                    `;
                    break;
            }
            
            document.getElementById('modalForm').innerHTML = formHtml;
            document.getElementById('formModal').classList.add('active');
            
            // If editing, load existing data
            if (id) {
                loadEditData(type, id);
            }
        }

        // Load data for editing
        function loadEditData(type, id) {
            fetch('admin_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=get_single&type=${type}&id=${id}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success && data.data) {
                    const item = data.data;
                    
                    switch(type) {
                        case 'user':
                            document.getElementById('form_name').value = item.name || '';
                            document.getElementById('form_nim').value = item.nim || '';
                            document.getElementById('form_email').value = item.email || '';
                            document.getElementById('form_major').value = item.major || '';
                            document.getElementById('form_skills').value = item.skills || '';
                            break;
                        case 'skill':
                            document.getElementById('form_skill_name').value = item.skill_name || '';
                            document.getElementById('form_category').value = item.category || '';
                            document.getElementById('form_description').value = item.description || '';
                            break;
                        case 'badge':
                            document.getElementById('form_name').value = item.name || '';
                            document.getElementById('form_description').value = item.description || '';
                            document.getElementById('form_icon').value = item.icon || '';
                            document.getElementById('form_requirement').value = item.requirement || '';
                            break;
                    }
                }
            });
        }

        // Close modal
        function closeModal() {
            document.getElementById('formModal').classList.remove('active');
            currentEditId = null;
            currentEditType = null;
        }

        // Submit form
        function submitForm() {
            let formData = 'action=' + (currentEditId ? 'update' : 'add') + '_' + currentEditType;
            
            if (currentEditId) {
                formData += '&id=' + currentEditId;
            }
            
            switch(currentEditType) {
                case 'user':
                    formData += '&name=' + encodeURIComponent(document.getElementById('form_name').value);
                    formData += '&nim=' + encodeURIComponent(document.getElementById('form_nim').value);
                    formData += '&email=' + encodeURIComponent(document.getElementById('form_email').value);
                    formData += '&major=' + encodeURIComponent(document.getElementById('form_major').value);
                    formData += '&skills=' + encodeURIComponent(document.getElementById('form_skills').value);
                    break;
                case 'skill':
                    formData += '&skill_name=' + encodeURIComponent(document.getElementById('form_skill_name').value);
                    formData += '&category=' + encodeURIComponent(document.getElementById('form_category').value);
                    formData += '&description=' + encodeURIComponent(document.getElementById('form_description').value);
                    break;
                case 'badge':
                    formData += '&name=' + encodeURIComponent(document.getElementById('form_name').value);
                    formData += '&description=' + encodeURIComponent(document.getElementById('form_description').value);
                    formData += '&icon=' + encodeURIComponent(document.getElementById('form_icon').value);
                    formData += '&requirement=' + encodeURIComponent(document.getElementById('form_requirement').value);
                    break;
            }
            
            fetch('admin_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    closeModal();
                    loadData(currentEditType + 's');
                    loadStats();
                } else {
                    showAlert('error', data.message);
                }
            });
        }

        // Edit item
        function editItem(type, id) {
            openModal(type, id);
        }

        // Delete item
        function deleteItem(type, id) {
            if (!confirm('Are you sure you want to delete this item?')) {
                return;
            }
            
            fetch('admin_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=delete_${type}&id=${id}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    loadData(currentTab);
                    loadStats();
                } else {
                    showAlert('error', data.message);
                }
            });
        }

        // Search data
        function searchData(type) {
            const searchValue = document.getElementById('search' + type.charAt(0).toUpperCase() + type.slice(1)).value;
            
            fetch('admin_api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=search_${type}&query=${encodeURIComponent(searchValue)}`
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    renderTable(type, data.data);
                }
            });
        }

        // Show alert message
        function showAlert(type, message) {
            const alert = document.getElementById('alertMessage');
            alert.className = 'alert alert-' + (type === 'success' ? 'success' : 'error') + ' active';
            alert.textContent = message;
            
            setTimeout(() => {
                alert.classList.remove('active');
            }, 3000);
        }
    </script>
</body>
</html>