<?php
require_once 'config.php';
check_role(['admin', 'loket', 'pasien']);

if (!isset($_GET['id'])) {
    die("ID Antrean tidak ditemukan.");
}

$id = $_GET['id'];
$stmt = $pdo->prepare("
    SELECT a.*, p.nama, p.no_rm, p.tanggal_lahir, p.jenis_kelamin
    FROM antrean a
    JOIN pasien p ON a.pasien_id = p.id
    WHERE a.id = ?
");
$stmt->execute([$id]);
$antrean = $stmt->fetch();

if (!$antrean) {
    die("Data antrean tidak ditemukan.");
}

// Keamanan: Jika role adalah pasien, pastikan mereka hanya bisa melihat data antrean mereka sendiri
if ($_SESSION['role'] === 'pasien' && (!isset($_SESSION['pasien_id']) || $antrean['pasien_id'] != $_SESSION['pasien_id'])) {
    die("Akses ditolak! Anda hanya dapat mencetak nomor antrean Anda sendiri.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tiket Antrean - <?= $antrean['nomor_antrean'] ?></title>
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
            border: 1px dashed #333;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 1.25rem;
            border-bottom: 1px dashed #000;
            padding-bottom: 0.75rem;
        }
        .header h3 {
            margin: 0 0 5px 0;
            font-size: 1.15rem;
            text-transform: uppercase;
        }
        .header p {
            margin: 0;
            font-size: 0.75rem;
        }
        .ticket-number {
            text-align: center;
            padding: 1rem 0;
            border-bottom: 1px dashed #000;
            margin-bottom: 1rem;
        }
        .ticket-number span {
            font-size: 0.8rem;
            color: #555;
            letter-spacing: 1px;
        }
        .ticket-number h1 {
            font-size: 4rem;
            margin: 5px 0;
            font-weight: bold;
            line-height: 1;
        }
        .ticket-number h4 {
            margin: 0;
            font-size: 1.05rem;
            text-transform: uppercase;
        }
        .content {
            font-size: 0.85rem;
            line-height: 1.4;
        }
        .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.4rem;
        }
        .row .label {
            color: #444;
        }
        .row .val {
            font-weight: bold;
            text-align: right;
            max-width: 60%;
            word-wrap: break-word;
        }
        .divider {
            border-bottom: 1px dashed #000;
            margin: 0.75rem 0;
        }
        .footer {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.75rem;
            border-top: 1px dashed #000;
            padding-top: 0.75rem;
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
            z-index: 100;
        }
        @media print {
            body {
                background-color: white;
                padding: 0;
                display: block;
            }
            .struk-container {
                width: 100%;
                border: none;
                box-shadow: none;
                padding: 0;
            }
            .print-btn {
                display: none;
            }
        }
    </style>
</head>
<body>

    <button class="print-btn" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak Tiket</button>

    <div class="struk-container">
        <div class="header">
            <h3>Puskesmas Terpadu</h3>
            <p>Jl. Kesehatan Raya No. 124, Yogyakarta</p>
            <p>Telp: (0274) 123456</p>
        </div>

        <div class="ticket-number">
            <span>NOMOR ANTREAN</span>
            <h1><?= $antrean['nomor_antrean'] ?></h1>
            <h4>POLI <?= htmlspecialchars(strtoupper($antrean['poli_tujuan'])) ?></h4>
        </div>

        <div class="content">
            <div class="row">
                <span class="label">No. RM:</span>
                <span class="val"><?= $antrean['no_rm'] ?></span>
            </div>
            <div class="row">
                <span class="label">Nama Pasien:</span>
                <span class="val"><?= htmlspecialchars(strtoupper($antrean['nama'])) ?></span>
            </div>
            <div class="row">
                <span class="label">Lahir / JK:</span>
                <span class="val"><?= date('d-m-Y', strtotime($antrean['tanggal_lahir'])) ?> / <?= $antrean['jenis_kelamin'] ?></span>
            </div>
            <div class="row">
                <span class="label">Tgl Kunjungan:</span>
                <span class="val"><?= date('d-m-Y', strtotime($antrean['tanggal'])) ?></span>
            </div>
            
            <?php if (!empty($antrean['keluhan'])): ?>
                <div class="divider"></div>
                <div style="font-weight: bold; margin-bottom: 3px;">KELUHAN:</div>
                <div style="font-style: italic; background-color: #fafafa; padding: 5px; font-size: 0.8rem; border: 1px solid #eee;">
                    "<?= htmlspecialchars($antrean['keluhan']) ?>"
                </div>
            <?php endif; ?>
        </div>

        <div class="footer">
            <p>Terima kasih atas kepercayaan Anda.</p>
            <p>Silakan tunggu nomor Anda dipanggil.</p>
            <p style="font-weight: bold; margin-top: 5px;">SEMOGA LEKAS SEMBUH</p>
        </div>
    </div>

    <script>
        // Otomatis trigger print dialog saat dibuka
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                window.print();
            }, 500);
        });
    </script>
</body>
</html>
