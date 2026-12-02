<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$username = $_SESSION["username"] ?? "Student";

/* =========================
   AJAX ROUTER
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    /* DELETE */
    if ($_POST['action'] === 'delete') {
        $id_mod = $_POST['id_mod'];
        $stmt = $conn->prepare("DELETE FROM modules WHERE id_mod = ? AND id_user = ?");
        $stmt->execute([$id_mod, $user_id]);

        echo json_encode(['success' => true, 'message' => 'Deleted']);
        exit();
    }

    /* UPDATE */
    if ($_POST['action'] === 'update') {
        $stmt = $conn->prepare("
            UPDATE modules 
            SET nom_mod=?, teacher=?, difficulté=?, career_importance=?, understanding_level=?, progress=?, exam_date=?
            WHERE id_mod=? AND id_user=?
        ");

        $stmt->execute([
            $_POST['nom_mod'],
            $_POST['teacher'],
            $_POST['difficulté'],
            $_POST['career_importance'],
            $_POST['understanding_level'],
            $_POST['progress'],
            $_POST['exam_date'],
            $_POST['id_mod'],
            $user_id
        ]);

        echo json_encode(['success' => true, 'message' => 'Updated']);
        exit();
    }
}

$stmt = $conn->prepare("SELECT * FROM modules WHERE id_user=? ORDER BY exam_date ASC");
$stmt->execute([$user_id]);
$modules = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_modules = count($modules);
$completed_modules = 0;
$sum = 0;

foreach ($modules as $m) {
    $sum += $m['progress'];
    if ($m['progress'] == 100) $completed_modules++;
}

$avg_progress = $total_modules ? round($sum / $total_modules) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI+ Dashboard - Learning Modules</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #137b9e;
            --primary-dark: #0d5a7a;
            --primary-light: #1a9bc9;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --light-bg: #f8f9fa;
            --border-color: #e0e0e0;
            --text-primary: #333;
            --text-secondary: #666;
            --ai-purple: #6f42c1;
        }

        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            background-color: var(--light-bg);
            color: var(--text-primary);
        }

        nav {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            padding: 0;
            box-shadow: 0 2px 10px rgba(19, 123, 158, 0.15);
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .navbar-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            gap: 2rem;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: white;
        }

        .logo-img {
            height: 45px;
            width: auto;
            display: block;
        }

        .logo::before {
            display: none !important;
        }

        .nav-center {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .user-info {
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
        }

        .nav-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background-color: white;
            color: var(--primary-color);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .btn-danger {
            background-color: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background-color: #c82333;
            transform: translateY(-2px);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .header-section {
            margin-bottom: 3rem;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .header-title h1 {
            font-size: 32px;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .header-title p {
            color: var(--text-secondary);
            font-size: 14px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
            transform: translateY(-2px);
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .stat-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary-color);
        }

        .stat-unit {
            font-size: 14px;
            color: var(--text-secondary);
            margin-top: 0.25rem;
        }

        .ai-container {
            background: linear-gradient(145deg, #ffffff 0%, #f6f0ff 100%);
            border: 1px solid #e1d5f5;
            border-left: 5px solid var(--ai-purple);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 3rem;
            box-shadow: 0 4px 15px rgba(111, 66, 193, 0.05);
        }

        .ai-header-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .ai-title {
            color: var(--ai-purple);
            font-size: 18px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-ai {
            background-color: var(--ai-purple);
            color: white;
            padding: 8px 16px;
            font-size: 13px;
        }
        .btn-ai:hover {
            background-color: #5a32a3;
            transform: translateY(-1px);
        }

        .ai-content {
            font-size: 14px;
            line-height: 1.6;
            color: #4a4a4a;
        }
        .ai-content ul {
            margin-left: 1.25rem;
            margin-top: 0.5rem;
        }

        .modules-section {
            margin-top: 3rem;
        }

        .section-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }

        .modules-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 2rem;
        }

        .module-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .module-card:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
            transform: translateY(-4px);
        }

        .module-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .module-title {
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 0.5rem;
            flex: 1;
        }

        .module-teacher {
            font-size: 12px;
            opacity: 0.9;
            margin-top: 0.5rem;
        }

        .module-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .module-body {
            padding: 1.5rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .module-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .info-label {
            font-size: 11px;
            color: var(--text-secondary);
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .progress-section {
            margin-bottom: 1.5rem;
        }

        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 13px;
            font-weight: 600;
        }

        .progress-bar {
            height: 10px;
            background-color: #edf2f7;
            border-radius: 10px;
            overflow: hidden;
            width: 100%;
            display: block;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color) 0%, var(--primary-light) 100%);
            transition: width 0.5s cubic-bezier(0.4, 0, 0.2, 1);
            display: block;
        }

        .difficulty-badge, .understanding-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .difficulty-easy, .understanding-low { background-color: #d4edda; color: #155724; }
        .difficulty-medium, .understanding-medium { background-color: #fff3cd; color: #856404; }
        .difficulty-hard, .understanding-high { background-color: #f8d7da; color: #721c24; }

        .exam-date {
            padding: 0.75rem;
            background-color: #f0f8ff;
            border-left: 3px solid var(--primary-color);
            border-radius: 4px;
            font-size: 13px;
            margin-top: 1rem;
        }

        .exam-date-label {
            color: var(--text-secondary);
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 600;
            display: block;
            margin-bottom: 0.25rem;
        }

        .exam-date-value {
            color: var(--primary-color);
            font-weight: 700;
        }

        .module-actions {
            display: flex;
            gap: 0.75rem;
            margin-top: auto;
            padding-top: 1rem;
            border-top: 1px solid var(--border-color);
        }

        .btn-small {
            flex: 1;
            padding: 0.75rem 1rem;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            text-align: center;
        }

        .btn-edit {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-edit:hover { background-color: var(--primary-dark); }

        .btn-delete {
            background-color: #f0f0f0;
            color: var(--danger);
            border: 1px solid var(--danger);
        }

        .btn-delete:hover { background-color: var(--danger); color: white; }

        .empty-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem 1rem;
            background: white;
            border-radius: 12px;
            border: 2px dashed var(--border-color);
        }

        .empty-icon { font-size: 48px; margin-bottom: 1rem; opacity: 0.5; }
        .empty-title { font-size: 18px; font-weight: 700; margin-bottom: 0.5rem; color: var(--text-primary); }
        .empty-text { color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 14px; }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: none;
            animation: slideDown 0.3s ease;
        }
        .alert.show { display: block; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        .modal-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }

        .modal-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
            padding: 40px;
            width: 90%;
            max-width: 550px;
            transform: scale(0.9);
            transition: transform 0.3s ease;
        }

        .modal-overlay.active .modal-container {
            transform: scale(1);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .modal-header h2 {
            color: var(--primary-color);
            font-size: 26px;
            font-weight: 700;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #a0aec0;
            transition: color 0.2s;
        }
        .modal-close:hover { color: var(--danger); }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .full-width { grid-column: span 2; }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group label {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            color: #4a5568;
            letter-spacing: 0.5px;
        }

        .form-group input, .form-group select {
            padding: 12px 14px;
            font-size: 15px;
            border: 2px solid #edf2f7;
            border-radius: 8px;
            background-color: #f8fafc;
            color: #2d3748;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-group input:focus, .form-group select:focus {
            border-color: var(--primary-color);
            background-color: white;
            box-shadow: 0 0 0 3px rgba(19, 123, 158, 0.1);
        }

        .modal-actions-btn {
            grid-column: span 2;
            margin-top: 10px;
            padding: 14px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .modal-actions-btn:hover { background-color: var(--primary-dark); }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 768px) {
            .navbar-container { flex-wrap: wrap; padding: 1rem; gap: 1rem; }
            .header-content { flex-direction: column; align-items: flex-start; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .modules-grid { grid-template-columns: 1fr; }
            .module-header { flex-direction: column; }
            .container { padding: 1rem; }
        }

        @media (max-width: 480px) {
            .logo { font-size: 20px; }
            .header-title h1 { font-size: 24px; }
            .stats-grid { grid-template-columns: 1fr; }
            .module-info { grid-template-columns: 1fr; }
            .nav-actions { flex-direction: column; width: 100%; }
            .btn { width: 100%; justify-content: center; }
            .form-grid { grid-template-columns: 1fr; }
            .full-width { grid-column: span 1; }
            .modal-actions-btn { grid-column: span 1; }
        }
    </style>
</head>
<body>
    <nav>
        <div class="navbar-container">
            <a href="dashboard.php" class="logo">
                <img src="logo.png" alt="AI+ Logo" class="logo-img">
                <span>AI+ Learning</span>
            </a>    
            
            <div class="nav-center">
                <div class="user-info">Welcome, <strong><?php echo htmlspecialchars($username); ?></strong></div>
            </div>

            <div class="nav-actions">
                <a href="addmodule.php" class="btn btn-primary">
                    <span>➕</span> Add Module
                </a>
                <a href="logout.php" class="btn btn-danger">
                    <span>🚪</span> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div id="alertBox" class="alert"></div>

        <div class="header-section">
            <div class="header-content">
                <div class="header-title">
                    <h1>Learning Dashboard</h1>
                    <p>Track and manage your learning modules</p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Modules</div>
                    <div class="stat-value"><?php echo $total_modules; ?></div>
                    <div class="stat-unit">modules enrolled</div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Average Progress</div>
                    <div class="stat-value"><?php echo $avg_progress; ?>%</div>
                    <div class="stat-unit">overall completion</div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Completed</div>
                    <div class="stat-value"><?php echo $completed_modules; ?></div>
                    <div class="stat-unit">modules finished</div>
                </div>

                <div class="stat-card">
                    <div class="stat-label">Remaining</div>
                    <div class="stat-value"><?php echo $total_modules - $completed_modules; ?></div>
                    <div class="stat-unit">modules in progress</div>
                </div>
            </div>

            <div class="ai-container">
                <div class="ai-header-wrapper">
                    <div class="ai-title">✨ AI Study Strategist</div>
                    <button class="btn btn-ai" onclick="generateAiInsights()">Get Action Plan</button>
                </div>
                <div class="ai-content" id="aiResponseTarget">
                    Click the button to scan your current workload, progress values, and understanding depths for an optimized path to success.
                </div>
            </div>
        </div>

        <div class="modules-section">
            <h2 class="section-title">📚 Your Modules</h2>

            <?php if ($total_modules > 0): ?>
                <div class="modules-grid">
                    <?php foreach ($modules as $module): ?>
                        <div class="module-card" id="card-<?php echo $module['id_mod']; ?>">
                            <div class="module-header">
                                <div>
                                    <div class="module-title" data-field="nom_mod"><?php echo htmlspecialchars($module['nom_mod']); ?></div>
                                    <div class="module-teacher">👨‍🏫 <span data-field="teacher"><?php echo htmlspecialchars($module['teacher']); ?></span></div>
                                </div>
                                <span class="module-badge">
                                    <?php 
                                    $difficulty = strtolower(trim($module['difficulté']));
                                    $difficulty_icons = ['easy' => '⭐', 'medium' => '⭐⭐', 'hard' => '⭐⭐⭐'];
                                    echo $difficulty_icons[$difficulty] ?? '⭐';
                                    ?>
                                </span>
                            </div>

                            <div class="module-body">
                                <div class="module-info">
                                    <div class="info-item">
                                        <div class="info-label">Difficulty</div>
                                        <div>
                                            <span class="difficulty-badge difficulty-<?php echo strtolower(trim($module['difficulté'])); ?>" data-raw-val="<?php echo htmlspecialchars($module['difficulté']); ?>" data-field="difficulté">
                                                <?php echo ucfirst($module['difficulté']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="info-item">
                                        <div class="info-label">Career Impact</div>
                                        <div class="info-value" data-field="career_importance"><?php echo htmlspecialchars($module['career_importance']); ?></div>
                                    </div>
                                    <div class="info-item full-width" style="margin-top: 0.5rem;">
                                        <div class="info-label">Understanding Level</div>
                                        <div>
                                            <span class="understanding-badge understanding-<?php echo strtolower(trim($module['understanding_level'])); ?>" data-raw-understand="<?php echo htmlspecialchars($module['understanding_level']); ?>" data-field="understanding_level">
                                                <?php echo ucfirst($module['understanding_level']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="progress-section">
                                    <div class="progress-label">
                                        <span>Progress</span>
                                        <span class="prog-text"><span data-field="progress"><?php echo intval($module['progress']); ?></span>%</span>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo intval($module['progress']); ?>%"></div>
                                    </div>
                                </div>

                                <div class="exam-date">
                                    <span class="exam-date-label">📅 Exam Date</span>
                                    <span class="exam-date-value" data-raw-date="<?php echo $module['exam_date']; ?>" data-field="exam_date">
                                        <?php 
                                        $exam_date = new DateTime($module['exam_date']);
                                        echo $exam_date->format('M d, Y');
                                        ?>
                                    </span>
                                </div>

                                <div class="module-actions">
                                    <button class="btn-small btn-edit" onclick="openEditModal(<?php echo $module['id_mod']; ?>)">
                                        ✏️ Edit
                                    </button>
                                    <button class="btn-small btn-delete" onclick="deleteModule(<?php echo $module['id_mod']; ?>, '<?php echo htmlspecialchars($module['nom_mod'], ENT_QUOTES); ?>')">
                                        🗑️ Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="modules-grid">
                    <div class="empty-state">
                        <div class="empty-icon">📦</div>
                        <div class="empty-title">No Modules Yet</div>
                        <div class="empty-text">Start your learning journey by adding your first module.</div>
                        <a href="addmodule.php" class="btn btn-primary">
                            <span>➕</span> Add Your First Module
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="modal-overlay" id="editModal">
        <div class="modal-container">
            <div class="modal-header">
                <h2>Edit Module</h2>
                <button class="modal-close" onclick="closeEditModal()">&times;</button>
            </div>
            <form id="editForm" class="form-grid" onsubmit="handleEditSubmit(event)">
                <input type="hidden" id="edit_id_mod">
                
                <div class="form-group full-width">
                    <label>Module Name</label>
                    <input type="text" id="edit_nom_mod" required>
                </div>

                <div class="form-group full-width">
                    <label>Teacher</label>
                    <input type="text" id="edit_teacher" required>
                </div>

                <div class="form-group">
                    <label>Difficulty</label>
                    <select id="edit_difficulté" required>
                        <option value="easy">Easy</option>
                        <option value="medium">Medium</option>
                        <option value="hard">Hard</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Progress (%)</label>
                    <input type="number" id="edit_progress" min="0" max="100" required>
                </div>

                <div class="form-group">
                    <label>Career Impact</label>
                    <input type="text" id="edit_career_importance" required>
                </div>

                <div class="form-group">
                    <label>Understanding Level</label>
                    <select id="edit_understanding_level" required>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label>Exam Date</label>
                    <input type="date" id="edit_exam_date" required>
                </div>

                <button type="submit" class="modal-actions-btn">Save Changes</button>
            </form>
        </div>
    </div>

    <script>
    function showAlert(message, type) {
        const box = document.getElementById("alertBox");
        box.className = `alert alert-${type} show`;
        box.innerText = message;
        setTimeout(() => box.className = "alert", 4000);
    }

    /* AI APPLICATION LOGIC ROUTER */
    function generateAiInsights() {
        const targetElement = document.getElementById('aiResponseTarget'); 
        const actionButton = document.querySelector('.btn-ai');
        
        if (targetElement) {
            targetElement.innerHTML = "<em>Analyzing your tracking metrics and generating optimized study path blueprints... Please wait...</em>";
        }
        if (actionButton) {
            actionButton.disabled = true;
            actionButton.textContent = "Analyzing...";
        }

        const formData = new FormData();
        formData.append('action', 'get_ai_insights');

        // Calls your custom centralized api.php file address
        fetch('api.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) throw new Error('Network response failure from api.php.');
            return response.json();
        })
        .then(data => {
            if (data.success) {
                targetElement.innerHTML = data.insights;
            } else {
                targetElement.innerHTML = `<span style="color: blue;">Error: ${data.message}</span>`;
            }
        })
        .catch(error => {   
            targetElement.innerHTML = `<span style="color: blue;">Connection failed: ${error.message}</span>`;
        })
        .finally(() => {
            if (actionButton) {
                actionButton.disabled = false;
                actionButton.textContent = "Get Action Plan";
            }
        });
    }

    /* DELETE OPERATION */
    function deleteModule(id, name) {
        if (!confirm(`Delete ${name}?`)) return;

        const fd = new FormData();
        fd.append("action", "delete");
        fd.append("id_mod", id);

        fetch("dashboard.php", { method: "POST", body: fd })
        .then(r => r.json())
        .then(d => {
            showAlert(d.message, d.success ? "success" : "error");
            if (d.success) setTimeout(() => location.reload(), 800);
        });
    }

    /* MODAL WINDOW INTERACTION LOGIC */
    function openEditModal(id) {
        const card = document.getElementById(`card-${id}`);
        if (!card) return;

        document.getElementById('edit_id_mod').value = id;
        document.getElementById('edit_nom_mod').value = card.querySelector('[data-field="nom_mod"]').innerText;
        document.getElementById('edit_teacher').value = card.querySelector('[data-field="teacher"]').innerText;
        document.getElementById('edit_difficulté').value = card.querySelector('[data-field="difficulté"]').getAttribute('data-raw-val');
        document.getElementById('edit_progress').value = parseInt(card.querySelector('[data-field="progress"]').innerText);
        document.getElementById('edit_career_importance').value = card.querySelector('[data-field="career_importance"]').innerText;
        document.getElementById('edit_understanding_level').value = card.querySelector('[data-field="understanding_level"]').getAttribute('data-raw-understand');
        document.getElementById('edit_exam_date').value = card.querySelector('[data-field="exam_date"]').getAttribute('data-raw-date');

        document.getElementById('editModal').classList.add('active');
    }

    function closeEditModal() {
        document.getElementById('editModal').classList.remove('active');
    }

    function handleEditSubmit(e) {
        e.preventDefault();
        
        const fd = new FormData();
        fd.append('action', 'update');
        fd.append('id_mod', document.getElementById('edit_id_mod').value);
        fd.append('nom_mod', document.getElementById('edit_nom_mod').value);
        fd.append('teacher', document.getElementById('edit_teacher').value);
        fd.append('difficulté', document.getElementById('edit_difficulté').value);
        fd.append('progress', document.getElementById('edit_progress').value);
        fd.append('career_importance', document.getElementById('edit_career_importance').value);
        fd.append('understanding_level', document.getElementById('edit_understanding_level').value);
        fd.append('exam_date', document.getElementById('edit_exam_date').value);

        fetch("dashboard.php", { method: "POST", body: fd })
        .then(r => r.json())
        .then(d => {
            showAlert(d.message, d.success ? "success" : "error");
            closeEditModal();
            if (d.success) setTimeout(() => location.reload(), 800);
        });
    }
    </script>
</body>
</html>