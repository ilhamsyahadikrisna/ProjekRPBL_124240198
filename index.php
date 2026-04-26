<?php
if (!isset($_SESSION)) { session_start(); }
require_once 'config.php';

// Jika sudah login, bisa langsung redirect atau biarkan saja ada link ke dashboard
if (is_logged_in()) {
    $login_url = "dashboard.php";
    $login_text = "Dashboard Saya";
} else {
    $login_url = "login.php";
    $login_text = "Login Staf";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Antrean Puskesmas Terpadu</title>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
    <style>
        .landing-navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem 5%;
            background-color: white;
            box-shadow: var(--shadow-sm);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .landing-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 700;
            font-size: 1.5rem;
        }
        .landing-hero {
            position: relative;
            padding: 8rem 5%;
            background: url('assets/images/dashboard_banner.png') center/cover no-repeat;
            color: white;
            text-align: center;
        }
        .landing-hero::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: linear-gradient(135deg, rgba(15, 118, 110, 0.9), rgba(2, 132, 199, 0.8));
            z-index: 1;
        }
        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
            margin: 0 auto;
        }
        .hero-content h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            color: white;
            line-height: 1.2;
        }
        .hero-content p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        .section-padding {
            padding: 5rem 5%;
        }
        .section-title {
            text-align: center;
            margin-bottom: 3rem;
        }
        .section-title h2 {
            font-size: 2.2rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        .service-card {
            background: white;
            padding: 2rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            text-align: center;
            transition: transform 0.3s ease;
            border: 1px solid var(--border-color);
        }
        .service-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary-color);
        }
        .service-icon {
            width: 70px;
            height: 70px;
            background-color: #f0fdfa;
            color: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin: 0 auto 1.5rem auto;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            background-color: var(--primary-color);
            color: white;
            padding: 4rem 5%;
        }
        .info-box h3 {
            color: white;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .footer {
            text-align: center;
            padding: 2rem;
            background-color: #0f172a;
            color: #94a3b8;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="landing-navbar">
        <a href="index.php" class="landing-brand">
            <i class="fa-solid fa-hospital-user"></i>
            Puskesmas Terpadu
        </a>
        <div>
            <a href="monitor_antrean.php" target="_blank" class="btn pulse-hover" style="background-color: #f1f5f9; color: var(--text-dark); margin-right: 0.5rem;">
                <i class="fa-solid fa-tv"></i> Monitor Antrean
            </a>
            <a href="<?= $login_url ?>" class="btn btn-primary">
                <i class="fa-solid fa-right-to-bracket"></i> <?= $login_text ?>
            </a>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="landing-hero">
        <div class="hero-content animate-fade-in">
            <h1>Layanan Kesehatan Cepat & Terpercaya</h1>
            <p>Selamat datang di Pusat Layanan Kesehatan Masyarakat Terpadu. Kami berkomitmen memberikan pelayanan medis terbaik, modern, dan mudah diakses oleh seluruh lapisan masyarakat.</p>
            <div style="display: flex; gap: 1rem; justify-content: center;">
                <a href="#layanan" class="btn btn-primary pulse-hover" style="background-color: white; color: var(--primary-color); font-weight: 600; padding: 1rem 2rem;">
                    Lihat Layanan Kami
                </a>
            </div>
        </div>
    </header>

    <!-- Section Layanan -->
    <section id="layanan" class="section-padding" style="background-color: var(--bg-color);">
        <div class="section-title">
            <h2>Layanan Poliklinik</h2>
            <p style="color: var(--text-light);">Fasilitas kesehatan lengkap untuk kebutuhan Anda dan keluarga</p>
        </div>
        
        <div class="grid-2" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));">
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-stethoscope"></i></div>
                <h3>Poli Umum</h3>
                <p style="color: var(--text-light); font-size: 0.9rem; margin-top: 0.5rem;">Pemeriksaan kesehatan umum, konsultasi medis, dan penanganan penyakit ringan oleh dokter umum berpengalaman.</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-tooth"></i></div>
                <h3>Poli Gigi</h3>
                <p style="color: var(--text-light); font-size: 0.9rem; margin-top: 0.5rem;">Perawatan kesehatan gigi dan mulut, pencabutan, penambalan, hingga pembersihan karang gigi (scaling).</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-baby-carriage"></i></div>
                <h3>Poli KIA & KB</h3>
                <p style="color: var(--text-light); font-size: 0.9rem; margin-top: 0.5rem;">Kesehatan Ibu dan Anak, pemeriksaan kehamilan, imunisasi balita, serta layanan Keluarga Berencana (KB).</p>
            </div>
            <div class="service-card">
                <div class="service-icon"><i class="fa-solid fa-person-cane"></i></div>
                <h3>Poli Lansia</h3>
                <p style="color: var(--text-light); font-size: 0.9rem; margin-top: 0.5rem;">Pelayanan kesehatan komprehensif yang dikhususkan untuk warga lanjut usia demi kualitas hidup yang lebih baik.</p>
            </div>
        </div>
    </section>

    <!-- Section Info & Jadwal -->
    <section class="info-grid">
        <div class="info-box">
            <h3><i class="fa-solid fa-clock"></i> Jadwal Operasional</h3>
            <ul style="list-style: none; padding: 0; line-height: 1.8; opacity: 0.9;">
                <li style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.2); padding-bottom: 0.5rem;">
                    <span>Senin - Kamis</span> <span>07.30 - 14.30 WIB</span>
                </li>
                <li style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.2); padding: 0.5rem 0;">
                    <span>Jumat</span> <span>07.30 - 11.30 WIB</span>
                </li>
                <li style="display: flex; justify-content: space-between; padding-top: 0.5rem;">
                    <span>Sabtu</span> <span>07.30 - 13.00 WIB</span>
                </li>
                <li style="display: flex; justify-content: space-between; margin-top: 1rem; color: #fca5a5; font-weight: bold;">
                    <span>Minggu & Hari Libur</span> <span>TUTUP</span>
                </li>
            </ul>
        </div>
        <div class="info-box">
            <h3><i class="fa-solid fa-map-location-dot"></i> Lokasi Kami</h3>
            <p style="opacity: 0.9; margin-bottom: 1rem; line-height: 1.6;">
                <strong>Puskesmas Terpadu Kabupaten</strong><br>
                Jl. Kesehatan Raya No. 123, Komplek Medika<br>
                Kecamatan Harapan Sehat, 12345
            </p>
            <h3><i class="fa-solid fa-headset"></i> Kontak Darurat</h3>
            <p style="opacity: 0.9; line-height: 1.6;">
                IGD 24 Jam: (021) 123-4567<br>
                WhatsApp Layanan: 0812-3456-7890
            </p>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?= date('Y') ?> Sistem Antrean Puskesmas Terpadu. All rights reserved.</p>
    </footer>

</body>
</html>
