<?php
session_start();
require_once 'db.php'; 

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION["user_id"]; 
    $module_name = $_POST['module_name'];
    $teacher = $_POST['teacher'];
    $difficulty = $_POST['difficulty'];
    $career_importance = $_POST['career_importance'];
    $progress = $_POST['progress']; // Get progress from form
    $understanding_level = $_POST['understanding_level']; // Get understanding level from form
    $exam_date = $_POST['exam_date'];

    try {
        // Fixed SQL to include progress and understanding_level
        $sql = "INSERT INTO modules (id_user, nom_mod, teacher, difficulté, career_importance, progress, understanding_level, exam_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        
        $stmt->execute([
            $user_id, 
            $module_name, 
            $teacher, 
            $difficulty, 
            $career_importance, 
            $progress,           // Now using the submitted value
            $understanding_level, // Now storing understanding level
            $exam_date
        ]);

        header("Location: dashboard.php");
        exit();
    } catch (PDOException $e) {
        die("Database Error: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Module - AI+ Learning</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #137b9e 0%, #0d5a7a 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            padding: 40px;
            width: 100%;
            max-width: 500px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #137b9e;
            font-size: 28px;
            margin-bottom: 8px;
        }

        .header p {
            color: #666;
            font-size: 14px;
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        label {
            color: #333;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        input[type="text"],
        input[type="number"],
        input[type="date"],
        select {
            padding: 12px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.3s ease;
            background-color: #fafafa;
            color: #333;
        }

        input[type="text"]:focus,
        input[type="number"]:focus,
        input[type="date"]:focus,
        select:focus {
            outline: none;
            border-color: #137b9e;
            background-color: white;
            box-shadow: 0 0 0 3px rgba(19, 123, 158, 0.1);
        }

        select {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%23137b9e' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 36px;
        }

        button {
            padding: 14px 24px;
            background: linear-gradient(135deg, #137b9e 0%, #0d5a7a 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(19, 123, 158, 0.3);
        }

        button:active {
            transform: translateY(0);
        }

        .back-link {
            text-align: center;
            margin-top: 20px;
        }

        .back-link a {
            color: #137b9e;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-link a:hover {
            text-decoration: underline;
        }

        @media (max-width: 480px) {
            .container {
                padding: 30px 20px;
            }

            .header h1 {
                font-size: 24px;
            }

            button {
                padding: 12px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📚 Add New Module</h1>
            <p>Register your learning module details</p>
        </div>

        <form method="POST">
            <div class="form-group">
                <label for="module_name">Module Name</label>
                <input type="text" id="module_name" name="module_name" placeholder="module name" required>
            </div>

            <div class="form-group">
                <label for="teacher">Teacher</label>
                <input type="text" id="teacher" name="teacher" placeholder="teacher name" required>
            </div>

            <div class="form-group">
                <label for="difficulty">Difficulty Level</label>
                <select id="difficulty" name="difficulty" required>
                    <option value="">Select difficulty...</option>
                    <option value="easy">⭐ Easy</option>
                    <option value="medium">⭐⭐ Medium</option>
                    <option value="hard">⭐⭐⭐ Hard</option>
                </select>
            </div>

            <div class="form-group">
                <label for="career_importance">Career Importance</label>
                <select id="career_importance" name="career_importance" required>
                    <option value="">Select importance...</option>
                    <option value="low">Low</option>
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                </select>
            </div>

            <div class="form-group">
                <label for="progress">Progress (%)</label>
                <input type="number" id="progress" name="progress" min="0" max="100" value="0" placeholder="0-100" required>
            </div>

            <div class="form-group">
                <label for="understanding_level">Understanding Level</label>
                <select id="understanding_level" name="understanding_level" required>
                    <option value="">Select level...</option>
                    <option value="low">Low</option>
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                </select>
            </div>

            <div class="form-group">
                <label for="exam_date">Exam Date</label>
                <input type="date" id="exam_date" name="exam_date" required>
            </div>

            <button type="submit">➕ Add Module</button>
        </form>
        
        <div class="back-link">
            <a href="dashboard.php">← Back to Dashboard</a>
        </div>
    </div>
</body>
</html>