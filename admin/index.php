<?php
session_start();
require_once "conn.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = $_POST["username"];
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT id, username, password FROM registration WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $user, $hashed_password);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            $_SESSION["admin_id"] = $id;
            $_SESSION["username"] = $user;

            header("Location: admin_dashboard.php");
            exit;
        } else {
            $error = "❌ Invalid password";
        }
    } else {
        $error = "❌ Username not found";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Login - KSL</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<style>
:root {
    --ksl-blue: #003366;
    --ksl-gold: #D4AF37;
    --ksl-danger: #c62828;
}

body {
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, var(--ksl-blue), #004080);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

.login-box {
    background: white;
    border-radius: 12px;
    width: 100%;
    max-width: 340px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    text-align: center;
    margin: 20px;
}

.ksl-logo img {
    height: 70px;
    margin-bottom: 10px;
}

.ksl-logo h1 {
    font-family: 'Playfair Display', serif;
    color: var(--ksl-blue);
    font-size: 1.5rem;
    font-weight: 700;
    margin: 10px 0;
}

h2 {
    margin-top: 0;
    font-size: 1.3rem;
    color: #333;
}

.ip-warning {
    background: rgba(198, 40, 40, 0.1);
    color: var(--ksl-danger);
    padding: 10px 15px;
    border-radius: 8px;
    margin: 15px auto;
    font-size: 0.9rem;
    border-left: 4px solid var(--ksl-danger);
    max-width: 300px;
    text-align: left;
    display: flex;
    align-items: center;
    gap: 8px;
}

.input-group {
    margin-bottom: 20px;
    text-align: left;
    width: 100%;
    max-width: 300px;
    margin-left: auto;
    margin-right: auto;
}

.input-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: var(--ksl-blue);
}

.input-group input {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 16px;
    box-sizing: border-box;
}

.btn-login {
    width: 100%;
    max-width: 300px;
    padding: 12px;
    border: none;
    border-radius: 8px;
    background-color: #003366; 
    color: white;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s;
    box-sizing: border-box;
}

.btn-login:hover {
    background-color: #002855;
}

.error {
    color: red;
    margin-bottom: 15px;
    font-weight: bold;
}
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</head>
<body>

<div class="login-box">

    <div class="ksl-logo">
        <img src="logo/ksl_logo.png" alt="KSL Logo">
        <h1>Kathmandu School of Law</h1>
    </div>


    <div class="ip-warning">
        🔒 Access restricted to college network only
    </div>

    <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post">

        <div class="input-group">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" placeholder="username" required>
        </div>

        <div class="input-group">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" placeholder="••••••••" required>
        </div>

        <button type="submit" class="btn-login">
            <i class="fas fa-sign-in-alt"></i> Login
        </button>

    </form>

</div>

</body>
</html>