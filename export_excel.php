<?php
require_once 'config.php';
check_role('admin');

$filter_bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');

header("Content-Type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Puskesmas_" . $filter_bulan . ".xls");

// Query Detail Kunjungan
$stmt = $pdo->prepare("
    SELECT a.tanggal, a.nomor_antrean, p.nama, p.no_rm, a.poli_tujuan, pb.status_bayar, pb.total_biaya, pb.metode_bayar 
    FROM antrean a
    JOIN pasien p ON a.pasien_id = p.id
    LEFT JOIN pembayaran pb ON pb.antrean_id = a.id
    WHERE DATE_FORMAT(a.tanggal, '%Y-%m') = ?
    ORDER BY a.tanggal ASC, a.id ASC
");
$stmt->execute([$filter_bulan]);
$detail_kunjungan = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
</head>
<body>
    <h2 style="text-align: center;">LAPORAN KUNJUNGAN PUSKESMAS TERPADU</h2>
    <h3 style="text-align: center;">Bulan: <?= date('F Y', strtotime($filter_bulan . '-01')) ?></h3>
    <br>
    <table border="1" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr style="background-color: #0f766e; color: white;">
                <th>No</th>
                <th>Tanggal</th>
                <th>No. RM</th>
                <th>Nama Pasien</th>
                <th>Poli Tujuan</th>
                <th>Status Pembayaran</th>
                <th>Metode Bayar</th>
                <th>Total Biaya (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $no = 1;
            $total_pendapatan = 0;
            if (count($detail_kunjungan) > 0): 
                foreach ($detail_kunjungan as $row): 
                    if($row['status_bayar'] == 'lunas') {
                        $total_pendapatan += $row['total_biaya'];
                    }
            ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                        <td><?= $row['no_rm'] ?></td>
                        <td><?= htmlspecialchars($row['nama']) ?></td>
                        <td><?= $row['poli_tujuan'] ?></td>
                        <td><?= $row['status_bayar'] == 'lunas' ? 'Lunas' : ($row['status_bayar'] == 'belum_lunas' ? 'Belum Bayar' : 'Proses') ?></td>
                        <td><?= $row['metode_bayar'] ?? '-' ?></td>
                        <td><?= $row['total_biaya'] !== null ? number_format($row['total_biaya'], 0, ',', '.') : '0' ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th colspan="7" style="text-align: right;">Total Pendapatan Lunas:</th>
                    <th><?= number_format($total_pendapatan, 0, ',', '.') ?></th>
                </tr>
            <?php else: ?>
                <tr><td colspan="8" style="text-align: center;">Tidak ada data kunjungan di bulan ini.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>
