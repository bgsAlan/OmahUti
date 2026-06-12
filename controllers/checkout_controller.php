<?php

/**
 * Logic Checkout - Omah Uti
 * Menangani POST data dari checkout.php
 */

require_once '../config/koneksi.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Kalau user maksa akses lewat URL tanpa submit form, tendang balik
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit();
}

// Fungsi generate kode unik
function generateKodeUnik(PDO $pdo): string
{
    $prefix = 'OU-' . date('Ymd') . '-';
    $chars  = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // Tanpa karakter yang mirip (0/O, 1/I)
    do {
        $kode = $prefix . substr(str_shuffle($chars), 0, 5);
        $cek  = $pdo->prepare("SELECT id FROM pesanan WHERE kode_unik = ? LIMIT 1");
        $cek->execute([$kode]);
    } while ($cek->fetchColumn());
    return $kode;
}

// Ambil inputan user
$nama_pelanggan = trim($_POST['nama_pelanggan'] ?? '');
$no_telp        = trim($_POST['no_telp_pelanggan'] ?? '');
$alamat         = trim($_POST['alamat_pelanggan'] ?? '');
$catatan        = trim($_POST['catatan'] ?? '');

$errors = [];
if (empty($nama_pelanggan)) $errors[] = 'Nama lengkap wajib diisi.';
if (empty($no_telp))        $errors[] = 'Nomor WhatsApp wajib diisi.';
if (empty($alamat))         $errors[] = 'Alamat pengiriman wajib diisi.';

// Kalau ada error, lempar balik ke halaman checkout bawa pesan error & data lama
if (!empty($errors)) {
    $_SESSION['pesan_error'] = '• ' . implode('<br>• ', $errors);
    $_SESSION['old_input'] = $_POST; // Biar user ga capek ngetik ulang
    header('Location: checkout.php');
    exit();
}

// Lanjut masukin ke Database kalau validasi aman
try {
    $pdo->beginTransaction();

    // 1. Simpan pelanggan
    $pdo->prepare("INSERT INTO pelanggan (nama, alamat, no_telp) VALUES (?,?,?)")
        ->execute([$nama_pelanggan, $alamat, $no_telp]);
    $id_pelanggan = $pdo->lastInsertId();

    // 2. Hitung ulang total dari session (anti cheat)
    $total_verified = array_sum(array_map(fn($i) => $i['harga'] * $i['qty'], $_SESSION['keranjang']));

    // 3. Generate kode unik pesanan
    $kode_unik = generateKodeUnik($pdo);

    // 4. Buat pesanan
    $pdo->prepare(
        "INSERT INTO pesanan (kode_unik, id_pelanggan, tanggal_pesan, status_pesanan, status_pembayaran, metode_bayar, catatan_pelanggan, total_belanja)
         VALUES (?, ?, NOW(), 'menunggu', 'menunggu_bukti', 'qris', ?, ?)"
    )->execute([$kode_unik, $id_pelanggan, $catatan ?: null, $total_verified]);
    $id_pesanan = $pdo->lastInsertId();

    // 5. Simpan detail item
    $stmt_detail = $pdo->prepare("INSERT INTO detail_pesanan (id_pesanan, id_produk, qty, subtotal) VALUES (?,?,?,?)");
    foreach ($_SESSION['keranjang'] as $item) {
        $stmt_detail->execute([$id_pesanan, $item['id'], $item['qty'], $item['harga'] * $item['qty']]);
    }

    $pdo->commit();

    // 6. Simpan ke session buat halaman pembayaran
    $_SESSION['checkout_id_pesanan'] = $id_pesanan;
    $_SESSION['checkout_kode_unik']  = $kode_unik;
    $_SESSION['checkout_total']      = $total_verified;
    $_SESSION['checkout_nama']       = $nama_pelanggan;
    $_SESSION['checkout_no_wa']      = $no_telp;
    $_SESSION['keranjang']           = []; // Kosongin cart

    // Berhasil? Gass ke halaman pembayaran
    header('Location: ../pembayaran.php?id=' . $id_pesanan);
    exit();
} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['pesan_error'] = '🚨 Gagal memproses pesanan: ' . $e->getMessage();
    $_SESSION['old_input'] = $_POST;
    header('Location: checkout.php');
    exit();
}
