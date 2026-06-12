<?php

// Gatekeeper
require_once __DIR__ . '/auth.php';


require_once __DIR__ . '/../config/koneksi.php';

// Tentukan halaman aktif buat highlight menu sidebar
$current_page = basename($_SERVER['PHP_SELF']);

// Helper function buat kasih class 'active' ke menu yang lagi dipake
function isActive(string $page, string $current): string {
    return $page === $current ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Title dinamis sesuai halaman, default ke "Admin OmahUti" -->
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' - Admin OmahUti' : 'Admin OmahUti' ?></title>

    <!-- Bootstrap 5 - pondasi layout biar gak nguli CSS dari nol -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome - icon-icon kece yang bikin UI makin hidup -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts Poppins - font aesthetic pilihan hati -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* ===== VARIABEL WARNA - Palet warm brown ala Omah Uti ===== */
        :root {
            --sidebar-bg: #2C1810;        /* Coklat tua gelap buat sidebar */
            --sidebar-hover: #4A2C1A;     /* Hover effect sidebar */
            --sidebar-active: #8D5B4C;    /* Warna item menu yang aktif */
            --sidebar-text: #E8D5C4;      /* Teks sidebar yang nyaman dibaca */
            --sidebar-width: 260px;       /* Lebar sidebar, pas di mata */
            --navbar-height: 60px;        /* Tinggi navbar atas */
            --primary-color: #8D5B4C;     /* Warna utama brand */
            --primary-dark: #72483B;      /* Hover state primary */
            --bg-body: #F5F0EB;           /* Background body, warm latte vibes */
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Poppins', sans-serif;
            background-color: var(--bg-body);
            color: #3E2723;
            margin: 0;
            padding: 0;
        }

        /* ===== SIDEBAR STYLING ===== */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--sidebar-bg);
            overflow-y: auto;
            z-index: 1000;
            transition: transform 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        /* Logo / Brand area di atas sidebar */
        .sidebar-brand {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            background: rgba(0,0,0,0.2);
        }
        .sidebar-brand .brand-icon {
            width: 52px;
            height: 52px;
            background: var(--sidebar-active);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-size: 22px;
            color: white;
        }
        .sidebar-brand h5 {
            color: #fff;
            font-weight: 700;
            margin: 0;
            font-size: 1.1rem;
        }
        .sidebar-brand small {
            color: var(--sidebar-text);
            opacity: 0.6;
            font-size: 0.72rem;
        }

        /* Navigation links */
        .sidebar-nav {
            padding: 15px 0;
            flex-grow: 1;
        }
        .nav-section-title {
            color: rgba(232, 213, 196, 0.4);
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            padding: 10px 20px 5px;
            margin-top: 5px;
        }
        .sidebar-nav .nav-link {
            color: var(--sidebar-text);
            padding: 10px 20px;
            border-radius: 0;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            margin: 2px 0;
        }
        .sidebar-nav .nav-link i {
            width: 20px;
            text-align: center;
            font-size: 0.9rem;
            opacity: 0.8;
        }
        .sidebar-nav .nav-link:hover {
            background: var(--sidebar-hover);
            color: #fff;
            border-left-color: var(--sidebar-active);
        }
        /* Active state - highlight menu yang lagi dipake */
        .sidebar-nav .nav-link.active {
            background: var(--sidebar-active);
            color: #fff;
            border-left-color: #F4C67F;
            font-weight: 600;
        }
        .sidebar-nav .nav-link.active i {
            opacity: 1;
        }

        /* Logout link dikasih warna merah biar keliatan danger */
        .sidebar-nav .nav-link.logout-link {
            color: #FF8A80;
            border-top: 1px solid rgba(255,255,255,0.06);
            margin-top: 10px;
        }
        .sidebar-nav .nav-link.logout-link:hover {
            background: rgba(244, 67, 54, 0.15);
            color: #FF5252;
        }

        /* Info admin di bawah sidebar */
        .sidebar-footer {
            padding: 15px 20px;
            border-top: 1px solid rgba(255,255,255,0.06);
            background: rgba(0,0,0,0.15);
        }
        .admin-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .admin-avatar {
            width: 36px;
            height: 36px;
            background: var(--sidebar-active);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.9rem;
            flex-shrink: 0;
        }
        .admin-name {
            color: #fff;
            font-size: 0.8rem;
            font-weight: 600;
            margin: 0;
            line-height: 1.2;
        }
        .admin-role {
            color: var(--sidebar-text);
            font-size: 0.68rem;
            opacity: 0.6;
        }

        /* ===== MAIN CONTENT AREA ===== */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s ease;
        }

        /* Top Navbar */
        .top-navbar {
            height: var(--navbar-height);
            background: #fff;
            border-bottom: 1px solid #E5DDD5;
            display: flex;
            align-items: center;
            padding: 0 24px;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .navbar-page-title {
            font-size: 1rem;
            font-weight: 600;
            color: #3E2723;
            margin: 0;
        }
        .navbar-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .navbar-greeting {
            font-size: 0.82rem;
            color: #8D6E63;
        }
        .navbar-badge {
            background: var(--primary-color);
            color: white;
            font-size: 0.7rem;
            padding: 3px 10px;
            border-radius: 20px;
            font-weight: 600;
        }

        /* Toggle button buat mobile */
        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.3rem;
            color: #3E2723;
            cursor: pointer;
            padding: 5px;
            margin-right: 12px;
        }

        /* ===== PAGE CONTENT ===== */
        .page-content {
            padding: 24px;
            flex-grow: 1;
        }

        /* Card style konsisten di seluruh halaman admin */
        .admin-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(141, 91, 76, 0.07);
            border: 1px solid #EDE0D7;
        }

        /* Page header section */
        .page-header {
            margin-bottom: 24px;
        }
        .page-header h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #3E2723;
            margin-bottom: 4px;
        }
        .page-header p {
            color: #8D6E63;
            font-size: 0.875rem;
            margin: 0;
        }

        /* Breadcrumb */
        .breadcrumb {
            font-size: 0.8rem;
            background: none;
            padding: 0;
            margin-bottom: 12px;
        }
        .breadcrumb-item a { color: var(--primary-color); text-decoration: none; }
        .breadcrumb-item a:hover { text-decoration: underline; }

        /* ===== RESPONSIVE - Mobile View ===== */
        @media (max-width: 768px) {
            /* Di mobile, sidebar disembunyiin ke kiri */
            .sidebar {
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
            .main-wrapper {
                margin-left: 0;
            }
            .sidebar-toggle {
                display: block;
            }
            .page-content {
                padding: 16px;
            }
            /* Overlay gelap di belakang sidebar pas dibuka di mobile */
            .sidebar-overlay {
                display: none;
                position: fixed;
                inset: 0;
                background: rgba(0,0,0,0.5);
                z-index: 999;
            }
            .sidebar-overlay.show { display: block; }
        }
    </style>
</head>
<body>

<!-- Overlay untuk mobile (klik di luar sidebar buat nutupnya) -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<!-- ===== SIDEBAR ===== -->
<aside class="sidebar" id="sidebar">
    <!-- Brand / Logo Area -->
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="fa-solid fa-store"></i>
        </div>
        <h5>Omah Uti</h5>
        <small>Admin Panel</small>
    </div>

    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        <div class="nav-section-title">Menu Utama</div>

        <!-- Dashboard -->
        <a href="index.php" class="nav-link <?= isActive('index.php', $current_page) ?>">
            <i class="fa-solid fa-gauge-high"></i>
            <span>Dashboard</span>
        </a>

        <div class="nav-section-title">Manajemen</div>

        <!-- Produk -->
        <a href="produk.php" class="nav-link <?= in_array($current_page, ['produk.php', 'tambah_produk.php', 'edit_produk.php', 'hapus_produk.php']) ? 'active' : '' ?>">
            <i class="fa-solid fa-box-open"></i>
            <span>Produk</span>
        </a>

        <!-- Kategori -->
        <a href="kategori.php" class="nav-link <?= isActive('kategori.php', $current_page) ?>">
            <i class="fa-solid fa-tags"></i>
            <span>Kategori</span>
        </a>

        <!-- Pengaturan -->
        <a href="pengaturan.php" class="nav-link <?= isActive('pengaturan.php', $current_page) ?>">
            <i class="fa-solid fa-gear"></i>
            <span>Pengaturan</span>
        </a>

        <!-- Pesanan -->
        <a href="pesanan.php" class="nav-link <?= isActive('pesanan.php', $current_page) ?>">
            <i class="fa-solid fa-bag-shopping"></i>
            <span>Pesanan</span>
        </a>

        <!-- Logout - dikasih style berbeda biar keliatan beda dari menu biasa -->
        <a href="logout.php" class="nav-link logout-link"
           onclick="return confirm('Yakin mau logout, Bro? Sesi kamu bakal diakhirin nih.')">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </nav>

    <!-- Info Admin di Footer Sidebar -->
    <div class="sidebar-footer">
        <div class="admin-info">
            <div class="admin-avatar">
                <i class="fa-solid fa-user"></i>
            </div>
            <div>
                <p class="admin-name"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></p>
                <span class="admin-role">Administrator</span>
            </div>
        </div>
    </div>
</aside>

<!-- ===== MAIN WRAPPER (Navbar + Konten) ===== -->
<div class="main-wrapper">

    <!-- Top Navbar -->
    <header class="top-navbar">
        <!-- Tombol hamburger buat mobile -->
        <button class="sidebar-toggle" onclick="openSidebar()" aria-label="Buka Sidebar">
            <i class="fa-solid fa-bars"></i>
        </button>

        <!-- Judul halaman dinamis -->
        <h6 class="navbar-page-title">
            <?= isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard' ?>
        </h6>

        <!-- Kanan navbar: greeting + badge admin -->
        <div class="navbar-right">
            <span class="navbar-greeting d-none d-md-inline">
                <i class="fa-regular fa-clock me-1"></i>
                <?php
                    // Sapa admin sesuai waktu 
                    $jam = (int) date('H');
                    if ($jam >= 5 && $jam < 12) echo 'Selamat Pagi!';
                    elseif ($jam >= 12 && $jam < 15) echo 'Selamat Siang!';
                    elseif ($jam >= 15 && $jam < 19) echo 'Selamat Sore!';
                    else echo 'Selamat Malam!';
                ?>
            </span>
            <span class="navbar-badge">
                <i class="fa-solid fa-shield-halved me-1"></i>Admin
            </span>
        </div>
    </header>

    <!-- ===== AREA KONTEN UTAMA ===== -->
    <main class="page-content">
        <?php
        // Tampilkan konten halaman yang udah di-buffer sama ob_get_clean()
        // Kalo gak ada konten yang di-pass, cuma kosong aja (no harm done)
        echo isset($page_content) ? $page_content : '';
        ?>
    </main>

</div><!-- .main-wrapper -->

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // ===== Sidebar Toggle untuk Mobile =====
    function openSidebar() {
        document.getElementById('sidebar').classList.add('show');
        document.getElementById('sidebarOverlay').classList.add('show');
        document.body.style.overflow = 'hidden'; // Biar ga bisa scroll pas sidebar kebuka
    }
    function closeSidebar() {
        document.getElementById('sidebar').classList.remove('show');
        document.getElementById('sidebarOverlay').classList.remove('show');
        document.body.style.overflow = '';
    }
</script>

</body>
</html>
