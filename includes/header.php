<?php
if (!isset($_SESSION)) { session_start(); }
require_once 'config.php';
require_login();

$current_page = basename($_SERVER['PHP_SELF']);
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <i class="fa-solid fa-hospital-user fa-2x" style="color: var(--primary-color);"></i>
                <h2>Puskesmas</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-chart-pie"></i> Dashboard
                </a>
                
                <?php if (in_array($_SESSION['role'], ['admin', 'loket'])): ?>
                <a href="pasien_baru.php" class="nav-item <?= $current_page == 'pasien_baru.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-user-plus"></i> Pasien Baru
                </a>
                <a href="pasien_lama.php" class="nav-item <?= $current_page == 'pasien_lama.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-users"></i> Pasien Lama
                </a>
                <?php endif; ?>

                <?php if (in_array($_SESSION['role'], ['admin', 'loket', 'poli'])): ?>
                <a href="manajemen_antrean.php" class="nav-item <?= $current_page == 'manajemen_antrean.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-list-ol"></i> Manajemen Antrean
                </a>
                <?php endif; ?>
                
                <a href="monitor_antrean.php" target="_blank" class="nav-item">
                    <i class="fa-solid fa-tv"></i> Monitor Antrean
                </a>

                <?php if (in_array($_SESSION['role'], ['admin', 'kasir'])): ?>
                <a href="pembayaran.php" class="nav-item <?= $current_page == 'pembayaran.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-cash-register"></i> Pembayaran
                </a>
                <?php endif; ?>

                <?php if ($_SESSION['role'] == 'admin'): ?>
                <a href="laporan.php" class="nav-item <?= $current_page == 'laporan.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-file-invoice"></i> Laporan
                </a>
                <a href="manajemen_user.php" class="nav-item <?= $current_page == 'manajemen_user.php' ? 'active' : '' ?>">
                    <i class="fa-solid fa-user-shield"></i> Manajemen User
                </a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-footer">
                <a href="logout.php" class="btn btn-danger btn-block">
                    <i class="fa-solid fa-right-from-bracket"></i> Logout
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="topbar">
                <div class="page-title">
                    <h3>Selamat Datang, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?></h3>
                    <span class="badge badge-primary"><?= strtoupper($_SESSION['role']) ?></span>
                </div>
                <div class="user-profile">
                    <span class="avatar"><?= substr($_SESSION['nama_lengkap'], 0, 1) ?></span>
                </div>
            </header>
            
            <div class="content-wrapper">
                <!-- Alerts can be placed here -->
                <?php if (isset($_SESSION['flash'])): ?>
                    <div style="background-color: var(--success); color: white; padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem;" class="alert">
                        <?= $_SESSION['flash']; unset($_SESSION['flash']); ?>
                    </div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error'])): ?>
                    <div style="background-color: var(--danger); color: white; padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem;" class="alert">
                        <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>
