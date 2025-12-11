<?php
require_once 'config.php';
require_once 'database.php';

// Generate CSRF token jika belum ada
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Jika sudah login, redirect
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // OWASP A01: CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Token keamanan tidak valid";
    } else {
        $username = Database::clean($_POST['username']);
        $password = $_POST['password'];
        
        // OWASP A07: Rate Limiting sederhana
        if (!isset($_SESSION['login_attempts'])) {
            $_SESSION['login_attempts'] = 0;
        }
        
        if ($_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            $error = "Terlalu banyak percobaan. Coba lagi nanti.";
        } else {
            // OWASP A03: Prepared statement
            $stmt = Database::query("SELECT * FROM users WHERE username = ?", [$username]);
            $user = $stmt->fetch();
            
            if ($user && Database::verifyPassword($password, $user['password_hash'])) {
                // Login sukses
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['login_attempts'] = 0;
                
                // Regenerate session ID (OWASP A01)
                session_regenerate_id(true);
                
                header('Location: ' . ($user['role'] == 'admin' ? 'admin.php' : 'index.php'));
                exit();
            } else {
                $error = "Username atau password salah";
                $_SESSION['login_attempts']++;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - <?= SITE_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Login</h4>
                    </div>
                    <div class="card-body">
                        <?php if($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            
                            <div class="mb-3">
                                <label>Username</label>
                                <input type="text" name="username" class="form-control" required>
                            </div>
                            
                            <div class="mb-3">
                                <label>Password</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">Login</button>
                        </form>
                        
                        <hr>
                        <p class="text-center mb-0">
                            Belum punya akun? <a href="register.php">Daftar disini</a>
                        </p>
                    </div>
                </div>
                
                <div class="text-center mt-3 text-muted small">
                    <div>Security Features:</div>
                    <div>✅ CSRF Protection</div>
                    <div>✅ Rate Limiting</div>
                    <div>✅ Password Hashing</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>