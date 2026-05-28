<?php
session_start();
require_once 'config.php';

if (is_logged_in()) {
    header("Location: dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "Username dan Password harus diisi!";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['pasien_id'] = $user['pasien_id'];
            
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Username atau Password salah!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Antrean Puskesmas Terpadu</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="auth-container">
        <div class="auth-split-card animate-fade-in">
            <div class="auth-image"></div>
            <div class="auth-card">
                <div class="auth-logo">
                <i class="fa-solid fa-hospital-user"></i>
                <h2>Puskesmas Terpadu</h2>
                <p style="color: var(--text-light);">Silakan login untuk melanjutkan</p>
            </div>
            
            <?php if ($error): ?>
                <div style="background-color: #fee2e2; color: #dc2626; padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; text-align: center;">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control" required placeholder="Masukkan username">
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" required placeholder="Masukkan password">
                </div>
                <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1rem;">
                    <i class="fa-solid fa-right-to-bracket"></i> Login
                </button>
            </form>
            
            <div style="margin-top: 1.5rem; text-align: center; color: var(--text-light); font-size: 0.9rem;">
                Calon Pasien Baru? <a href="register.php" style="font-weight: 600; color: var(--primary-color);">Registrasi Online Di Sini</a>
            </div>
            
            <div style="margin-top: 1.5rem; text-align: center; color: var(--text-light); font-size: 0.82rem; border-top: 1px dashed var(--border-color); padding-top: 1rem;">
                <p>Default Staf Login:<br>
                Admin (admin/password) | Loket (loket/password) | Kasir (kasir/password)</p>
            </div>
            </div>
        </div>
    </div>
</body>
</html>
