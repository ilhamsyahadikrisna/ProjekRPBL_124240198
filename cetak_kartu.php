<?php
require_once 'config.php';
check_role(['admin', 'loket', 'pasien']);

if (!isset($_GET['id'])) {
    die("ID Pasien tidak ditemukan.");
}

$id = $_GET['id'];

// Keamanan: Jika role adalah pasien, pastikan mereka hanya bisa melihat data kartu mereka sendiri
if ($_SESSION['role'] === 'pasien' && (!isset($_SESSION['pasien_id']) || $id != $_SESSION['pasien_id'])) {
    die("Akses ditolak! Anda hanya dapat mencetak kartu berobat Anda sendiri.");
}

$stmt = $pdo->prepare("SELECT * FROM pasien WHERE id = ?");
$stmt->execute([$id]);
$pasien = $stmt->fetch();

if (!$pasien) {
    die("Pasien tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Kartu Berobat - <?= htmlspecialchars($pasien['nama']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
        }
        .card-container {
            background-color: white;
            width: 85.6mm; /* ID card width */
            height: 53.98mm; /* ID card height */
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
            border: 1px solid #ccc;
        }
        .card-header {
            background-color: #0f766e;
            color: white;
            padding: 8px;
            text-align: center;
            font-size: 10px;
            font-weight: bold;
        }
        .card-header h2 {
            margin: 0;
            font-size: 12px;
            letter-spacing: 0.5px;
        }
        .card-body {
            padding: 10px 15px;
            font-size: 10px;
        }
        .card-body table {
            width: 100%;
            border-collapse: collapse;
        }
        .card-body td {
            padding: 2px 0;
            vertical-align: top;
        }
        .rm-number {
            position: absolute;
            bottom: 10px;
            right: 15px;
            background-color: #fef3c7;
            color: #d97706;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 12px;
            border: 1px solid #fde68a;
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
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        .print-btn:hover {
            background-color: #115e59;
        }
        
        @media print {
            body {
                background-color: white;
                align-items: flex-start;
                justify-content: flex-start;
                padding: 0;
            }
            .card-container {
                box-shadow: none;
                border: 1px solid #000;
            }
            .print-btn {
                display: none;
            }
        }
    </style>
</head>
<body>

    <button class="print-btn" onclick="window.print()">🖨️ Cetak Kartu</button>

    <div class="card-container">
        <div class="card-header">
            <h2>KARTU BEROBAT PUSKESMAS</h2>
            Sistem Antrean Terpadu
        </div>
        <div class="card-body">
            <table>
                <tr>
                    <td style="width: 35%; color: #64748b;">Nama Pasien</td>
                    <td style="width: 5%;">:</td>
                    <td style="font-weight: bold;"><?= strtoupper(htmlspecialchars($pasien['nama'])) ?></td>
                </tr>
                <tr>
                    <td style="color: #64748b;">NIK</td>
                    <td>:</td>
                    <td><?= $pasien['nik'] ?></td>
                </tr>
                <tr>
                    <td style="color: #64748b;">Tgl Lahir</td>
                    <td>:</td>
                    <td><?= date('d-m-Y', strtotime($pasien['tanggal_lahir'])) ?> (<?= $pasien['jenis_kelamin'] ?>)</td>
                </tr>
                <tr>
                    <td style="color: #64748b;">Alamat</td>
                    <td>:</td>
                    <td style="font-size: 9px; line-height: 1.2;"><?= htmlspecialchars($pasien['alamat']) ?></td>
                </tr>
            </table>
            
            <div class="rm-number">
                <?= $pasien['no_rm'] ?>
            </div>
            
            <div style="position: absolute; bottom: 8px; left: 15px; font-size: 7px; color: #94a3b8; font-style: italic;">
                *Bawa kartu ini setiap kali berobat
            </div>
        </div>
    </div>

</body>
</html>
