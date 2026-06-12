<?php

/**
 * Logic Pembayaran QRIS - Omah Uti
 * Menangani upload bukti pembayaran dari pembayaran.php
 */

require_once '../config/koneksi.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Validasi request harus POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['aksi']) || $_POST['aksi'] !== 'upload_bukti') {
    header('Location: index.php');
    exit();
}

// Ambil ID dari hidden input
$id_pesanan = intval($_POST['id'] ?? 0);
if ($id_pesanan <= 0) {
    header('Location: index.php');
    exit();
}

try {
    // Tarik data pesanan buat divalidasi dan buat pesan WA nanti
    $stmt = $pdo->prepare("SELECT p.*, pl.nama AS nama_pelanggan, pl.no_telp, pl.alamat FROM pesanan p LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id WHERE p.id = ? LIMIT 1");
    $stmt->execute([$id_pesanan]);
    $pesanan = $stmt->fetch();

    if (!$pesanan) {
        header('Location: index.php');
        exit();
    }

    $status_bayar = $pesanan['status_pembayaran'] ?? 'menunggu_bukti';

    // Kalau udah dikirim, lempar pesannya
    if ($status_bayar === 'bukti_dikirim') {
        $_SESSION['pesan'] = 'Bukti pembayaran sudah dikirim, admin sedang memverifikasi.';
        $_SESSION['status_msg'] = 'info';
        header('Location: pembayaran.php?id=' . $id_pesanan);
        exit();
    }

    // Validasi file upload
    if (!isset($_FILES['bukti_pembayaran']) || $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_NO_FILE) {
        throw new Exception('Pilih file bukti pembayaran dulu!');
    }

    if ($_FILES['bukti_pembayaran']['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Error pas nge-upload. Coba lagi yak.');
    }

    $file  = $_FILES['bukti_pembayaran'];
    $ext   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    // Cek format & ukuran
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp']) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'])) {
        throw new Exception('Format file nggak valid. Pake JPG, PNG, atau WEBP aja.');
    }

    if ($file['size'] > 3 * 1024 * 1024) {
        throw new Exception('Gede banget filenya ngab, maksimal 3MB ya.');
    }

    // Siapin folder
    $dir = '../assets/bukti_pembayaran/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $nama_file = 'bukti_' . $id_pesanan . '_' . time() . '.' . $ext;
    $path_full = $dir . $nama_file;

    // Gass upload & update DB
    if (move_uploaded_file($file['tmp_name'], $path_full)) {

        $pdo->prepare("UPDATE pesanan SET status_pembayaran='bukti_dikirim', bukti_pembayaran=? WHERE id=?")
            ->execute([$path_full, $id_pesanan]);

        // Hapus bukti lama (kalau user misal replace upload ulang)
        if (!empty($pesanan['bukti_pembayaran']) && file_exists($pesanan['bukti_pembayaran'])) {
            unlink($pesanan['bukti_pembayaran']);
        }

        // Siapin data detail buat pesan WA Admin
        $s = $pdo->prepare("SELECT dp.qty, dp.subtotal, pr.nama AS nama_produk FROM detail_pesanan dp LEFT JOIN produk pr ON dp.id_produk = pr.id WHERE dp.id_pesanan = ?");
        $s->execute([$id_pesanan]);
        $detail_pesanan = $s->fetchAll();

        $web_settings = $pdo->query("SELECT * FROM pengaturan_web LIMIT 1")->fetch() ?: [];
        $no_wa_admin  = preg_replace('/[^0-9]/', '', $web_settings['no_telp_admin'] ?? '');

        // Rangkai chat WA
        $kode = $pesanan['kode_unik'] ?? '#' . $id_pesanan;
        $wa_msg  = " *PESANAN BARU - Omah Uti*\n\n";
        $wa_msg .= "Kode Pesanan: *{$kode}*\n";
        $wa_msg .= "Pelanggan: *{$pesanan['nama_pelanggan']}*\n";
        $wa_msg .= "No. WA: {$pesanan['no_telp']}\n";
        $wa_msg .= "Alamat: {$pesanan['alamat']}\n\n";
        $wa_msg .= "*Pesanan:*\n";
        foreach ($detail_pesanan as $d) {
            $wa_msg .= "- {$d['qty']}× {$d['nama_produk']} = Rp " . number_format($d['subtotal'], 0, ',', '.') . "\n";
        }
        $wa_msg .= "\n*Total: Rp " . number_format($pesanan['total_belanja'], 0, ',', '.') . "*\n";
        $wa_msg .= " Bukti udah diupload. Tolong dicek ngab! ";

        $url_wa = 'https://wa.me/' . $no_wa_admin . '?text=' . urlencode($wa_msg);

        // Sukses? Lanjut ke konfirmasi
        header('Location: ../konfirmasi_pembayaran.php?id=' . $id_pesanan . '&wa=' . urlencode($url_wa));
        exit();
    } else {
        throw new Exception('Gagal mindahin file upload. Cek permission folder.');
    }
} catch (Exception $e) {
    // Kalau ada error (file kepedean, ekstensi salah, dll) lempar balik via session
    $_SESSION['pesan'] = $e->getMessage();
    $_SESSION['status_msg'] = 'danger';
    header('Location: pembayaran.php?id=' . $id_pesanan);
    exit();
}
