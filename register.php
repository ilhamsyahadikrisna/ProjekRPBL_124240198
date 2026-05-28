<?php
session_start();
require_once 'config.php';

if (is_logged_in()) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nik = trim($_POST['nik']);
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $no_telepon = trim($_POST['no_telepon']);
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $alamat = trim($_POST['alamat']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Validasi input
    if (strlen($nik) !== 16 || !ctype_digit($nik)) {
        $error = "NIK harus terdiri dari 16 digit angka!";
    } elseif (empty($username) || empty($password) || empty($nama) || empty($email)) {
        $error = "Semua field wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid!";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Cek apakah username sudah dipakai di users
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetchColumn() > 0) {
                throw new Exception("Username sudah terdaftar! Gunakan username lain.");
            }

            // 2. Cek apakah NIK sudah ada di tabel pasien
            $stmt = $pdo->prepare("SELECT * FROM pasien WHERE nik = ?");
            $stmt->execute([$nik]);
            $pasien = $stmt->fetch();

            if ($pasien) {
                // NIK sudah terdaftar offline, kita tautkan ke data pasien yang sudah ada
                $pasien_id = $pasien['id'];
                $no_rm = $pasien['no_rm'];
                
                // Cek apakah data pasien ini sudah punya akun di tabel users
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE pasien_id = ?");
                $stmt->execute([$pasien_id]);
                if ($stmt->fetchColumn() > 0) {
                    throw new Exception("Akun untuk NIK ini sudah terdaftar! Silakan login.");
                }
            } else {
                // Pasien baru, generate No RM dan simpan
                $no_rm = generate_no_rm($pdo);
                $stmt = $pdo->prepare("INSERT INTO pasien (no_rm, nik, nama, tanggal_lahir, jenis_kelamin, alamat, no_telepon) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$no_rm, $nik, $nama, $tanggal_lahir, $jenis_kelamin, $alamat, $no_telepon]);
                $pasien_id = $pdo->lastInsertId();
            }

            // 3. Simpan data user dengan role pasien
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role, nik, email, pasien_id) VALUES (?, ?, ?, 'pasien', ?, ?, ?)");
            $stmt->execute([$username, $hashed_password, $nama, $nik, $email, $pasien_id]);
            $user_id = $pdo->lastInsertId();

            $pdo->commit();

            // Auto login setelah registrasi
            $_SESSION['user_id'] = $user_id;
            $_SESSION['username'] = $username;
            $_SESSION['nama_lengkap'] = $nama;
            $_SESSION['role'] = 'pasien';
            $_SESSION['pasien_id'] = $pasien_id;
            $_SESSION['flash'] = "Registrasi Berhasil! Selamat datang di Portal Layanan Puskesmas Terpadu. No RM Anda: $no_rm";

            header("Location: dashboard.php");
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Pasien - Puskesmas Terpadu</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
    <style>
        .auth-split-card {
            max-width: 1000px;
        }
        .form-section-title {
            font-size: 0.95rem;
            color: var(--primary-color);
            font-weight: 600;
            border-bottom: 2px solid #f0fdfa;
            padding-bottom: 0.25rem;
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>
    <div class="auth-container" style="padding: 2rem 1rem;">
        <div class="auth-split-card animate-fade-in" style="flex-direction: column;">
            <div class="auth-card" style="padding: 2.5rem 2rem;">
                <div class="auth-logo" style="margin-bottom: 1.5rem;">
                    <i class="fa-solid fa-user-plus"></i>
                    <h2>Registrasi Akun Pasien Online</h2>
                    <p style="color: var(--text-light);">Silakan buat akun untuk mendapatkan pelayanan online secara cepat</p>
                </div>
                
                <?php if ($error): ?>
                    <div style="background-color: #fee2e2; color: #dc2626; padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; text-align: center; border: 1px solid #fecaca;">
                        <i class="fa-solid fa-circle-exclamation"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <!-- Data Identitas Diri -->
                    <div class="form-section-title"><i class="fa-solid fa-address-card"></i> Informasi Identitas Diri</div>
                    <div class="grid-2">
                        <div class="form-group">
                            <label class="form-label" for="nik">NIK (16 Digit KTP)</label>
                            <input type="text" id="nik" name="nik" class="form-control" required minlength="16" maxlength="16" pattern="\d{16}" placeholder="Masukkan NIK 16 digit" value="<?= isset($_POST['nik']) ? htmlspecialchars($_POST['nik']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="nama">Nama Lengkap</label>
                            <input type="text" id="nama" name="nama" class="form-control" required placeholder="Masukkan Nama Lengkap" value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '' ?>">
                        </div>
                    </div>
                    
                    <div class="grid-3">
                        <div class="form-group">
                            <label class="form-label" for="tanggal_lahir">Tanggal Lahir</label>
                            <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" required max="<?= date('Y-m-d') ?>" value="<?= isset($_POST['tanggal_lahir']) ? htmlspecialchars($_POST['tanggal_lahir']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="jenis_kelamin">Jenis Kelamin</label>
                            <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                                <option value="">Pilih</option>
                                <option value="L" <?= (isset($_POST['jenis_kelamin']) && $_POST['jenis_kelamin'] == 'L') ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="P" <?= (isset($_POST['jenis_kelamin']) && $_POST['jenis_kelamin'] == 'P') ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="no_telepon">No. Telepon / HP</label>
                            <input type="text" id="no_telepon" name="no_telepon" class="form-control" required placeholder="Contoh: 08123456789" value="<?= isset($_POST['no_telepon']) ? htmlspecialchars($_POST['no_telepon']) : '' ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="alamat">Alamat Lengkap</label>
                        <textarea id="alamat" name="alamat" class="form-control" rows="2" required placeholder="Nama Jalan, Blok, RT/RW, Desa/Kelurahan, Kecamatan"><?= isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : '' ?></textarea>
                    </div>

                    <!-- Kredensial Akun -->
                    <div class="form-section-title" style="margin-top: 1.5rem;"><i class="fa-solid fa-lock"></i> Kredensial Akun Portal</div>
                    <div class="grid-3">
                        <div class="form-group">
                            <label class="form-label" for="email">Alamat Email</label>
                            <input type="email" id="email" name="email" class="form-control" required placeholder="nama@email.com" value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="username">Username</label>
                            <input type="text" id="username" name="username" class="form-control" required placeholder="Pilih Username unik" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="password">Password</label>
                            <input type="password" id="password" name="password" class="form-control" required placeholder="Pilih password kuat">
                        </div>
                    </div>

                    <div style="margin-top: 2rem;">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fa-solid fa-user-check"></i> Daftar & Masuk ke Portal
                        </button>
                    </div>
                </form>

                <div style="margin-top: 1.5rem; text-align: center; color: var(--text-light); font-size: 0.9rem;">
                    Sudah memiliki akun? <a href="login.php" style="font-weight: 600; color: var(--primary-color);">Masuk di Sini</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
