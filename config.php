<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$dbname = 'puskesmas_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}

// Helper Functions
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit();
    }
}

function check_role($roles) {
    if (!is_logged_in() || !in_array($_SESSION['role'], (array)$roles)) {
        echo "<script>alert('Akses Ditolak!'); window.history.back();</script>";
        exit();
    }
}

// Generate Nomor Rekam Medis (RM)
function generate_no_rm($pdo) {
    $sequence_name = 'no_rm';
    // Gunakan tabel sequence agar atomic
    $pdo->query("INSERT INTO sequences (name, value) VALUES ('$sequence_name', 1) ON DUPLICATE KEY UPDATE value = value + 1");
    $stmt = $pdo->query("SELECT value FROM sequences WHERE name = '$sequence_name'");
    $next_num = $stmt->fetchColumn();
    
    // Sinkronisasi data lama dengan sequences jika baru diinisialisasi
    if ($next_num == 1) {
        $stmt_check = $pdo->query("SELECT MAX(CAST(SUBSTRING(no_rm, 3) AS UNSIGNED)) FROM pasien");
        $max = (int)$stmt_check->fetchColumn();
        if ($max > 0) {
            $next_num = $max + 1;
            $pdo->query("UPDATE sequences SET value = $next_num WHERE name = '$sequence_name'");
        }
    }
    
    return 'RM' . str_pad($next_num, 6, '0', STR_PAD_LEFT);
}

// Generate Nomor Antrean per Poli
function generate_no_antrean($pdo, $poli) {
    $today = date('Y-m-d');
    $prefix = '';
    
    switch(strtolower($poli)) {
        case 'umum': $prefix = 'A'; break;
        case 'gigi': $prefix = 'B'; break;
        case 'kia': $prefix = 'C'; break;
        case 'lansia': $prefix = 'D'; break;
        default: $prefix = 'U'; break;
    }
    
    // Nama sequence per poli per hari, contoh: antrean_2026-04-25_A
    $sequence_name = "antrean_{$today}_{$prefix}";
    $pdo->query("INSERT INTO sequences (name, value) VALUES ('$sequence_name', 1) ON DUPLICATE KEY UPDATE value = value + 1");
    $stmt = $pdo->query("SELECT value FROM sequences WHERE name = '$sequence_name'");
    $next_num = $stmt->fetchColumn();
    
    return $prefix . str_pad($next_num, 3, '0', STR_PAD_LEFT);
}
?>
