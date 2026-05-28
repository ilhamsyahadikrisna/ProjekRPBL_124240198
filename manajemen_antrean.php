<?php
require_once 'includes/header.php';
check_role(['admin', 'loket', 'poli']);

$today = date('Y-m-d');
$filter_poli = isset($_GET['poli']) ? $_GET['poli'] : '';

// Proses Pemanggilan Antrean
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    $antrean_id = $_POST['antrean_id'];
    $action = $_POST['action'];
    
    if ($action == 'panggil') {
        // Reset status 'dipanggil' yang lain di poli yang sama
        $poli = $_POST['poli'];
        $stmt = $pdo->prepare("UPDATE antrean SET status = 'menunggu' WHERE status = 'dipanggil' AND poli_tujuan = ? AND tanggal = ?");
        $stmt->execute([$poli, $today]);
        
        $stmt = $pdo->prepare("UPDATE antrean SET status = 'dipanggil' WHERE id = ?");
        $stmt->execute([$antrean_id]);
        $_SESSION['flash'] = "Antrean berhasil dipanggil!";
    } elseif ($action == 'periksa') {
        $stmt = $pdo->prepare("UPDATE antrean SET status = 'diperiksa' WHERE id = ?");
        $stmt->execute([$antrean_id]);
        $_SESSION['flash'] = "Pasien sedang diperiksa.";
    } elseif ($action == 'selesai') {
        $stmt = $pdo->prepare("UPDATE antrean SET status = 'selesai' WHERE id = ?");
        $stmt->execute([$antrean_id]);
        
        // Buat tagihan kosong di tabel pembayaran
        $stmt = $pdo->prepare("INSERT INTO pembayaran (antrean_id, total_biaya) VALUES (?, 0)");
        $stmt->execute([$antrean_id]);
        
        $_SESSION['flash'] = "Pemeriksaan selesai. Tagihan telah dibuat.";
    } elseif ($action == 'batal') {
        $stmt = $pdo->prepare("UPDATE antrean SET status = 'batal' WHERE id = ?");
        $stmt->execute([$antrean_id]);
        $_SESSION['flash'] = "Antrean dibatalkan.";
    }
    
    // Redirect to self to avoid form resubmission
    header("Location: manajemen_antrean.php" . ($filter_poli ? "?poli=$filter_poli" : ""));
    exit();
}

// Get Data Antrean
$query = "SELECT a.*, p.nama, p.no_rm FROM antrean a JOIN pasien p ON a.pasien_id = p.id WHERE a.tanggal = ?";
$params = [$today];

if ($filter_poli) {
    $query .= " AND a.poli_tujuan = ?";
    $params[] = $filter_poli;
}

$query .= " ORDER BY a.status = 'dipanggil' DESC, a.status = 'diperiksa' DESC, a.status = 'menunggu' DESC, a.id ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$antrean_list = $stmt->fetchAll();
?>

<div class="card" style="margin-bottom: 1.5rem;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <h2>Manajemen Antrean (<?= date('d M Y') ?>)</h2>
        <form method="GET" style="display: flex; gap: 1rem;">
            <select name="poli" class="form-control" onchange="this.form.submit()">
                <option value="">Semua Poli</option>
                <option value="Umum" <?= $filter_poli == 'Umum' ? 'selected' : '' ?>>Poli Umum</option>
                <option value="Gigi" <?= $filter_poli == 'Gigi' ? 'selected' : '' ?>>Poli Gigi</option>
                <option value="KIA" <?= $filter_poli == 'KIA' ? 'selected' : '' ?>>Poli KIA & KB</option>
                <option value="Lansia" <?= $filter_poli == 'Lansia' ? 'selected' : '' ?>>Poli Lansia</option>
            </select>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>No. Antrean</th>
                    <th>No. RM</th>
                    <th>Nama Pasien</th>
                    <th>Poli Tujuan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($antrean_list) > 0): ?>
                    <?php foreach ($antrean_list as $row): ?>
                        <tr style="<?= $row['status'] == 'dipanggil' ? 'background-color: #f0fdfa;' : '' ?>">
                            <td><h3 style="margin: 0; color: var(--primary-color);"><?= $row['nomor_antrean'] ?></h3></td>
                            <td><?= $row['no_rm'] ?></td>
                            <td>
                                <strong><?= htmlspecialchars($row['nama']) ?></strong>
                                <?php if (!empty($row['keluhan'])): ?>
                                    <br><small style="color: #64748b; font-style: italic;"><i class="fa-solid fa-notes-medical"></i> Keluhan: "<?= htmlspecialchars($row['keluhan']) ?>"</small>
                                <?php endif; ?>
                            </td>
                            <td><?= strtoupper($row['poli_tujuan']) ?></td>
                            <td>
                                <?php 
                                $badge = 'badge-warning';
                                if ($row['status'] == 'dipanggil') $badge = 'badge-primary';
                                if ($row['status'] == 'diperiksa') $badge = 'badge-primary';
                                if ($row['status'] == 'selesai') $badge = 'badge-success';
                                if ($row['status'] == 'batal') $badge = 'badge-danger';
                                ?>
                                <span class="badge <?= $badge ?>"><?= strtoupper($row['status']) ?></span>
                            </td>
                            <td>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="antrean_id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="poli" value="<?= $row['poli_tujuan'] ?>">
                                    
                                    <?php if ($row['status'] == 'menunggu' || $row['status'] == 'dipanggil'): ?>
                                        <button type="submit" name="action" value="panggil" class="btn btn-primary" style="padding: 0.25rem 0.5rem; font-size: 0.85rem;" onclick="panggilAntrean('<?= $row['nomor_antrean'] ?>', '<?= $row['poli_tujuan'] ?>')">
                                            <i class="fa-solid fa-bullhorn"></i> Panggil
                                        </button>
                                        <button type="submit" name="action" value="periksa" class="btn btn-warning" style="padding: 0.25rem 0.5rem; font-size: 0.85rem;">
                                            <i class="fa-solid fa-stethoscope"></i> Periksa
                                        </button>
                                    <?php elseif ($row['status'] == 'diperiksa'): ?>
                                        <button type="submit" name="action" value="selesai" class="btn btn-success" style="padding: 0.25rem 0.5rem; font-size: 0.85rem;">
                                            <i class="fa-solid fa-check"></i> Selesai
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if ($row['status'] != 'selesai' && $row['status'] != 'batal'): ?>
                                        <button type="submit" name="action" value="batal" class="btn btn-danger" style="padding: 0.25rem 0.5rem; font-size: 0.85rem;" onclick="return confirm('Batalkan antrean ini?')">
                                            <i class="fa-solid fa-times"></i>
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align: center; color: var(--text-light); padding: 2rem;">Belum ada antrean untuk filter ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
