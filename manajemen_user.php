<?php
require_once 'includes/header.php';
check_role('admin');

// Proses Tambah User
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_user'])) {
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $role = $_POST['role'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $password, $nama_lengkap, $role]);
        $_SESSION['flash'] = "User berhasil ditambahkan!";
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            $_SESSION['error'] = "Username sudah digunakan!";
        } else {
            $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
    header("Location: manajemen_user.php");
    exit();
}

// Proses Hapus User
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    if ($id != $_SESSION['user_id']) { // Cegah hapus diri sendiri
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash'] = "User berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Tidak dapat menghapus akun Anda sendiri!";
    }
    header("Location: manajemen_user.php");
    exit();
}

// Proses Reset Password
if (isset($_GET['reset_password'])) {
    $id = $_GET['reset_password'];
    $default_password = password_hash('password', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
    $stmt->execute([$default_password, $id]);
    $_SESSION['flash'] = "Password berhasil di-reset menjadi 'password'!";
    header("Location: manajemen_user.php");
    exit();
}

$stmt = $pdo->query("SELECT * FROM users ORDER BY role ASC, id DESC");
$users = $stmt->fetchAll();
?>

<div class="grid-2">
    <!-- Form Tambah User -->
    <div class="card">
        <h2>Tambah User Baru</h2>
        <p style="color: var(--text-light); margin-bottom: 1.5rem;">Tambahkan staf puskesmas yang berhak mengakses sistem.</p>
        
        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label" for="nama_lengkap">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" class="form-control" required placeholder="Nama Lengkap Staf">
            </div>
            
            <div class="form-group">
                <label class="form-label" for="role">Hak Akses (Role)</label>
                <select name="role" class="form-control" required>
                    <option value="">Pilih Role</option>
                    <option value="loket">Petugas Loket (Pendaftaran)</option>
                    <option value="poli">Dokter / Perawat Poli</option>
                    <option value="kasir">Petugas Kasir</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" name="username" class="form-control" required placeholder="Username unik">
                </div>
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" name="password" class="form-control" required placeholder="Minimal 6 karakter">
                </div>
            </div>
            
            <button type="submit" name="tambah_user" class="btn btn-primary" style="margin-top: 1rem;">
                <i class="fa-solid fa-user-plus"></i> Simpan User
            </button>
        </form>
    </div>
    
    <!-- Daftar User -->
    <div class="card">
        <h2>Daftar Pengguna Sistem</h2>
        <div class="table-responsive" style="margin-top: 1.5rem;">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars($u['nama_lengkap']) ?></td>
                            <td><?= htmlspecialchars($u['username']) ?></td>
                            <td>
                                <?php
                                    $badge = 'badge-primary';
                                    if ($u['role'] == 'admin') $badge = 'badge-danger';
                                    if ($u['role'] == 'kasir') $badge = 'badge-success';
                                    if ($u['role'] == 'poli') $badge = 'badge-warning';
                                ?>
                                <span class="badge <?= $badge ?>"><?= strtoupper($u['role']) ?></span>
                            </td>
                            <td>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                    <a href="?reset_password=<?= $u['id'] ?>" class="btn btn-warning" style="padding: 0.25rem 0.5rem; font-size: 0.85rem;" onclick="return confirm('Yakin ingin mereset password user ini menjadi \'password\'?')">
                                        <i class="fa-solid fa-key"></i>
                                    </a>
                                    <a href="?hapus=<?= $u['id'] ?>" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.85rem;" onclick="return confirm('Yakin ingin menghapus user ini?')">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                <?php else: ?>
                                    <span style="color: var(--text-light); font-size: 0.85rem;">(Anda)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
