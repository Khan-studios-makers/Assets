<?php
session_start();
require_once 'Config/db.php';
require_once 'includes/audit_log.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $selectedRole = $_POST['role'];

    $stmt = $conn->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ?");

    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password_hash']) && $user['role'] === $selectedRole) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            write_audit_log($conn, 'logged_in', 'user', (int) $user['id'], 'User logged in');
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Incorrect password, or selected role doesn't match your account.";
        }
    } else {
        $error = "User not found.";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - NBL Asset Management</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
            overflow: hidden;
            background-image:
                linear-gradient(135deg, rgba(26,26,46,0.85), rgba(13,13,26,0.9)),
                url('images/image.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .brand-tag {
            position: absolute;
            top: 40px;
            left: 50px;
            color: #C9A961;
            font-size: 13px;
            letter-spacing: 3px;
            text-transform: uppercase;
            font-weight: 600;
            opacity: 0;
            animation: fadeIn 0.8s ease forwards;
        }

        .brand-footer {
            position: absolute;
            bottom: 30px;
            left: 50px;
            color: #b8b8c8;
            font-size: 12px;
            opacity: 0;
            animation: fadeIn 0.8s ease forwards 0.3s;
        }

        @keyframes fadeIn {
            to { opacity: 1; }
        }

        .login-box {
            background: rgba(255,255,255,0.12);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 45px 40px;
            border-radius: 14px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.35);
            width: 340px;
            border: 1px solid rgba(255,255,255,0.2);
            opacity: 0;
            transform: translateY(25px);
            animation: fadeUp 0.7s ease forwards 0.15s;
            position: relative;
            z-index: 2;
        }

        @keyframes fadeUp {
            to { opacity: 1; transform: translateY(0); }
        }

        .login-box h2 {
            color: #ffffff;
            font-size: 22px;
            margin-bottom: 5px;
        }

        .login-box .sub {
            color: #d8d8e8;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .field {
            position: relative;
            margin-bottom: 22px;
        }

        .field input {
            width: 100%;
            padding: 14px 12px 8px 12px;
            border: none;
            border-bottom: 2px solid rgba(255,255,255,0.35);
            background: transparent;
            font-size: 15px;
            outline: none;
            color: #ffffff;
            transition: border-color 0.3s ease;
        }

        .field input::placeholder { color: transparent; }

        .field input:focus {
            border-bottom-color: #C9A961;
        }

        .field label {
            position: absolute;
            left: 12px;
            top: 14px;
            color: #d8d8e8;
            font-size: 15px;
            pointer-events: none;
            transition: all 0.2s ease;
        }

        .field input:focus + label,
        .field input:not(:placeholder-shown) + label {
            top: -8px;
            font-size: 12px;
            color: #C9A961;
        }

        .field select {
            width: 100%;
            padding: 12px;
            font-size: 15px;
            outline: none;
            color: #ffffff;
            background: transparent;
            border: none;
            border-bottom: 2px solid rgba(255,255,255,0.35);
        }

        .field select option {
            color: #1A1A2E;
        }

        button {
            width: 100%;
            padding: 13px;
            background-color: #C9A961;
            color: #1A1A2E;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 8px;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.3px;
            transition: background-color 0.3s ease, transform 0.15s ease, box-shadow 0.3s ease;
        }

        button:hover {
            background-color: #e0bd7a;
            box-shadow: 0 8px 20px rgba(201,169,97,0.4);
        }

        button:active {
            transform: scale(0.97);
        }

        .error {
            color: #ffb3b3;
            background: rgba(176,0,32,0.25);
            padding: 10px 12px;
            border-radius: 6px;
            text-align: center;
            font-size: 13px;
            margin-bottom: 18px;
            animation: shake 0.4s ease;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-6px); }
            75% { transform: translateX(6px); }
        }

        .register-link {
            display: block;
            text-align: center;
            margin-top: 16px;
            color: #C9A961;
            text-decoration: none;
            font-size: 13px;
        }

        .register-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .brand-tag, .brand-footer { left: 20px; }
            .login-box { width: 90%; padding: 35px 25px; }
        }
    </style>
</head>
<body>
    <div class="brand-tag">IT Solutions Department · Nile Breweries Limited</div>

    <div class="login-box">
        <h2>Welcome back</h2>
        <p class="sub">Sign in to continue</p>

        <?php if ($error) echo "<div class='error'>$error</div>"; ?>

        <form method="POST" action="login.php">
            <div class="field">
                <input type="text" name="username" placeholder=" " required>
                <label>Username</label>
            </div>
            <div class="field">
                <input type="password" name="password" placeholder=" " required>
                <label>Password</label>
            </div>
            <div class="field">
                <select name="role" required>
                    <option value="">-- Select Role --</option>
                    <option value="Admin">Admin</option>
                    <option value="IT Staff">IT Staff</option>
                    <option value="Technician">Technician</option>
                    <option value="Intern">Intern</option>
                </select>
            </div>
            <button type="submit">Login</button>
        </form>

        <a href="register_technician.php" class="register-link">New technician? Register here →</a>
    </div>

    <div class="brand-footer">© <?php echo date("Y"); ?> Nile Breweries Limited · Jinja Branch</div>
</body>
</html>
