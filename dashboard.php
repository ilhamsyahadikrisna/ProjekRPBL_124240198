<?php
require_once 'includes/header.php';

$today = date('Y-m-d');

// Get total patients today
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
