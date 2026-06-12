<?php


// Auth check 
require_once __DIR__ . '/auth.php';

// Koneksi DB
require_once __DIR__ . '/../config/koneksi.php';

// Ambil ID dari URL, validasi ketat
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Kalau ID gak valid, usir balik ke list
if ($id <= 0) {
    header('Location: produk.php?alert=invalid_id&type=danger');
    exit();
}

// ===== CARI PRODUK DI DB =====
// Kita perlu tau path gambar-nya biar bisa dihapus juga dari server
$produk = null;
try {
    $stmt = $pdo->prepare("SELECT id, nama, gambar FROM produk WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $produk = $stmt->fetch();
} catch (PDOException $e) {
    header('Location: produk.php?alert=' . urlencode('Error database: ' . $e->getMessage()) . '&type=danger');
    exit();
}

// Kalau produk gak ketemu di DB (mungkin udah dihapus sebelumnya)
if (!$produk) {
    header('Location: produk.php?alert=not_found&type=warning');
    exit();
}

// ===== EKSEKUSI PENGHAPUSAN =====
try {
    // Hapus dari database dulu
    $stmt_hapus = $pdo->prepare("DELETE FROM produk WHERE id = :id");
    $stmt_hapus->execute([':id' => $id]);

    // Kalau berhasil hapus dari DB, baru hapus file gambar dari server
    // Urutan ini penting: DB dulu, baru file. Biar data selalu konsisten.
    if (!empty($produk['gambar'])) {
        $path_gambar = __DIR__ . '/../' . $produk['gambar'];
        if (file_exists($path_gambar)) {
            unlink($path_gambar);
            // Gak perlu panik kalau unlink gagal, yang penting data DB udah bersih
        }
    }

    // Redirect ke list dengan pesan sukses
    $nama_produk = urlencode($produk['nama']);
    header("Location: produk.php?alert=Produk+%22{$nama_produk}%22+berhasil+dihapus!&type=success");
    exit();

} catch (PDOException $e) {
    // Waduh, DB error. Redirect dengan pesan error
    header('Location: produk.php?alert=' . urlencode('Gagal hapus: ' . $e->getMessage()) . '&type=danger');
    exit();
}
