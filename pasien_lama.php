<?php
require_once 'includes/header.php';
check_role(['admin', 'loket']);

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$pasien = null;

if ($search) {
    $stmt = $pdo->prepare("SELECT * FROM pasien WHERE no_rm = ? OR nik = ? OR nama LIKE ? LIMIT 10");
    $stmt->execute([$search, $search, "%$search%"]);
    $pasien_list = $stmt->fetchAll();
    if(count($pasien_list) == 1) {
        $pasien = $pasien_list[0];
    }
}

// Proses Ambil Antrean
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ambil_antrean'])) {
    $pasien_id = $_POST['pasien_id'];
    $poli_tujuan = $_POST['poli_tujuan'];
    $keluhan = trim($_POST['keluhan']);
    $tanggal_hari_ini = date('Y-m-d');
    
    // Cek apakah sudah ambil antrean hari ini di poli yang sama
    $stmt = $pdo->prepare("SELECT * FROM antrean WHERE pasien_id = ? AND tanggal = ? AND poli_tujuan = ? AND status != 'batal'");
    $stmt->execute([$pasien_id, $tanggal_hari_ini, $poli_tujuan]);
    
    if ($stmt->rowCount() > 0) {
        $_SESSION['error'] = "Pasien ini sudah memiliki antrean di $poli_tujuan hari ini!";
    } else {
        $no_antrean = generate_no_antrean($pdo, $poli_tujuan);
        
        $stmt = $pdo->prepare("INSERT INTO antrean (pasien_id, nomor_antrean, poli_tujuan, keluhan, tanggal) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$pasien_id, $no_antrean, $poli_tujuan, $keluhan, $tanggal_hari_ini]);
        
        $_SESSION['flash'] = "Berhasil mengambil antrean: $no_antrean untuk $poli_tujuan";
        header("Location: pasien_lama.php?search=" . urlencode($_GET['search']));
        exit();
    }
}
?>

<div class="card" style="margin-bottom: 2rem;">
    <h2>Pencarian Pasien Lama</h2>
    <p style="color: var(--text-light); margin-bottom: 1.5rem;">Cari pasien berdasarkan No. RM, NIK, atau Nama</p>
    
    <form method="GET" action="" style="display: flex; gap: 1rem;">
        <input type="text" name="search" class="form-control" style="flex: 1;" placeholder="Masukkan No. RM / NIK / Nama" value="<?= htmlspecialchars($search) ?>" required>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-search"></i> Cari</button>
    </form>
</div>

<?php if ($search && isset($pasien_list) && count($pasien_list) > 1): ?>
    <div class="card">
        <h3>Hasil Pencarian (Pilih Pasien)</h3>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No. RM</th>
                        <th>NIK</th>
                        <th>Nama</th>
                        <th>Tgl Lahir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($pasien_list as $p): ?>
                        <tr>
                            <td><?= $p['no_rm'] ?></td>
                            <td><?= $p['nik'] ?></td>
                            <td><?= htmlspecialchars($p['nama']) ?></td>
                            <td><?= date('d/m/Y', strtotime($p['tanggal_lahir'])) ?></td>
                            <td>
                                <a href="?search=<?= $p['no_rm'] ?>" class="btn btn-primary" style="padding: 0.25rem 0.75rem; font-size: 0.85rem;">Pilih</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php elseif ($search && $pasien): ?>
    <div class="grid-2">
        <div class="card">
            <h3>Profil Pasien</h3>
            <hr style="margin: 1rem 0; border-color: var(--border-color);">
            
            <table style="width: 100%; border-spacing: 0 0.5rem;">
                <tr><td style="color: var(--text-light); width: 40%;">No. RM</td><td><strong><?= $pasien['no_rm'] ?></strong></td></tr>
                <tr><td style="color: var(--text-light);">NIK</td><td><?= $pasien['nik'] ?></td></tr>
                <tr><td style="color: var(--text-light);">Nama Lengkap</td><td><?= htmlspecialchars($pasien['nama']) ?></td></tr>
                <tr><td style="color: var(--text-light);">Jenis Kelamin</td><td><?= $pasien['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
                <tr><td style="color: var(--text-light);">Tanggal Lahir</td><td><?= date('d M Y', strtotime($pasien['tanggal_lahir'])) ?></td></tr>
                <tr><td style="color: var(--text-light);">Alamat</td><td><?= htmlspecialchars($pasien['alamat']) ?></td></tr>
            </table>
            <div style="margin-top: 1rem;">
                <a href="cetak_kartu.php?id=<?= $pasien['id'] ?>" target="_blank" class="btn btn-primary btn-block" style="background-color: var(--secondary-color);"><i class="fa-solid fa-id-card"></i> Cetak Kartu Berobat</a>
            </div>
        </div>
        
        <div class="card">
            <h3>Ambil Antrean Baru</h3>
            <p style="color: var(--text-light); margin-bottom: 1.5rem;">Daftarkan antrean untuk kunjungan hari ini</p>
            
            <form method="POST" action="">
                <input type="hidden" name="pasien_id" value="<?= $pasien['id'] ?>">
                <div class="form-group">
                    <label class="form-label" for="poli_tujuan">Pilih Poli Tujuan</label>
                    <select id="poli_tujuan" name="poli_tujuan" class="form-control" required>
                        <option value="">-- Silakan Pilih --</option>
                        <option value="Umum">Poli Umum</option>
                        <option value="Gigi">Poli Gigi</option>
                        <option value="KIA">Poli KIA & KB</option>
                        <option value="Lansia">Poli Lansia</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="keluhan">Keluhan Medis</label>
                    <textarea id="keluhan" name="keluhan" class="form-control" rows="2" required placeholder="Tuliskan keluhan atau gejala pasien..."></textarea>
                </div>
                <button type="submit" name="ambil_antrean" class="btn btn-success btn-block" style="margin-top: 1rem;">
                    <i class="fa-solid fa-ticket"></i> Buat Nomor Antrean
                </button>
            </form>
        </div>
    </div>
<?php elseif ($search): ?>
    <div class="card" style="text-align: center; padding: 3rem;">
        <i class="fa-solid fa-user-xmark fa-3x" style="color: var(--text-light); margin-bottom: 1rem;"></i>
        <h3 style="color: var(--text-light);">Pasien tidak ditemukan</h3>
        <p>Silakan periksa kembali No RM / NIK yang dimasukkan, atau daftarkan sebagai pasien baru.</p>
        <a href="pasien_baru.php" class="btn btn-primary" style="margin-top: 1rem;">Daftar Pasien Baru</a>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>
