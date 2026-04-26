<?php
require_once 'includes/header.php';
check_role('admin');

$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');

// Query Laporan Kunjungan per Poli
$stmt = $pdo->prepare("
    SELECT poli_tujuan, COUNT(*) as total 
    FROM antrean 
    WHERE DATE_FORMAT(tanggal, '%Y-%m') = ? AND status != 'batal'
    GROUP BY poli_tujuan
");
$stmt->execute([$filter_bulan]);
$kunjungan_poli = $stmt->fetchAll();

// Query Laporan Pendapatan
$stmt = $pdo->prepare("
    SELECT SUM(total_biaya) as total_pendapatan, COUNT(*) as total_transaksi
    FROM pembayaran 
    WHERE DATE_FORMAT(tanggal_bayar, '%Y-%m') = ? AND status_bayar = 'lunas'
");
$stmt->execute([$filter_bulan]);
$pendapatan = $stmt->fetch();

// Query Detail Kunjungan (Limit 50)
$stmt = $pdo->prepare("
    SELECT a.tanggal, a.nomor_antrean, p.nama, p.no_rm, a.poli_tujuan, pb.status_bayar 
    FROM antrean a
    JOIN pasien p ON a.pasien_id = p.id
    LEFT JOIN pembayaran pb ON pb.antrean_id = a.id
    WHERE DATE_FORMAT(a.tanggal, '%Y-%m') = ?
    ORDER BY a.tanggal DESC, a.id DESC LIMIT 50
");
$stmt->execute([$filter_bulan]);
$detail_kunjungan = $stmt->fetchAll();
?>

<div class="card" style="margin-bottom: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Laporan Bulanan</h2>
        <form method="GET" style="display: flex; gap: 1rem;">
            <input type="month" name="bulan" class="form-control" value="<?= $filter_bulan ?>" required onchange="this.form.submit()">
        </form>
    </div>
</div>

<div class="grid-3">
    <!-- Stat Pendapatan -->
    <div class="card stat-card" style="background: linear-gradient(135deg, #0f766e 0%, #047857 100%); color: white;">
        <div class="stat-icon" style="background: rgba(255,255,255,0.2); color: white;">
            <i class="fa-solid fa-wallet"></i>
        </div>
        <div class="stat-details">
            <h3 style="color: white;">Rp <?= number_format($pendapatan['total_pendapatan'] ?? 0, 0, ',', '.') ?></h3>
            <p style="color: rgba(255,255,255,0.8);">Total Pendapatan</p>
        </div>
    </div>
    
    <!-- Stat Transaksi -->
    <div class="card stat-card">
        <div class="stat-icon primary">
            <i class="fa-solid fa-receipt"></i>
        </div>
        <div class="stat-details">
            <h3><?= $pendapatan['total_transaksi'] ?? 0 ?></h3>
            <p>Transaksi Lunas</p>
        </div>
    </div>
    
    <!-- Breakdown Poli -->
    <div class="card" style="padding: 1rem 1.5rem;">
        <h4 style="margin-bottom: 1rem; color: var(--text-light);">Kunjungan per Poli</h4>
        <?php if(count($kunjungan_poli) > 0): ?>
            <?php foreach($kunjungan_poli as $kp): ?>
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem; border-bottom: 1px dashed var(--border-color); padding-bottom: 0.25rem;">
                    <span><?= $kp['poli_tujuan'] ?></span>
                    <strong><?= $kp['total'] ?> Pasien</strong>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p style="color: var(--text-light); font-size: 0.85rem;">Tidak ada data.</p>
        <?php endif; ?>
    </div>
</div>

<div class="card" style="margin-top: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
        <h3>Detail Kunjungan (Bulan: <?= date('F Y', strtotime($filter_bulan . '-01')) ?>)</h3>
        <div style="display: flex; gap: 0.5rem;">
            <a href="export_excel.php?bulan=<?= $filter_bulan ?>" target="_blank" class="btn btn-success"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
            <button class="btn btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak Laporan</button>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>No. RM</th>
                    <th>Nama Pasien</th>
                    <th>Poli</th>
                    <th>Status Layanan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($detail_kunjungan) > 0): ?>
                    <?php foreach ($detail_kunjungan as $row): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                            <td><?= $row['no_rm'] ?></td>
                            <td><?= htmlspecialchars($row['nama']) ?></td>
                            <td><?= $row['poli_tujuan'] ?></td>
                            <td>
                                <?php if($row['status_bayar'] == 'lunas'): ?>
                                    <span class="badge badge-success">Selesai (Lunas)</span>
                                <?php elseif($row['status_bayar'] == 'belum_lunas'): ?>
                                    <span class="badge badge-warning">Selesai (Belum Bayar)</span>
                                <?php else: ?>
                                    <span class="badge badge-primary">Proses</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align: center; color: var(--text-light);">Tidak ada data kunjungan di bulan ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<style>
    @media print {
        .sidebar, .topbar, form, button { display: none !important; }
        .main-content { margin-left: 0; padding: 0; }
        .card { box-shadow: none; border: none; }
    }
</style>

<?php require_once 'includes/footer.php'; ?>
