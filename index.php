<?php

// Load koneksi database
require_once 'config/koneksi.php';

// Load Header (otomatis load Bootstrap & FontAwesome)
require_once 'includes/header.php';
?>

<!-- 1. HERO SECTION (Bikin Kesan Pertama yang Hangat) -->
<section class="hero-section py-5 d-flex align-items-center" style="background: linear-gradient(135deg, #F8F1EB 0%, #FAF6F0 100%); min-height: 70vh;">
    <div class="container py-lg-5">
        <div class="row align-items-center g-5">
            <!-- Teks Hero -->
            <div class="col-lg-6">
                <span class="badge px-3 py-2 rounded-pill mb-3" style="background-color: rgba(141, 91, 76, 0.1); color: var(--primary-color); font-weight: 600; font-size: 0.9rem;">
                    Sugeng Rawuh di Omah Uti
                </span>
                <h1 class="display-4 font-serif fw-bold text-dark mb-3" style="line-height: 1.2; color: var(--dark-color) !important;">
                    Kehangatan & Kelezatan <br>
                    <span style="color: var(--primary-color);">Resep Asli Rumah Nenek</span>
                </h1>
                <p class="lead text-muted mb-4" style="font-size: 1.1rem;">
                    Kami menyajikan aneka hidangan, kue tradisional, dan produk kerajinan berkualitas yang dibuat dengan penuh kasih sayang, layaknya masakan hangat di rumah nenek sendiri.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#katalog" class="btn btn-lg px-4 py-3 text-white fw-bold shadow-sm" style="background-color: var(--primary-color); border-radius: 12px; transition: all 0.3s ease;">
                        <i class="fa-solid fa-cookie-bite me-2"></i> Lihat Produk Kami
                    </a>
                    <a href="#tentang" class="btn btn-lg btn-outline-dark px-4 py-3 fw-bold" style="border-radius: 12px; transition: all 0.3s ease;">
                        Kenali Omah Uti <i class="fa-solid fa-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>

            <!-- Gambar Hero (Ilustrasi / Mockup yang cakep) -->
            <div class="col-lg-6">
                <div class="position-relative text-center">
                    <!-- Ornamen Dekoratif di Belakang Gambar -->
                    <div class="position-absolute translate-middle-x top-50 start-50 rounded-circle" style="width: 85%; height: 85%; background: var(--accent-color); opacity: 0.15; filter: blur(50px); z-index: 1;"></div>
                    <!-- Gambar Banner Mockup/Placeholder -->
                    <div class="position-relative" style="z-index: 2;">
                        <img src="https://images.unsplash.com/photo-1509440159596-0249088772ff?q=80&w=600&auto=format&fit=crop"
                            alt="Hidangan Tradisional Hangat"
                            class="img-fluid rounded-4 shadow-lg border border-4 border-white"
                            style="max-height: 450px; width: 100%; object-fit: cover;">

                        <!-- Floating Card 1: Tombol ke Keranjang -->
                        <div class="position-absolute bottom-0 start-0 bg-white p-3 rounded-4 shadow-lg mb-4 ms-3 d-flex align-items-center gap-3 border border-light" style="max-width: 250px;">
                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; font-size: 1.5rem;">
                                <i class="fa-solid fa-shopping-cart"></i>
                            </div>
                            <div class="text-start">
                                <h6 class="mb-0 fw-bold" style="font-size: 0.9rem;">Keranjangmu</h6>
                                <p class="text-muted mb-0" style="font-size: 0.75rem;">Lihat & Checkout Pesananmu!</p>
                            </div>
                            <a href="keranjang.php" class="stretched-link"></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. LACAK PESANAN -->
<section id="lacak" class="py-4 py-lg-5" style="background: linear-gradient(135deg,#2C1810 0%,#4A2C1A 100%);">
    <div class="container">
        <div class="row align-items-center g-4 justify-content-center">

            <!-- Teks kiri -->
            <div class="col-12 col-lg-5 text-center text-lg-start">
                <span class="badge rounded-pill px-3 py-2 mb-3 d-inline-block"
                      style="background:rgba(244,198,127,0.2);color:#F4C67F;font-size:0.8rem;">
                    <i class="fa-solid fa-location-dot me-1"></i> Real-time Tracking
                </span>
                <h2 class="fw-bold text-white mb-3" style="font-family:'Playfair Display',serif; font-size:clamp(1.4rem,4vw,2rem); line-height:1.25;">
                    Pantau Pesananmu<br>
                    <span style="color:#F4C67F;">Kapan Saja, Di Mana Saja</span>
                </h2>
                <p class="mb-0" style="color:rgba(255,255,255,0.65); font-size:0.9rem; max-width:380px;">
                    Masukkan kode unik pesananmu dan lihat statusnya secara langsung — dari diproses sampai dikirim ke tanganmu!
                </p>
            </div>

            <!-- Form Lacak kanan -->
            <div class="col-12 col-md-8 col-lg-5">
                <div class="card border-0 rounded-4 p-3 p-sm-4" style="background:rgba(255,255,255,0.07);backdrop-filter:blur(8px);border:1px solid rgba(255,255,255,0.1)!important;">
                    <h6 class="fw-bold mb-3 text-white">
                        <i class="fa-solid fa-magnifying-glass me-2" style="color:#F4C67F;"></i>Cek Status Pesanan
                    </h6>
                    <form action="status_pesanan.php" method="GET">
                        <div class="mb-3">
                            <label class="form-label text-white-50 small mb-1">Kode Pesanan</label>
                            <input type="text" name="kode" class="form-control rounded-3 border-0 fw-semibold"
                                   placeholder="OU-20260610-A3F7K"
                                   class="track-input" style="background:rgba(255,255,255,0.12);color:#fff;font-size:0.9rem;padding:11px 14px;letter-spacing:0.04em;"
                                   required>
                            <div class="mt-1" style="font-size:0.72rem;color:rgba(255,255,255,0.45);">
                                Kode ada di halaman konfirmasi & WhatsApp kamu
                            </div>
                        </div>
                        <button type="submit" class="btn w-100 fw-bold rounded-3"
                                style="background:linear-gradient(135deg,#F4C67F,#E29578);color:#2C1810;padding:11px;font-size:0.9rem;">
                            <i class="fa-solid fa-search me-2"></i>Lacak Sekarang
                        </button>
                    </form>

                    <!-- Contoh kode formatnya -->
                    <div class="mt-3 pt-3 border-top" style="border-color:rgba(255,255,255,0.1)!important;">
                        <small style="color:rgba(255,255,255,0.45);font-size:0.72rem;">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            Format: <code style="color:#F4C67F;background:rgba(244,198,127,0.1);padding:1px 5px;border-radius:4px;">OU-TANGGAL-KODE5HURUF</code>
                        </small>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- 2. KEUNGGULAN (Kenapa Harus Omah Uti?) -->
<section class="py-5 bg-white">
    <div class="container py-lg-4">
        <div class="text-center max-width-600 mx-auto mb-5">
            <h2 class="font-serif fw-bold mb-2">Mengapa Memilih Kami?</h2>
            <p class="text-muted">Setiap sajian dan produk memiliki cerita dan ketulusan tersendiri.</p>
        </div>

        <div class="row g-4 text-center">
            <!-- Keunggulan 1 -->
            <div class="col-md-4">
                <div class="p-4 rounded-4" style="background-color: var(--secondary-color); transition: transform 0.3s ease;">
                    <div class="bg-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-4 shadow-sm" style="width: 70px; height: 70px;">
                        <i class="fa-solid fa-seedling text-success fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Bahan Pilihan</h5>
                    <p class="text-muted mb-0" style="font-size: 0.9rem;">Kami menggunakan bahan baku segar, alami tanpa pengawet buatan demi kualitas rasa terbaik.</p>
                </div>
            </div>

            <!-- Keunggulan 2 -->
            <div class="col-md-4">
                <div class="p-4 rounded-4" style="background-color: var(--secondary-color); transition: transform 0.3s ease;">
                    <div class="bg-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-4 shadow-sm" style="width: 70px; height: 70px;">
                        <i class="fa-solid fa-kitchen-set text-warning fs-3" style="color: var(--primary-color) !important;"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Resep Warisan</h5>
                    <p class="text-muted mb-0" style="font-size: 0.9rem;">Diproses secara tradisional mengikuti resep turun-temurun dari Uti tercinta.</p>
                </div>
            </div>

            <!-- Keunggulan 3 -->
            <div class="col-md-4">
                <div class="p-4 rounded-4" style="background-color: var(--secondary-color); transition: transform 0.3s ease;">
                    <div class="bg-white rounded-circle d-flex align-items-center justify-content-center mx-auto mb-4 shadow-sm" style="width: 70px; height: 70px;">
                        <i class="fa-solid fa-truck-fast text-info fs-3"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Pemesanan Mudah</h5>
                    <p class="text-muted mb-0" style="font-size: 0.9rem;">Tinggal pilih produk kesukaanmu, pesan via WhatsApp, langsung diantar ke depan rumah.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 3. KATALOG PRODUK (Dinamis / Placeholder) -->
<section id="katalog" class="py-5" style="background-color: #FAF6F0;">
    <div class="container py-lg-4">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-5">
            <div>
                <span class="text-uppercase fw-bold text-muted small tracking-wider">Cicipi Kelezatannya</span>
                <h2 class="font-serif fw-bold mb-0 mt-1">Katalog Produk Pilihan</h2>
            </div>
            <a href="katalog.php" class="btn text-white fw-semibold px-4 py-2 mt-3 mt-md-0" style="background-color: var(--primary-color); border-radius: 8px;">
                Semua Produk <i class="fa-solid fa-arrow-right ms-2"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php
            // Coba ambil data produk dari database
            $produk_ditemukan = false;
            if (isset($pdo)) {
                try {
                    $stmt_produk = $pdo->query("SELECT p.*, k.nama AS nama_kategori FROM produk p LEFT JOIN kategori_produk k ON p.id_kategori = k.id WHERE p.status = 'aktif' LIMIT 3");
                    $daftar_produk = $stmt_produk->fetchAll();

                    if (count($daftar_produk) > 0) {
                        $produk_ditemukan = true;
                        foreach ($daftar_produk as $produk) {
                            $harga_format = "Rp " . number_format($produk['harga'], 0, ',', '.');
                            $gambar = $produk['gambar'] ?: 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?q=80&w=400';
            ?>
                            <div class="col-lg-3 col-md-6">
                                <div class="card border-0 shadow-sm h-100 rounded-4 overflow-hidden product-card" style="transition: all 0.3s ease;">
                                    <div class="position-relative" style="height: 220px; overflow: hidden;">
                                        <img src="<?= htmlspecialchars($gambar) ?>" class="card-img-top w-100 h-100" style="object-fit: cover; transition: transform 0.3s ease;" alt="<?= htmlspecialchars($produk['nama']) ?>">
                                        <span class="position-absolute top-0 end-0 bg-warning text-dark px-3 py-1 m-3 rounded-pill fw-semibold shadow-sm" style="font-size: 0.8rem;">
                                            <?= htmlspecialchars($produk['nama_kategori'] ?: 'Kategori') ?>
                                        </span>
                                    </div>
                                    <div class="card-body p-4 d-flex flex-column">
                                        <h5 class="card-title fw-bold mb-2 text-dark"><?= htmlspecialchars($produk['nama']) ?></h5>
                                        <p class="card-text text-muted mb-4 flex-grow-1" style="font-size: 0.85rem;">
                                            <?= htmlspecialchars(substr($produk['deskripsi'], 0, 85)) ?><?= strlen($produk['deskripsi']) > 85 ? '...' : '' ?>
                                        </p>
                                        <div class="d-flex align-items-center justify-content-between mt-auto">
                                            <span class="fs-5 fw-bold text-color-primary" style="color: var(--primary-color);"><?= $harga_format ?></span>

                                            <button class="btn btn-success btn-sm rounded-pill px-3 fw-semibold add-to-cart-btn" data-id="<?= $produk["id"] ?>" data-nama="<?= htmlspecialchars($produk["nama"]) ?>" data-harga="<?= $produk["harga"] ?>">
                                                <i class="fa-solid fa-cart-plus me-1"></i> Pesan
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    <?php
                        }
                    }
                } catch (PDOException $e) {
                    // Fail-silent, biarkan placeholder berjalan
                }
            }
            ?>

        <!-- Tombol Lanjut ke Keranjang (muncul jika ada item di keranjang) -->
        <div class="text-center mt-5">
            <a href="keranjang.php" class="btn btn-lg fw-bold rounded-pill shadow-sm d-none" id="btnLanjutKeranjang" style="background-color: var(--accent-color); color: #ffffff;">
                <i class="fa-solid fa-shopping-cart me-2"></i> Lihat Keranjang <span class="badge bg-white text-primary ms-2" id="jumlahKeranjang">0</span>
            </a>
        </div>
    </div>
</section>


<!-- 4. TENTANG KAMI (Statis & Hangat) -->
<section id="tentang" class="py-5 bg-white">
    <div class="container py-lg-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 order-2 order-lg-1">
                <img src="https://images.unsplash.com/photo-1556910103-1c02745aae4d?q=80&w=600&auto=format&fit=crop"
                    class="img-fluid rounded-4 shadow-lg border border-4 border-white"
                    style="max-height: 400px; width: 100%; object-fit: cover;"
                    alt="Dapur Omah Uti">
            </div>
            <div class="col-lg-6 order-1 order-lg-2">
                <span class="text-uppercase fw-bold text-muted small tracking-wider">Mengenal Lebih Dekat</span>
                <h2 class="font-serif fw-bold text-dark mb-4 mt-1">Kisah Hangat Di Balik Omah Uti</h2>
                <p class="text-muted mb-3" style="font-size: 0.95rem;">
                    Berawal dari kegemaran Uti (Nenek kami tercinta) yang gemar menyajikan camilan manis dan lauk pauk hangat setiap kali anak cucunya berkumpul, kami sadar bahwa makanan adalah pengikat rindu terbaik.
                </p>
                <p class="text-muted mb-4" style="font-size: 0.95rem;">
                    Kini, lewat <strong>Omah Uti</strong>, kami ingin membagikan kehangatan rumah tersebut ke meja makan Anda. Melalui resep warisan asli yang terjaga orisinalitasnya dan ketulusan dalam pembuatannya, setiap gigitan adalah rasa kangen rumah yang terobati.
                </p>
                <div class="border-start border-4 ps-3 py-1 mb-4" style="border-color: var(--primary-color) !important;">
                    <p class="fst-italic text-dark-50 mb-0">
                        "Bukan sekadar makanan, tapi tentang rasa sayang yang tak pernah luntur seiring waktu."
                    </p>
                    <small class="fw-bold text-dark">— Uti Tercinta</small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Custom styling buat interaksi hover kartu produk -->
<style>
    .card-product-hover:hover {
        transform: translateY(-8px);
        box-shadow: 0 10px 25px rgba(141, 91, 76, 0.15) !important;
    }
</style>

<?php
// Load Footer 
require_once 'includes/footer.php';
?>