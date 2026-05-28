<?php
require_once 'includes/header.php';
check_role(['admin', 'loket']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nik = trim($_POST['nik']);
    $nama = trim($_POST['nama']);
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $jenis_kelamin = $_POST['jenis_kelamin'];
    $alamat = trim($_POST['alamat']);
    $no_telepon = trim($_POST['no_telepon']);
    $poli_tujuan = $_POST['poli_tujuan'];
    $keluhan = trim($_POST['keluhan']);

    try {
        $pdo->beginTransaction();
        
        // 1. Generate No RM
        $no_rm = generate_no_rm($pdo);
        
        // 2. Insert Pasien
        $stmt = $pdo->prepare("INSERT INTO pasien (no_rm, nik, nama, tanggal_lahir, jenis_kelamin, alamat, no_telepon) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$no_rm, $nik, $nama, $tanggal_lahir, $jenis_kelamin, $alamat, $no_telepon]);
        $pasien_id = $pdo->lastInsertId();
        
        // 3. Generate No Antrean
        $no_antrean = generate_no_antrean($pdo, $poli_tujuan);
        $tanggal_hari_ini = date('Y-m-d');
        
        // 4. Insert Antrean
        $stmt = $pdo->prepare("INSERT INTO antrean (pasien_id, nomor_antrean, poli_tujuan, keluhan, tanggal) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$pasien_id, $no_antrean, $poli_tujuan, $keluhan, $tanggal_hari_ini]);
        
        $pdo->commit();
        
        $_SESSION['flash'] = "Pendaftaran berhasil! No RM: $no_rm, No Antrean: $no_antrean";
        header("Location: pasien_lama.php?search=$no_rm");
        exit();
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($e->getCode() == 23000) {
            $_SESSION['error'] = "Gagal: NIK sudah terdaftar dalam sistem!";
        } else {
            $_SESSION['error'] = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}
?>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <h2 style="margin-bottom: 1.5rem; color: var(--primary-color);">Pendaftaran Pasien Baru</h2>
    <p style="color: var(--text-light); margin-bottom: 2rem;">Isi formulir di bawah ini dengan lengkap sesuai dengan identitas (KTP) pasien.</p>
    
    <form method="POST" action="">
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="nik">NIK (Nomor Induk Kependudukan)</label>
                <input type="text" id="nik" name="nik" class="form-control" required minlength="16" maxlength="16" pattern="\d{16}" placeholder="16 Digit NIK">
            </div>
            <div class="form-group">
                <label class="form-label" for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama" class="form-control" required placeholder="Sesuai KTP">
            </div>
        </div>
        
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="tanggal_lahir">Tanggal Lahir</label>
                <input type="date" id="tanggal_lahir" name="tanggal_lahir" class="form-control" required max="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="jenis_kelamin">Jenis Kelamin</label>
                <select id="jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                    <option value="">Pilih Jenis Kelamin</option>
                    <option value="L">Laki-laki</option>
                    <option value="P">Perempuan</option>
                </select>
            </div>
        </div>
        
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label" for="no_telepon">No. Telepon / HP</label>
                <input type="text" id="no_telepon" name="no_telepon" class="form-control" placeholder="08xxxxxxxxxx">
            </div>
            <div class="form-group">
                <label class="form-label" for="poli_tujuan">Poli Tujuan (Untuk Antrean Hari Ini)</label>
                <select id="poli_tujuan" name="poli_tujuan" class="form-control" required>
                    <option value="">Pilih Poli</option>
                    <option value="Umum">Poli Umum</option>
                    <option value="Gigi">Poli Gigi</option>
                    <option value="KIA">Poli KIA & KB</option>
                    <option value="Lansia">Poli Lansia</option>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label" for="keluhan">Keluhan Medis</label>
            <textarea id="keluhan" name="keluhan" class="form-control" rows="2" required placeholder="Tuliskan keluhan atau gejala yang dirasakan pasien..."></textarea>
        </div>

        <div class="form-group">
            <label class="form-label" for="alamat">Alamat Lengkap</label>
            <textarea id="alamat" name="alamat" class="form-control" rows="2" required placeholder="Nama Jalan, RT/RW, Desa/Kelurahan"></textarea>
        </div>
        
        <div style="margin-top: 2rem; display: flex; gap: 1rem; justify-content: flex-end;">
            <button type="reset" class="btn" style="background: #f1f5f9; color: var(--text-dark);">Reset</button>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-save"></i> Simpan & Ambil Antrean</button>
        </div>
    </form>
</div>

<?php require_once 'includes/footer.php'; ?>
