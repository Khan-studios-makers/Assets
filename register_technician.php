<?php
require_once 'Config/db.php';
require_once 'includes/audit_log.php';

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $specialty = trim($_POST['specialty']);
    $work_experience = trim($_POST['work_experience']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Check username doesn't already exist
    $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $checkResult = $check->get_result();

    if ($checkResult->num_rows > 0) {
        $error = "That username is already taken. Please choose another.";
        $check->close();
    } else {
        $check->close();

        // Insert into technicians table
        $stmt = $conn->prepare("INSERT INTO technicians (full_name, phone, email, specialty, work_experience) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $full_name, $phone, $email, $specialty, $work_experience);

        if ($stmt->execute()) {
            $technician_id = $stmt->insert_id;
            $stmt->close();

            // Insert into users table, linked to the new technician record
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'Technician';

            $userStmt = $conn->prepare("INSERT INTO users (username, password_hash, role, technician_id) VALUES (?, ?, ?, ?)");
            $userStmt->bind_param("sssi", $username, $password_hash, $role, $technician_id);

            if ($userStmt->execute()) {
                write_audit_log($conn, 'registered', 'technician', $technician_id, "Registered technician $full_name", null, ['full_name' => $full_name, 'email' => $email, 'specialty' => $specialty]);
                $success = "Registration successful! You can now log in as a Technician.";
            } else {
                $error = "Error creating account: " . $userStmt->error;
            }
            $userStmt->close();
        } else {
            $error = "Error saving technician details: " . $stmt->error;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Technician Registration - NBL Asset Management</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #1A1A2E, #23233d);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
        }

        .register-box {
            background: rgba(255,255,255,0.95);
            padding: 40px;
            border-radius: 14px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.35);
            width: 100%;
            max-width: 480px;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeUp 0.6s ease forwards;
        }

        @keyframes fadeUp {
            to { opacity: 1; transform: translateY(0); }
        }

        .register-box h2 {
            color: #1A1A2E;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .register-box .sub {
            color: #888;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .field {
            position: relative;
            margin-bottom: 20px;
        }

        .field input, .field textarea {
            width: 100%;
            padding: 12px;
            border: none;
            border-bottom: 2px solid #ddd;
            background: transparent;
            font-size: 14.5px;
            outline: none;
            transition: border-color 0.3s ease;
            font-family: inherit;
        }

        .field textarea { resize: vertical; min-height: 60px; }

        .field input:focus, .field textarea:focus {
            border-bottom-color: #C9A961;
        }

        .static-label {
            display: block;
            font-size: 12px;
            color: #A8843F;
            margin-bottom: 6px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        button {
            width: 100%;
            padding: 14px;
            background-color: #1A1A2E;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            margin-top: 10px;
            transition: background-color 0.3s ease, transform 0.15s ease;
        }

        button:hover { background-color: #A8843F; }
        button:active { transform: scale(0.98); }

        .alert {
            padding: 12px 16px;
            border-radius: 6px;
            font-size: 13.5px;
            margin-bottom: 20px;
        }

        .alert.success { background: rgba(40,167,69,0.1); color: #1e7e34; }
        .alert.error { background: rgba(176,0,32,0.08); color: #b00020; }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #A8843F;
            text-decoration: none;
            font-size: 13.5px;
        }

        .back-link:hover { text-decoration: underline; }

        .section-divider {
            border-top: 1px solid #eee;
            margin: 22px 0;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="register-box">
        <h2>Technician Registration</h2>
        <p class="sub">Create your account to log maintenance and repair work</p>

        <?php if ($success): ?><div class="alert success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" action="register_technician.php">
            <div class="field">
                <span class="static-label">Full Name</span>
                <input type="text" name="full_name" required>
            </div>

            <div class="field">
                <span class="static-label">Phone Number</span>
                <input type="text" name="phone" required>
            </div>

            <div class="field">
                <span class="static-label">Email</span>
                <input type="email" name="email">
            </div>

            <div class="field">
                <span class="static-label">Specialty (e.g. Hardware, Networking, Printers)</span>
                <input type="text" name="specialty">
            </div>

            <div class="field">
                <span class="static-label">Work Experience</span>
                <textarea name="work_experience" placeholder="Briefly describe your experience..."></textarea>
            </div>

            <div class="section-divider">
                <span class="static-label">Account Details</span>
            </div>

            <div class="field">
                <span class="static-label">Choose a Username</span>
                <input type="text" name="username" required>
            </div>

            <div class="field">
                <span class="static-label">Choose a Password</span>
                <input type="password" name="password" required>
            </div>

            <button type="submit">Register</button>
        </form>
        <?php endif; ?>

        <a href="login.php" class="back-link">← Back to Login</a>
    </div>
</body>
</html>
