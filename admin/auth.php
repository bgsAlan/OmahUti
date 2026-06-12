<?php
// Start session kalau belum jalan
// Pake PHP_SESSION_NONE check biar gak error "session already started"
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// === CEKSESI ===
// Gatekeeper utama: kalau gak ada flag login atau nilainya bukan true, BLOCK!
if (!isset($_SESSION['admin_login']) || $_SESSION['admin_login'] !== true) {
    // Simpan URL yang mau diakses buat redirect setelah login sukses (UX yang lebih smooth)
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    
    // Paksa redirect ke login page
    header('Location: login.php');
    exit();
}

