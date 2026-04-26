<?php
require_once 'config.php';
check_role(['admin', 'kasir']);

if (!isset($_GET['id'])) {
    die("ID Pembayaran tidak ditemukan.");
}

$id = $_GET['id'];
$stmt = $pdo->prepare("
    SELECT pb.*, a.nomor_antrean, a.poli_tujuan, p.nama, p.no_rm, p.tanggal_lahir
    FROM pembayaran pb
    JOIN antrean a ON pb.antrean_id = a.id
    JOIN pasien p ON a.pasien_id = p.id
    WHERE pb.id = ?
");
$stmt->execute([$id]);
$trx = $stmt->fetch();

if (!$trx) {
    die("Transaksi tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran - <?= htmlspecialchars($trx['nama']) ?></title>
    <style>
        body {
            font-family: monospace;
            background-color: #f8fafc;
            display: flex;
            justify-content: center;
            padding: 2rem;
            color: #000;
        }
        .struk-container {
            background-color: white;
            width: 300px;
            padding: 1.5rem;
            border: 1px solid #ccc;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 1.5rem;
            border-bottom: 1px dashed #000;
            padding-bottom: 1rem;
        }
        .header h3 {
            margin: 0 0 5px 0;
            font-size: 1.2rem;
        }
        .header p {
            margin: 0;
            font-size: 0.8rem;
        }
        .content {
            font-size: 0.9rem;
        }
        .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }
        .divider {
            border-bottom: 1px dashed #000;
            margin: 1rem 0;
        }
        .total {
            font-weight: bold;
            font-size: 1.1rem;
        }
        .footer {
            text-align: center;
            margin-top: 2rem;
            font-size: 0.8rem;
        }
        .print-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background-color: #0f766e;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-family: sans-serif;
        }
        @media print {
            body {
                background-color: white;
                padding: 0;
                align-items: flex-start;
            }
            .struk-container {
                box-shadow: none;
                border: none;
            }
            .print-btn {
                display: none;
            }
        }
    </style>
</head>
<body>

    <button class="print-btn" onclick="window.print()">🖨️ Cetak Struk</button>

    <div class="struk-container">
        <div class="header">
            <h3>PUSKESMAS TERPADU</h3>
            <p>Jl. Kesehatan No. 123</p>
            <p>Telp: (021) 1234567</p>
        </div>
        
        <div class="content">
            <div class="row">
                <span>Tanggal</span>
                <span><?= date('d/m/Y H:i', strtotime($trx['tanggal_bayar'])) ?></span>
            </div>
            <div class="row">
                <span>Kasir</span>
                <span><?= $_SESSION['nama_lengkap'] ?></span>
            </div>
            
            <div class="divider"></div>
            
            <div class="row">
                <span>No. RM</span>
                <span><?= $trx['no_rm'] ?></span>
            </div>
            <div class="row">
                <span>Nama Pasien</span>
                <span><?= htmlspecialchars($trx['nama']) ?></span>
            </div>
            <div class="row">
                <span>Layanan</span>
                <span>Poli <?= $trx['poli_tujuan'] ?></span>
            </div>
            
            <div class="divider"></div>
            
            <div class="row total">
                <span>TOTAL</span>
                <span>Rp <?= number_format($trx['total_biaya'], 0, ',', '.') ?></span>
            </div>
            <div class="row">
                <span>Metode Bayar</span>
                <span><?= strtoupper($trx['metode_bayar']) ?></span>
            </div>
        </div>
        
        <div class="footer">
            <p>Terima kasih atas kunjungan Anda</p>
            <p>Semoga lekas sembuh</p>
        </div>
    </div>

</body>
</html>
