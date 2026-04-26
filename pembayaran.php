<?php
require_once 'includes/header.php';
check_role(['admin', 'kasir']);

// Proses Pembayaran
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bayar'])) {
    $pembayaran_id = $_POST['pembayaran_id'];
    $total_biaya = $_POST['total_biaya'];
    $metode_bayar = $_POST['metode_bayar'];
    $tanggal_bayar = date('Y-m-d H:i:s');
    
    $stmt = $pdo->prepare("UPDATE pembayaran SET total_biaya = ?, metode_bayar = ?, tanggal_bayar = ?, status_bayar = 'lunas' WHERE id = ?");
    $stmt->execute([$total_biaya, $metode_bayar, $tanggal_bayar, $pembayaran_id]);
    
    $_SESSION['flash'] = "Pembayaran berhasil diproses!";
    header("Location: pembayaran.php");
    exit();
}

// Get data tagihan yang belum lunas (berasal dari antrean yang sudah selesai)
$stmt = $pdo->query("
    SELECT pb.*, a.nomor_antrean, a.poli_tujuan, p.nama, p.no_rm 
    FROM pembayaran pb 
    JOIN antrean a ON pb.antrean_id = a.id 
    JOIN pasien p ON a.pasien_id = p.id 
    WHERE pb.status_bayar = 'belum_lunas' 
    ORDER BY pb.id ASC
");
$tagihan_list = $stmt->fetchAll();

// Get data tagihan hari ini yang sudah lunas
$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT pb.*, a.nomor_antrean, p.nama 
    FROM pembayaran pb 
    JOIN antrean a ON pb.antrean_id = a.id 
    JOIN pasien p ON a.pasien_id = p.id 
    WHERE pb.status_bayar = 'lunas' AND DATE(pb.tanggal_bayar) = ?
    ORDER BY pb.tanggal_bayar DESC LIMIT 10
");
$stmt->execute([$today]);
$riwayat_bayar = $stmt->fetchAll();
?>

<div class="grid-2">
    <!-- Kolom Tagihan Belum Lunas -->
    <div class="card">
        <h2>Menunggu Pembayaran</h2>
        <p style="color: var(--text-light); margin-bottom: 1.5rem;">Daftar pasien yang telah selesai diperiksa</p>
        
        <?php if (count($tagihan_list) > 0): ?>
            <div style="display: flex; flex-direction: column; gap: 1rem;">
                <?php foreach ($tagihan_list as $row): ?>
                    <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md); padding: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 1rem;">
                            <div>
                                <h4 style="margin: 0; color: var(--primary-color);"><?= $row['nama'] ?> (<?= $row['no_rm'] ?>)</h4>
                                <span style="font-size: 0.85rem; color: var(--text-light);">Poli <?= $row['poli_tujuan'] ?> - Antrean: <?= $row['nomor_antrean'] ?></span>
                            </div>
                            <span class="badge badge-warning">Belum Lunas</span>
                        </div>
                        
                        <form method="POST" action="" style="background: #f8fafc; padding: 1rem; border-radius: var(--radius-md);">
                            <?php
                            $default_biaya = 0;
                            switch(strtolower($row['poli_tujuan'])) {
                                case 'umum': $default_biaya = 50000; break;
                                case 'gigi': $default_biaya = 100000; break;
                                case 'kia': $default_biaya = 75000; break;
                                case 'lansia': $default_biaya = 30000; break;
                            }
                            ?>
                            <input type="hidden" name="pembayaran_id" value="<?= $row['id'] ?>">
                            
                            <div class="grid-2">
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" style="font-size: 0.85rem;">Total Biaya (Rp)</label>
                                    <input type="number" name="total_biaya" class="form-control" required min="0" value="<?= $default_biaya ?>">
                                </div>
                                <div class="form-group" style="margin-bottom: 0;">
                                    <label class="form-label" style="font-size: 0.85rem;">Metode Bayar</label>
                                    <select name="metode_bayar" class="form-control" required>
                                        <option value="Tunai">Tunai</option>
                                        <option value="BPJS">BPJS Kesehatan</option>
                                        <option value="QRIS">QRIS / Transfer</option>
                                    </select>
                                </div>
                            </div>
                            
                            <button type="submit" name="bayar" class="btn btn-success btn-block" style="margin-top: 1rem;">
                                <i class="fa-solid fa-check-circle"></i> Proses Pembayaran
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 3rem; color: var(--text-light);">
                <i class="fa-solid fa-check-circle fa-3x" style="color: var(--success); margin-bottom: 1rem;"></i>
                <p>Tidak ada tagihan yang menunggu pembayaran saat ini.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Kolom Riwayat Transaksi Hari Ini -->
    <div class="card">
        <h2>Transaksi Hari Ini</h2>
        <p style="color: var(--text-light); margin-bottom: 1.5rem;">Riwayat pembayaran yang sudah lunas</p>
        
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pasien</th>
                        <th>Biaya</th>
                        <th>Metode</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($riwayat_bayar) > 0): ?>
                        <?php foreach ($riwayat_bayar as $row): ?>
                            <tr>
                                <td style="font-size: 0.85rem; color: var(--text-light);"><?= date('H:i', strtotime($row['tanggal_bayar'])) ?></td>
                                <td><?= htmlspecialchars($row['nama']) ?></td>
                                <td>
                                    <?php if($row['total_biaya'] == 0 && $row['metode_bayar'] == 'BPJS'): ?>
                                        <span class="badge badge-primary">Gratis (BPJS)</span>
                                    <?php else: ?>
                                        <strong>Rp <?= number_format($row['total_biaya'], 0, ',', '.') ?></strong>
                                    <?php endif; ?>
                                </td>
                                <td><?= $row['metode_bayar'] ?></td>
                                <td>
                                    <a href="cetak_struk.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.85rem;"><i class="fa-solid fa-print"></i> Struk</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="text-align: center; color: var(--text-light);">Belum ada transaksi hari ini.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
