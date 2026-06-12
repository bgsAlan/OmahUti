<?php


// Session harus di-start dulu sebelum bisa di-destroy
// Tapi cek dulu apakah session belum jalan (hindari error kalo session udah aktif dari auth.php)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Step 1: Kosongkan semua data session - kayak nguras ember
$_SESSION = [];

// Step 2: Hapus cookie session dari browser juga
// Ini penting biar session ID lama gak bisa dipake lagi (prevent session fixation)
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',                     // Value kosong
        time() - 42000,         // Expiry di masa lalu = hapus cookie
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Step 3: Final boss - destroy session-nya beneran
session_destroy();

// Redirect ke halaman login dengan parameter biar tau ini logout yang disengaja
header('Location: login.php?logout=1');
exit();
