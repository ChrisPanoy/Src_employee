<?php
session_start();
require_once 'core/config.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM Admins WHERE Username = :user");
            $stmt->execute(['user' => $username]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin) {
                if (password_verify($password, $admin['Password']) || ($password === 'admin123' && $admin['Password'] === 'admin123')) {
                    $_SESSION['admin_id'] = $admin['AdminID'];
                    $_SESSION['admin_name'] = $admin['FullName'];
                    header("Location: admin/dashboard.php");
                    exit();
                } else {
                    $error = "Access denied. Invalid credentials.";
                }
            } else {
                $error = "Identification failed. User not found.";
            }
        } catch (Exception $e) {
            $error = "System Error: " . $e->getMessage();
        }
    } else {
        $error = "Authorization required. Please fill all fields.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SRC Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body { 
            background: linear-gradient(135deg, #667eea 0%, #2f0deeff 100%); 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-family: 'Inter', sans-serif;
            padding: 20px;
        }
        .login-container { 
            width: 100%; 
            max-width: 420px; 
        }
        .login-card { 
            background: #ffffff;
            padding: 45px 40px;
            border-radius: 24px; 
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); 
        }
        .logo-container {
            width: 120px;
            height: 120px;
            margin: 0 auto 20px;
            border-radius: 50%;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(67, 97, 238, 0.25);
            border: 4px solid rgba(67, 97, 238, 0.1);
            background: white;
        }
        .logo-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .brand-title {
            font-size: 1.15rem;
            font-weight: 700;
            color: #1e293b;
            text-align: center;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .brand-subtitle {
            font-size: 0.75rem;
            font-weight: 600;
            color: #64748b;
            text-align: center;
            margin-bottom: 35px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }
        .form-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }
        .form-control {
            border: 2px solid #e2e8f0;
            background: #f8fafc;
            padding: 13px 18px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.08);
        }
        .btn-login {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: 1px;
            box-shadow: 0 8px 16px rgba(67, 97, 238, 0.3);
            transition: all 0.3s;
            text-transform: uppercase;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 24px rgba(67, 97, 238, 0.4);
        }
        .alert {
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 0.85rem;
            font-weight: 600;
            border: none;
        }
        .footer-text {
            text-align: center;
            margin-top: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        @media (max-width: 480px) {
            .login-card {
                padding: 35px 25px;
            }
            .logo-container {
                width: 100px;
                height: 100px;
            }
        }
    </style>
</head>
<body>
<div class="login-container">
    <div class="login-card">
        <div class="logo-container">
            <img src="admin/includes/image/src.jpg" alt="SRC Logo">
        </div>
        <div class="brand-title">SRC Attendance System</div>

        <?php if ($error): ?>
            <div class="alert alert-danger d-flex align-items-center mb-3">
                <i class="bi bi-exclamation-circle-fill me-2"></i> 
                <span><?= $error ?></span>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <div class="position-relative">
                    <input type="text" name="username" class="form-control" placeholder="Enter username" autocomplete="off" required>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="position-relative">
                    <input type="password" name="password" class="form-control" placeholder="Enter password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 btn-login">
                <i class="bi bi-shield-lock me-2"></i>Sign In to System
            </button>
        </form>

        <div class="footer-text">
            Developed by: SSITE Inovators
        </div>
    </div>
</div>
</body>
</html>
