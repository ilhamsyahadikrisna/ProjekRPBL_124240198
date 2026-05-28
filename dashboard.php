<?php
require_once 'includes/header.php';

$today = date('Y-m-d');

// DUA VIEW BERBEDA BERDASARKAN ROLE PASIEN VS STAF
if ($_SESSION['role'] === 'pasien') {
    // Pastikan pasien_id di-load ke session jika belum ada
    if (!isset($_SESSION['pasien_id']) || empty($_SESSION['pasien_id'])) {
        $stmt = $pdo->prepare("SELECT pasien_id FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $_SESSION['pasien_id'] = $stmt->fetchColumn();
    }
    
    $pasien_id = $_SESSION['pasien_id'];
    
    if (empty($pasien_id)) {
        die("<div class='card' style='max-width: 600px; margin: 2rem auto; text-align: center; padding: 3rem;'>
                <i class='fa-solid fa-triangle-exclamation fa-3x' style='color: #eab308; margin-bottom: 1rem;'></i>
                <h3>Akun Pasien Belum Terhubung</h3>
                <p>Akun pasien Anda tidak terhubung dengan Rekam Medis (pasien_id kosong). Hubungi loket pendaftaran untuk mengaitkannya.</p>
                <a href='logout.php' class='btn btn-danger' style='margin-top: 1.5rem;'>Logout</a>
             </div>");
    }
    
    // 1. Dapatkan Profil Pasien
    $stmt = $pdo->prepare("SELECT * FROM pasien WHERE id = ?");
    $stmt->execute([$pasien_id]);
    $pasien_info = $stmt->fetch();
    
    if (!$pasien_info) {
        die("<div class='card' style='max-width: 600px; margin: 2rem auto; text-align: center; padding: 3rem;'>
                <i class='fa-solid fa-triangle-exclamation fa-3x' style='color: #eab308; margin-bottom: 1rem;'></i>
                <h3>Data Rekam Medis Tidak Ditemukan</h3>
                <p>Data rekam medis Anda tidak ditemukan di sistem (pasien_id tidak valid). Silakan hubungi loket pendaftaran.</p>
                <a href='logout.php' class='btn btn-danger' style='margin-top: 1.5rem;'>Logout</a>
             </div>");
    }
    
    // 2. Ambil Antrean Online
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ambil_antrean_online'])) {
        $poli_tujuan = $_POST['poli_tujuan'];
        $tanggal_kunjungan = $_POST['tanggal_kunjungan'] ?: $today;
        $keluhan = trim($_POST['keluhan']);
        
        // Cek apakah sudah ambil antrean pada tanggal tersebut di poli yang sama
        $stmt = $pdo->prepare("SELECT * FROM antrean WHERE pasien_id = ? AND tanggal = ? AND poli_tujuan = ? AND status != 'batal'");
        $stmt->execute([$pasien_id, $tanggal_kunjungan, $poli_tujuan]);
        
        if ($stmt->rowCount() > 0) {
            $existing_q = $stmt->fetch();
            $_SESSION['error'] = "Anda sudah memiliki antrean di Poli $poli_tujuan untuk tanggal " . date('d-m-Y', strtotime($tanggal_kunjungan)) . " (No: {$existing_q['nomor_antrean']})!";
        } else {
            // Generate nomor antrean berdasarkan tanggal kunjungan terpilih
            $no_antrean = generate_no_antrean($pdo, $poli_tujuan, $tanggal_kunjungan);
            
            $stmt = $pdo->prepare("INSERT INTO antrean (pasien_id, nomor_antrean, poli_tujuan, keluhan, tanggal) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$pasien_id, $no_antrean, $poli_tujuan, $keluhan, $tanggal_kunjungan]);
            
            $_SESSION['flash'] = "Antrean online berhasil diambil untuk tanggal " . date('d-m-Y', strtotime($tanggal_kunjungan)) . "! No Antrean Anda: $no_antrean";
            header("Location: dashboard.php");
            exit();
        }
    }
    
    // 3. Dapatkan Antrean Aktif Mulai Hari Ini ke Depan
    $stmt = $pdo->prepare("SELECT * FROM antrean WHERE pasien_id = ? AND tanggal >= ? AND status != 'batal' AND status != 'selesai' ORDER BY tanggal ASC, id DESC LIMIT 1");
    $stmt->execute([$pasien_id, $today]);
    $active_queue = $stmt->fetch();
    
    $in_front_count = 0;
    if ($active_queue) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM antrean WHERE poli_tujuan = ? AND tanggal = ? AND status = 'menunggu' AND id < ?");
        $stmt->execute([$active_queue['poli_tujuan'], $active_queue['tanggal'], $active_queue['id']]);
        $in_front_count = $stmt->fetch()['total'];
    }
    
    // 4. Dapatkan Riwayat Kunjungan
    $stmt = $pdo->prepare("
        SELECT a.*, pb.total_biaya, pb.status_bayar 
        FROM antrean a 
        LEFT JOIN pembayaran pb ON pb.antrean_id = a.id 
        WHERE a.pasien_id = ? 
        ORDER BY a.tanggal DESC, a.id DESC LIMIT 5
    ");
    $stmt->execute([$pasien_id]);
    $history_antrean = $stmt->fetchAll();

    // 5. Edit Profil Pasien
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_profil'])) {
        $nama_baru = trim($_POST['nama']);
        $telepon_baru = trim($_POST['no_telepon']);
        $alamat_baru = trim($_POST['alamat']);
        
        if (empty($nama_baru) || empty($alamat_baru)) {
            $_SESSION['error'] = "Nama dan Alamat tidak boleh kosong!";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Update tabel pasien
                $stmt = $pdo->prepare("UPDATE pasien SET nama = ?, no_telepon = ?, alamat = ? WHERE id = ?");
                $stmt->execute([$nama_baru, $telepon_baru, $alamat_baru, $pasien_id]);
                
                // Update tabel users
                $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ? WHERE pasien_id = ?");
                $stmt->execute([$nama_baru, $pasien_id]);
                
                $pdo->commit();
                
                // Update session
                $_SESSION['nama_lengkap'] = $nama_baru;
                $_SESSION['flash'] = "Profil berhasil diperbarui!";
                header("Location: dashboard.php");
                exit();
            } catch (Exception $e) {
                $pdo->rollBack();
                $_SESSION['error'] = "Gagal memperbarui profil: " . $e->getMessage();
            }
        }
    }
    ?>

    <div class="dashboard-banner" style="background: linear-gradient(135deg, var(--primary-color) 0%, #064e3b 100%); border-radius: var(--radius-lg); padding: 3rem 2rem; margin-bottom: 2rem; position: relative; overflow: hidden; box-shadow: var(--shadow-md);">
        <div style="position: relative; z-index: 2; color: white;">
            <span class="badge" style="background: rgba(255,255,255,0.2); color: white; margin-bottom: 0.5rem;"><i class="fa-solid fa-sparkles"></i> Portal Pasien Online</span>
            <h2 style="font-size: 2.5rem; margin-bottom: 0.5rem; color: white; font-weight: 800;">Halo, <?= htmlspecialchars($pasien_info['nama']) ?>!</h2>
            <p style="font-size: 1.1rem; opacity: 0.9; margin: 0;">Nomor Rekam Medis Anda: <strong><?= $pasien_info['no_rm'] ?></strong></p>
        </div>
    </div>

    <div class="grid-2">
        <!-- Kolom Kiri: Antrean Aktif / Form Ambil Antrean -->
        <div>
            <?php if ($active_queue): ?>
                <div class="card" style="border: 2px solid var(--primary-color); background-color: #f0fdfa;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                        <h3 style="color: var(--primary-color);"><i class="fa-solid fa-ticket-simple"></i> Antrean Aktif Anda</h3>
                        <span class="badge badge-primary" style="font-size: 0.9rem; padding: 0.4rem 0.8rem;"><?= strtoupper($active_queue['status']) ?></span>
                    </div>
                    
                    <div style="text-align: center; padding: 1rem 0;">
                        <span style="color: var(--text-light); font-size: 0.95rem; font-weight: 500;">NOMOR ANTREAN ANDA</span>
                        <h1 style="font-size: 5rem; font-weight: 800; color: var(--primary-color); line-height: 1; margin: 0.5rem 0;"><?= $active_queue['nomor_antrean'] ?></h1>
                        <p style="font-size: 1.2rem; font-weight: 600; margin-bottom: 0.25rem;">Poli Tujuan: Poli <?= $active_queue['poli_tujuan'] ?></p>
                        <p style="font-size: 0.95rem; color: var(--text-light); margin-bottom: 1.25rem;">Tanggal Kunjungan: <strong><?= date('d-m-Y', strtotime($active_queue['tanggal'])) ?></strong></p>
                        
                        <a href="cetak_antrean.php?id=<?= $active_queue['id'] ?>" target="_blank" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.65rem 1.5rem; font-size: 0.95rem; border-radius: var(--radius-md); box-shadow: var(--shadow-sm);">
                            <i class="fa-solid fa-print"></i> Cetak Nomor Antrean (Struk Fis)
                        </a>
                    </div>

                    <hr style="border: none; border-top: 1px solid var(--border-color); margin: 1.5rem 0;">

                    <!-- Estimasi Antrean di Depan -->
                    <div style="display: flex; align-items: center; gap: 1rem; background: white; padding: 1rem; border-radius: var(--radius-md); border: 1px solid var(--border-color);">
                        <div style="width: 50px; height: 50px; background-color: #e0f2fe; color: #0284c7; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem;">
                            <i class="fa-solid fa-users-viewfinder"></i>
                        </div>
                        <div>
                            <?php if ($active_queue['status'] == 'menunggu'): ?>
                                <h4 style="margin: 0; font-size: 1.1rem; color: var(--text-dark);"><?= $in_front_count ?> Orang</h4>
                                <p style="margin: 0; font-size: 0.85rem; color: var(--text-light);">Menunggu di depan Anda saat ini</p>
                            <?php elseif ($active_queue['status'] == 'dipanggil'): ?>
                                <h4 style="margin: 0; font-size: 1.1rem; color: #d97706; animation: flash 1.5s infinite;"><i class="fa-solid fa-volume-high"></i> SEDANG DIPANGGIL!</h4>
                                <p style="margin: 0; font-size: 0.85rem; color: var(--text-light);">Silakan segera masuk ke ruangan Poli</p>
                            <?php else: ?>
                                <h4 style="margin: 0; font-size: 1.1rem; color: var(--success);"><i class="fa-solid fa-stethoscope"></i> SEDANG DIPERIKSA</h4>
                                <p style="margin: 0; font-size: 0.85rem; color: var(--text-light);">Proses pemeriksaan medis sedang berlangsung</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <h3><i class="fa-solid fa-calendar-plus"></i> Ambil Antrean Baru</h3>
                    <p style="color: var(--text-light); margin-bottom: 1.5rem;">Daftarkan kunjungan poliklinik secara online dengan mudah.</p>
                    
                    <form method="POST" action="">
                        <div class="form-group">
                            <label class="form-label" for="poli_tujuan">Pilih Poliklinik Tujuan</label>
                            <select id="poli_tujuan" name="poli_tujuan" class="form-control" required style="font-size: 1.05rem; padding: 0.85rem 1rem;">
                                <option value="">-- Pilih Poliklinik --</option>
                                <option value="Umum">Poli Umum</option>
                                <option value="Gigi">Poli Gigi</option>
                                <option value="KIA">Poli KIA & KB</option>
                                <option value="Lansia">Poli Lansia</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="tanggal_kunjungan">Tanggal Kunjungan</label>
                            <input type="date" id="tanggal_kunjungan" name="tanggal_kunjungan" class="form-control" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" style="font-size: 1.05rem; padding: 0.85rem 1rem;">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label" for="keluhan">Deskripsi Keluhan</label>
                            <textarea id="keluhan" name="keluhan" class="form-control" rows="3" required placeholder="Jelaskan secara singkat keluhan kesehatan Anda..." style="font-size: 1rem; padding: 0.85rem 1rem;"></textarea>
                        </div>
                        
                        <button type="submit" name="ambil_antrean_online" class="btn btn-primary btn-block" style="padding: 1rem; font-size: 1.1rem; margin-top: 1rem;">
                            <i class="fa-solid fa-ticket"></i> Ambil Antrean Sekarang
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Kartu Berobat Digital -->
            <div class="card" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: white; border: none; overflow: hidden; position: relative;">
                <div style="position: absolute; right: -50px; bottom: -50px; font-size: 12rem; opacity: 0.05; color: white;">
                    <i class="fa-solid fa-id-card"></i>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 1.5rem;">
                    <div>
                        <h4 style="color: white; margin: 0; font-size: 1.1rem;">KARTU DIGITAL PASIEN</h4>
                        <span style="font-size: 0.75rem; color: #94a3b8; letter-spacing: 1px;">PUSKESMAS TERPADU</span>
                    </div>
                    <i class="fa-solid fa-hospital-user fa-2x" style="color: var(--primary-color);"></i>
                </div>
                
                <h3 style="color: white; font-size: 1.5rem; font-weight: 700; margin-bottom: 0.25rem;"><?= strtoupper(htmlspecialchars($pasien_info['nama'])) ?></h3>
                <p style="font-family: monospace; font-size: 1.25rem; color: #38bdf8; font-weight: bold; margin-bottom: 1.5rem;"><?= $pasien_info['no_rm'] ?></p>
                
                <div style="display: flex; justify-content: space-between; align-items: flex-end; font-size: 0.85rem; color: #94a3b8;">
                    <div>
                        <p style="margin: 0;">NIK: <?= $pasien_info['nik'] ?></p>
                        <p style="margin: 0;">Lahir: <?= date('d/m/Y', strtotime($pasien_info['tanggal_lahir'])) ?></p>
                    </div>
                    <a href="cetak_kartu.php?id=<?= $pasien_id ?>" target="_blank" class="btn btn-primary" style="padding: 0.4rem 1rem; font-size: 0.8rem; background-color: var(--primary-color); border: none;">
                        <i class="fa-solid fa-print"></i> Cetak Kartu
                    </a>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Profil Pasien & Riwayat Kunjungan -->
        <div>
            <!-- Detail Profil -->
            <div class="card">
                <h3><i class="fa-solid fa-user-gear"></i> Informasi Akun & Profil</h3>
                <hr style="margin: 1rem 0; border-color: var(--border-color);">
                <table style="width: 100%; border-spacing: 0 0.75rem; font-size: 0.95rem;">
                    <tr><td style="color: var(--text-light); width: 35%;">NIK</td><td><strong><?= $pasien_info['nik'] ?></strong></td></tr>
                    <tr><td style="color: var(--text-light);">Jenis Kelamin</td><td><?= $pasien_info['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
                    <tr><td style="color: var(--text-light);">No. Telepon</td><td><?= htmlspecialchars($pasien_info['no_telepon'] ?: '-') ?></td></tr>
                    <tr><td style="color: var(--text-light);">Alamat</td><td><?= htmlspecialchars($pasien_info['alamat']) ?></td></tr>
                </table>
                
                <button onclick="toggleEditProfil()" class="btn btn-secondary btn-block" style="margin-top: 1rem; padding: 0.6rem; font-size: 0.9rem; background-color: #f1f5f9; color: var(--text-dark); border: 1px solid #cbd5e1; border-radius: var(--radius-md); font-weight: 600;">
                    <i class="fa-solid fa-user-pen"></i> Edit Profil Anda
                </button>
                
                <div id="edit-profil-form" style="display: none; margin-top: 1.25rem; border-top: 1px dashed var(--border-color); padding-top: 1.25rem;">
                    <h4 style="margin-bottom: 1rem; color: var(--primary-color);"><i class="fa-solid fa-user-pen"></i> Edit Profil</h4>
                    <form method="POST" action="">
                        <div class="form-group" style="margin-bottom: 0.75rem;">
                            <label class="form-label" for="edit_nama" style="font-size: 0.85rem;">Nama Lengkap</label>
                            <input type="text" id="edit_nama" name="nama" class="form-control" style="padding: 0.5rem; font-size: 0.9rem;" value="<?= htmlspecialchars($pasien_info['nama']) ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0.75rem;">
                            <label class="form-label" for="edit_no_telepon" style="font-size: 0.85rem;">No. Telepon</label>
                            <input type="text" id="edit_no_telepon" name="no_telepon" class="form-control" style="padding: 0.5rem; font-size: 0.9rem;" value="<?= htmlspecialchars($pasien_info['no_telepon']) ?>">
                        </div>
                        <div class="form-group" style="margin-bottom: 1rem;">
                            <label class="form-label" for="edit_alamat" style="font-size: 0.85rem;">Alamat</label>
                            <textarea id="edit_alamat" name="alamat" class="form-control" rows="2" style="padding: 0.5rem; font-size: 0.9rem;" required><?= htmlspecialchars($pasien_info['alamat']) ?></textarea>
                        </div>
                        <div style="display: flex; gap: 0.5rem;">
                            <button type="button" onclick="toggleEditProfil()" class="btn" style="flex: 1; padding: 0.5rem; font-size: 0.85rem; background: #e2e8f0; color: var(--text-dark); border-radius: var(--radius-sm);">Batal</button>
                            <button type="submit" name="edit_profil" class="btn btn-primary" style="flex: 2; padding: 0.5rem; font-size: 0.85rem; border-radius: var(--radius-sm);"><i class="fa-solid fa-save"></i> Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
            
            <script>
            function toggleEditProfil() {
                var form = document.getElementById('edit-profil-form');
                if (form.style.display === 'none' || form.style.display === '') {
                    form.style.display = 'block';
                } else {
                    form.style.display = 'none';
                }
            }
            </script>

            <!-- Riwayat Kunjungan -->
            <div class="card">
                <h3><i class="fa-solid fa-history"></i> Riwayat 5 Kunjungan Terakhir</h3>
                <div class="table-responsive" style="margin-top: 1rem;">
                    <table class="table" style="font-size: 0.9rem;">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Poli</th>
                                <th>Antrean</th>
                                <th>Biaya & Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($history_antrean) > 0): ?>
                                <?php foreach ($history_antrean as $h): ?>
                                    <tr>
                                        <td><?= date('d/m/Y', strtotime($h['tanggal'])) ?></td>
                                        <td><strong><?= strtoupper($h['poli_tujuan']) ?></strong></td>
                                        <td><?= $h['nomor_antrean'] ?></td>
                                        <td>
                                            <?php if ($h['total_biaya'] !== null): ?>
                                                <?php if ($h['status_bayar'] == 'lunas'): ?>
                                                    <span class="badge badge-success">Lunas</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Rp<?= number_format($h['total_biaya'], 0, ',', '.') ?> (Belum Bayar)</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge badge-primary">Pemeriksaan</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" style="text-align: center; color: var(--text-light); padding: 1.5rem 0;">Belum ada riwayat kunjungan.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        @keyframes flash {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }
    </style>

<?php 
    require_once 'includes/footer.php';
    exit();
}

// ==========================================
// VIEW UNTUK STAF PUSKESMAS (LOKET/POLI/KASIR/ADMIN)
// ==========================================
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM antrean WHERE tanggal = ?");
$stmt->execute([$today]);
$total_antrean_hari_ini = $stmt->fetch()['total'];

// Get waiting patients
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM antrean WHERE tanggal = ? AND status = 'menunggu'");
$stmt->execute([$today]);
$total_menunggu = $stmt->fetch()['total'];

// Get completed patients
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM antrean WHERE tanggal = ? AND status = 'selesai'");
$stmt->execute([$today]);
$total_selesai = $stmt->fetch()['total'];

// Get total registered patients overall
$stmt = $pdo->query("SELECT COUNT(*) as total FROM pasien");
$total_pasien = $stmt->fetch()['total'];

// Get recent patients
$stmt = $pdo->prepare("
    SELECT a.*, p.nama, p.no_rm 
    FROM antrean a 
    JOIN pasien p ON a.pasien_id = p.id 
    WHERE a.tanggal = ? 
    ORDER BY a.id DESC LIMIT 5
");
$stmt->execute([$today]);
$recent_antrean = $stmt->fetchAll();
?>

<div class="dashboard-banner" style="background: url('assets/images/dashboard_banner.png') center/cover no-repeat; border-radius: var(--radius-lg); padding: 3rem 2rem; margin-bottom: 2rem; position: relative; overflow: hidden; box-shadow: var(--shadow-md);">
    <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(to right, rgba(15, 118, 110, 0.8), rgba(15, 118, 110, 0.4)); z-index: 1;"></div>
    <div style="position: relative; z-index: 2; color: white;">
        <h2 style="font-size: 2.5rem; margin-bottom: 0.5rem; color: white;">Selamat Datang, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?>!</h2>
        <p style="font-size: 1.1rem; opacity: 0.9;">Pantau antrean dan pelayanan puskesmas secara real-time. (<?= date('d M Y') ?>)</p>
    </div>
</div>

<div class="grid-3">
    <div class="card stat-card">
        <div class="stat-icon primary">
            <i class="fa-solid fa-users"></i>
        </div>
        <div class="stat-details">
            <h3><?= $total_antrean_hari_ini ?></h3>
            <p>Total Antrean</p>
        </div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-icon warning">
            <i class="fa-solid fa-hourglass-half"></i>
        </div>
        <div class="stat-details">
            <h3><?= $total_menunggu ?></h3>
            <p>Menunggu</p>
        </div>
    </div>
    
    <div class="card stat-card">
        <div class="stat-icon success">
            <i class="fa-solid fa-check-circle"></i>
        </div>
        <div class="stat-details">
            <h3><?= $total_selesai ?></h3>
            <p>Selesai Dilayani</p>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-top: 1.5rem;">
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <h3>Antrean Terbaru</h3>
            <a href="manajemen_antrean.php" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.85rem;">Lihat Semua</a>
        </div>
        
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>No. Antrean</th>
                        <th>Nama Pasien</th>
                        <th>Poli</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recent_antrean) > 0): ?>
                        <?php foreach ($recent_antrean as $row): ?>
                            <tr>
                                <td><strong><?= $row['nomor_antrean'] ?></strong></td>
                                <td><?= htmlspecialchars($row['nama']) ?></td>
                                <td><?= strtoupper($row['poli_tujuan']) ?></td>
                                <td>
                                    <?php 
                                    $badge_class = 'badge-warning';
                                    if ($row['status'] == 'dipanggil' || $row['status'] == 'diperiksa') $badge_class = 'badge-primary';
                                    if ($row['status'] == 'selesai') $badge_class = 'badge-success';
                                    ?>
                                    <span class="badge <?= $badge_class ?>"><?= ucfirst($row['status']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align: center; color: var(--text-light);">Belum ada antrean hari ini</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <div class="card">
        <h3>Statistik Total</h3>
        <p style="color: var(--text-light); margin-bottom: 1.5rem;">Data kumulatif puskesmas</p>
        
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 1rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); margin-bottom: 1rem;">
            <div style="display: flex; align-items: center; gap: 1rem;">
                <div style="width: 40px; height: 40px; background-color: #f1f5f9; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--secondary-color);">
                    <i class="fa-solid fa-address-card"></i>
                </div>
                <div>
                    <h4 style="margin: 0; font-size: 1.1rem;"><?= $total_pasien ?></h4>
                    <span style="font-size: 0.85rem; color: var(--text-light);">Total Pasien Terdaftar</span>
                </div>
            </div>
            <a href="pasien_lama.php" style="font-size: 0.85rem;">Lihat <i class="fa-solid fa-arrow-right"></i></a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
