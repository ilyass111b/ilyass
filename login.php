<?php
require "db.php";
session_start();

// Redirect if already logged in
if (isset($_SESSION["user_id"])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $password = $_POST["password"];

    $sql = "SELECT * FROM users WHERE email_user = :email";
    $stmt = $conn->prepare($sql);
    $stmt->execute([":email" => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user["mot_de_pass"])) {
        $_SESSION["user_id"] = $user["id_user"];
        $_SESSION["username"] = $user["nom_user"];
        header("Location: dashboard.php");
        exit();
    } else {
        $error = "Invalid email or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI+ login page</title>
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
        .register-text {
            text-align: center;
            margin-top: 15px;
            font-size: 14px;
        }
        .register-text a {
            color: #137b9e;
            text-decoration: none;
            font-weight: 600;
        }
        .register-text a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="left">
        <div class="container">
            <form method="POST">
                <h2>Login</h2>
                <label>Email</label>
                <input type="email" name="email" placeholder="Email" required>
                <label>Password</label>
                <input type="password" name="password" placeholder="Password" required>
                <?php if(!empty($error)): ?>
                    <div class="error"><?php echo $error; ?></div>
                <?php endif; ?>
                <button type="submit" name="login">Login</button>
            </form>
            <div class="register-text">
                Don't have an account? <a href="REGISTER.php">Register here</a>
            </div>
        </div> 
    </div>
    <div class="right">
        <img src="image.png" alt="image">
    </div>
</body>
</html>