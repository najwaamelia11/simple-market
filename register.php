<?php
require_once 'config.php';
require_once 'database.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = Database::clean($_POST['username']);
    $email = Database::clean($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    
    // Validasi sederhana
    if (empty($username) || empty($email) || empty($password)) {
        $message = '<div class="alert alert-danger">Semua field harus diisi</div>';
    } elseif ($password !== $confirm) {
        $message = '<div class="alert alert-danger">Password tidak cocok</div>';
    } elseif (strlen($password) < 8) {
        $message = '<div class="alert alert-danger">Password minimal 8 karakter</div>';
    } else {
        // Cek username/email sudah ada
        $check = Database::query("SELECT id FROM users WHERE username = ? OR email = ?", [$username, $email]);
        if ($check->rowCount() > 0) {
            $message = '<div class="alert alert-danger">Username atau email sudah terdaftar</div>';
        } else {
            // OWASP A02: Hash password
            $hash = Database::hashPassword($password);
            
            Database::query(
                "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)",
                [$username, $email, $hash]
            );
            
            $message = '<div class="alert alert-success">Registrasi berhasil! Silakan login.</div>';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0">Register</h4>
                    </div>
                    <div class="card-body">
                        <?= $message ?>
                        <form method="POST">
                            <div class="mb-3">
                                <label>Username</label>
                                <input type="text" name="username" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label>Password (min. 8 karakter)</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label>Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                            
                            <button type="submit" class="btn btn-success w-100">Register</button>
                        </form>
                        
                        <hr>
                        <p class="text-center mb-0">
                            Sudah punya akun? <a href="login.php">Login disini</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>