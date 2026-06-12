# Alur Bisnis Omah Uti - Flow Diagram

## Alur Pelanggan
```
katalog.php
    ↓ (klik Tambah ke Keranjang)
keranjang.php  [Session PHP]
    ↓ (klik Lanjut Checkout)
checkout.php   [isi data diri]
    ↓ (submit → pesanan tersimpan ke DB)
pembayaran.php [scan QRIS + upload bukti]
    ↓ (upload bukti)
konfirmasi_pembayaran.php
    ↓ (link WA otomatis ke admin)
[tunggu verifikasi admin]
    ↓
status_pesanan.php [pantau status]
```

## Alur Admin
```
Login → admin/index.php (Dashboard)
    ├── admin/produk.php    → Kelola produk
    ├── admin/kategori.php  → Kelola kategori
    ├── admin/pesanan.php   → Verifikasi bayar + update status
    └── admin/pengaturan.php → Upload QRIS + set WA admin
```

## Tabel Database
- pelanggan      → data pembeli
- pesanan        → header pesanan (status, total, bukti bayar)
- detail_pesanan → item per pesanan
- produk         → katalog produk
- kategori_produk → kategori produk
- pengaturan_web → config toko (nomor WA admin, gambar QRIS)
