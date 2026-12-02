<?php
require "db.php";
session_start();

// Redirect if already logged in
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = trim($_POST["nom"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];
    
    // Validation
    if (empty($nom) || empty($email) || empty($password)) {
        $error = "Please fill in all fields";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match";
    } else {
        // Check if email already exists
        $check_sql = "SELECT id_user FROM users WHERE email_user = :email";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->execute([":email" => $email]);
        
        if ($check_stmt->rowCount() > 0) {
            $error = "Email already registered. Please login instead.";
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $sql = "INSERT INTO users (nom_user, email_user, mot_de_pass)
                    VALUES (:nom, :email, :password)";
            $stmt = $conn->prepare($sql);
            
            $stmt->execute([
                ":nom" => $nom,
                ":email" => $email,
                ":password" => $hashedPassword
            ]);
            
            $user_id = $conn->lastInsertId();
            $_SESSION["user_id"] = $user_id;
            $_SESSION["username"] = $nom;
            header("Location: dashboard.php");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI+ Register Page</title>
    <style>
        *{
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
        }
        body{
            display: flex;
            height: 100vh;
        }
        .left{
           width: 40%; 
           display: flex;
           justify-content: center;
           align-items: center;
        }
        .container{
            width: 300px;
        }
        h2{
            margin-bottom: 20px;
            font-size: 32px;
            color: #137b9e;
        }
        label{
            display: block;
            margin-top: 10px;
            font-weight: 600;
            color: #333;
        }
        input{
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 8px;
            border: 1px solid #828181;
        }
        button{
            width: 100%;
            padding: 12px;
            margin-top: 20px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            background-color: #137b9e;
            color: aliceblue;
            font-weight: 600;
            font-size: 16px;
        }
        button:hover{
            background-color: #0d5a7a;
        }
        .right {
            width: 60%;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }
        .right img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .error {
            color: #dc2626;
            font-size: 14px;
            margin-top: 10px;
            text-align: center;
        }
        .login-text {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }
        .login-text a {
            color: #137b9e;
            text-decoration: none;
            font-weight: 600;
        }
        .login-text a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="left">
        <div class="container">
            <form method="POST">
                <h2>Register</h2>
                <label>Full Name</label>
                <input type="text" name="nom" placeholder="Enter your name" required>
                
                <label>Email</label>
                <input type="email" name="email" placeholder="Enter your email" required>
                
                <label>Password</label>
                <input type="password" name="password" placeholder="Enter password (min 6 characters)" required>
                
                <label>Confirm Password</label>
                <input type="password" name="confirm_password" placeholder="Confirm your password" required>
                
                <?php if(!empty($error)): ?>
                    <div class="error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <button type="submit" name="register">Register</button>
            </form>
            <div class="login-text">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div> 
    </div>
    <div class="right">
        <img src="image.png" alt="image">
    </div>
</body>
</html>