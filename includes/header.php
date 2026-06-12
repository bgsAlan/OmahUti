<?php
/**
 * Header Layout "Omah Uti" - Tampilan Atas Biar Estetik!
 * 
 * Di sini kita setup navbar kece, load Bootstrap 5, FontAwesome, dan google fonts.
 * Kita juga coba ambil info nama usaha dari database biar dinamis, tapi ada fallback-nya
 * biar gak error kalo databasenya lagi kosong.
 * 
 * @package OmahUti
 * @author  Cline, Asisten Kece Kamu
 */

// Jalankan session di paling atas sebelum ada output HTML biar gak kena error "headers already sent"
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kita cek dulu, koneksi database ($pdo) udah ke-load belum.
// Kalo belum, kita load dari sini biar gak repot nyertain manual di tiap halaman.
if (!isset($pdo)) {
    // Cari lokasi file koneksi.php secara relatif aman
    $base_dir = dirname(__DIR__);
    if (file_exists($base_dir . '/config/koneksi.php')) {
        require_once $base_dir . '/config/koneksi.php';
    }
}

// Set variabel default buat nama usaha dan logo (sebagai fallback)
$nama_usaha = "Omah Uti";
$logo_web = "";
$deskripsi_web = "Cita Rasa Hangat khas Rumah Nenek";

// Tarik data dari table pengaturan_web (ambil baris pertama aja, id=1 atau data pertama)
if (isset($pdo)) {
    try {
        $stmt_web = $pdo->query("SELECT * FROM pengaturan_web LIMIT 1");
        $web_settings = $stmt_web->fetch();
        if ($web_settings) {
            $nama_usaha = $web_settings['nama_usaha'] ?: $nama_usaha;
            $logo_web = $web_settings['logo_web'] ?: $logo_web;
            $deskripsi_web = $web_settings['deskripsi'] ?: $deskripsi_web;
        }
    } catch (PDOException $e) {
        // Gak usah die, biarin pake fallback aja biar web tetep jalan santuy
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($nama_usaha) ?> - <?= htmlspecialchars($deskripsi_web) ?></title>
    
    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    
    <!-- Font Awesome untuk Icon Kece (V6) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Google Fonts: Playfair Display (buat vibes vintage/klasik hangat) & Poppins (buat teks modern san-serif) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">


    
    <!-- CSS STYLE -->
   <link rel="stylesheet" href="styles/css/global.css">
</head>
<body>

<!-- Mulai Navbar Kece -->
<nav class="navbar navbar-expand-lg sticky-top navbar-light">
    <div class="container">
        <!-- Logo / Nama Usaha -->
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <?php if ($logo_web != "" && file_exists($logo_web)): ?>
                <img src="<?= htmlspecialchars($logo_web) ?>" alt="Logo" width="40" height="40" class="d-inline-block align-text-top me-2 rounded-circle">
            <?php else: ?>
                <i class="fa-solid fa-store me-2 text-color-primary"></i>
            <?php endif; ?>
            <span><?= htmlspecialchars($nama_usaha) ?></span>
        </a>
        
        <!-- Button Toggler Buat Mobile Version -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <!-- Menu Navigasi -->
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-1 gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="index.php">
                        <i class="fa-solid fa-house me-1"></i> Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#katalog">
                        <i class="fa-solid fa-cookie-bite me-1"></i> Katalog Produk
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#artikel">
                        <i class="fa-solid fa-newspaper me-1"></i> Artikel
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#tentang">
                        <i class="fa-solid fa-circle-info me-1"></i> Tentang Kami
                    </a>
                </li>
                <!-- Tombol Hubungi Kami via WA -->
                <!-- Keranjang Belanja di Navbar (Tampil jika ada item di keranjang) -->
                <li class="nav-item">
                    <a class="nav-link" href="index.php#lacak">
                        <i class="fa-solid fa-location-dot me-1"></i> Lacak Pesanan
                    </a>
                </li>
                <li class="nav-item me-lg-2">
                    <a class="nav-link position-relative" href="keranjang.php">
                        <i class="fa-solid fa-shopping-cart"></i> Keranjang
                        <span class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle d-none" id="navbarCartCount" style="font-size: 0.65em;">0</span>
                    </a>
                </li>
                <!-- Tombol Hubungi Kami via WA -->
                <li class="nav-item ms-lg-3">
                    <a class="nav-link btn-contact-nav" href="https://wa.me/<?= isset($web_settings["no_telp_admin"]) ? preg_replace("/[^0-9]/", "", $web_settings["no_telp_admin"]) : "628123456789" ?>" target="_blank">
                        <i class="fa-brands fa-whatsapp me-1"></i> Hubungi Kami
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin/login.php">
                        <i class="fa-solid fa-user-lock me-1"></i> Login Admin
                    </a>
                </li>
                <?php if (isset($_SESSION["admin_login"]) && $_SESSION["admin_login"] === true): ?>
                    <li class="nav-item">
                        <a class="nav-link text-danger" href="admin/logout.php">
                            <i class="fa-solid fa-right-from-bracket"></i> Logout (Admin)
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Mulai pembungkus konten utama -->
<div class="content-wrapper">
