<?php
/**
 * Koneksi Database "Omah Uti" - Gak Pake Ribet, Aman Sentosa!
 * 
 * Di sini kita pake PDO (PHP Data Objects) biar kekinian, aman dari SQL Injection
 * karena support prepared statements. 
 * 
 * @package OmahUti
 * @author  Cline, Asisten Kece Kamu
 */

// Konfigurasi koneksi database, sesuaikan sama settingan XAMPP lokalmu ya!
$host     = 'localhost';
$db_name  = 'db_omah_uti';
$username = 'root';
$password = ''; // Default XAMPP biasanya kosong melompong kayak dompet akhir bulan
$charset  = 'utf8mb4'; // Biar support emoji dan karakter-karakter unik kekinian

// Data Source Name (DSN)
$dsn = "mysql:host=$host;dbname=$db_name;charset=$charset";

// Opsi PDO biar secure dan gampang buat debugging
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Kalo ada error langsung lempar exception (try-catch)
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Hasil query otomatis berbentuk array asosiatif yang rapi
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Pake prepared statement asli dari MySQL, makin aman!
];

try {
    // Gass konekin database!
    $pdo = new PDO($dsn, $username, $password, $options);
    
    // Debugging santuy, kalo mau test koneksi silakan uncomment baris di bawah:
    // echo "Mantap Jiwa! Koneksi database Omah Uti berhasil tersambung! 🎉";
} catch (PDOException $e) {
    // Waduh, koneksi gagal! Biar gak ngerusak tampilan user, tampilkan error yang elegan tapi informatif
    die("🚨 Waduh Bro/Sist, database-nya ngambek nih: " . $e->getMessage());
}
