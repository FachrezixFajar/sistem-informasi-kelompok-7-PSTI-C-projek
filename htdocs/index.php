<?php
require_once __DIR__ . '/koneksi.php';

// Ambil informasi warung
$stmtInfo = $pdo->query('SELECT * FROM info_warung WHERE id = 1 LIMIT 1');
$warung = $stmtInfo->fetch();

if (!$warung) {
    $warung = [
        'nama'             => 'Pecel Lele 3 Putra',
        'slogan'           => 'Pecel Ayam, Pecel Lele, Mie & Aneka Minuman',
        'jam_buka'         => '17.00 – 00.00 WIB',
        'area_singkat'     => 'Labuhan Ratu, Kedaton',
        'alamat'           => 'Jl. Dakwah No.8, Labuhan Ratu, Kec. Kedaton, Kota Bandar Lampung',
        'cara_pesan'       => 'Silakan pilih menu di bawah, lalu sampaikan pesanan langsung kepada penjual.',
        'kontak_pesanan'   => '0821 7634 4537',
        'link_google_maps' => 'https://www.google.com/maps/search/?api=1&query=Pecel+Lele+3+Putra+Jl.+Dakwah+No.8+Labuhan+Ratu+Kedaton+Bandar+Lampung',
        'metode_bayar'     => 'Tunai, QRIS',
    ];
}

// Ambil daftar kategori
$stmtKat = $pdo->query('SELECT id, slug, nama FROM kategori ORDER BY urutan ASC, id ASC');
$kategoriRows = $stmtKat->fetchAll();

// Ambil daftar menu
$stmtMenu = $pdo->query(
    'SELECT m.id, m.kategori_id, k.slug AS kategori_slug, m.nama, m.deskripsi, m.harga, m.varian_text, m.gambar, m.tersedia, m.terlaris
     FROM menu m
     INNER JOIN kategori k ON k.id = m.kategori_id
     ORDER BY k.urutan ASC, m.urutan ASC, m.id ASC'
);
$menuRows = $stmtMenu->fetchAll();

// Siapkan struktur JSON untuk filter cepat di sisi klien (app.js)
$metodeBayarList = array_values(array_filter(array_map('trim', explode(',', (string)$warung['metode_bayar']))));

$kategoriPayload = array_map(function ($k) {
    return [
        'id'   => $k['slug'],
        'nama' => $k['nama'],
    ];
}, $kategoriRows);

$menuPayload = array_map(function ($m) {
    return [
        'id'        => 'menu-' . $m['id'],
        'kategori'  => $m['kategori_slug'],
        'nama'      => $m['nama'],
        'deskripsi' => $m['deskripsi'],
        'harga'     => (int)$m['harga'],
        'gambar'    => $m['gambar'],
        'tersedia'  => (bool)$m['tersedia'],
        'terlaris'  => (bool)$m['terlaris'],
        'varian'    => parseVarianText((string)$m['varian_text']),
    ];
}, $menuRows);

$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <meta name="theme-color" content="#FFFFFF" />
  <meta name="description" content="Daftar menu dan harga <?= e($warung['nama']) ?> — <?= e($warung['alamat']) ?>" />
  <title>Daftar Menu — <?= e($warung['nama']) ?></title>
  <link rel="icon" type="image/svg+xml" href="favicon.svg" />

  <!-- Google Fonts: DM Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&display=swap" rel="stylesheet" />

  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <div class="mobile-shell">
    <!-- GARIS AKSEN TIPIS -->
    <div class="top-accent" aria-hidden="true"></div>

    <!-- HEADER RINGKAS UNTUK LAYAR HP -->
    <header class="site-header">
      <div class="header-top">
        <div class="brand-logo" aria-hidden="true">
          <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="48" height="48" rx="10" fill="#991B1B"/>
            <rect x="3.5" y="3.5" width="41" height="41" rx="7.5" stroke="#FDE68A" stroke-opacity="0.5" stroke-width="1.2"/>
            <text x="24" y="30" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-weight="700" font-size="19" fill="#FFFFFF" letter-spacing="-0.5">3P</text>
          </svg>
        </div>

        <div class="brand-info">
          <h1 class="store-name"><?= e($warung['nama']) ?></h1>
          <p class="store-slogan"><?= e($warung['slogan']) ?></p>
        </div>

        <a href="<?= e($warung['link_google_maps']) ?>" target="_blank" rel="noopener" class="maps-icon-btn" aria-label="Buka lokasi di Google Maps" title="Lokasi Google Maps">
          <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/>
            <circle cx="12" cy="10" r="2.5"/>
          </svg>
          <span>Maps</span>
        </a>
      </div>

      <div class="store-meta-row">
        <span class="meta-chip">
          <svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="9"/>
            <polyline points="12 7 12 12 15 14"/>
          </svg>
          <span>Buka <?= e($warung['jam_buka']) ?></span>
        </span>
        <?php if (!empty($warung['area_singkat'])): ?>
          <span class="meta-dot" aria-hidden="true">•</span>
          <span class="meta-chip"><?= e($warung['area_singkat']) ?></span>
        <?php endif; ?>
      </div>
    </header>

    <!-- INFO SINGKAT CARA PESAN -->
    <div class="order-banner">
      <svg class="icon-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="10"/>
        <line x1="12" y1="16" x2="12" y2="12"/>
        <line x1="12" y1="8" x2="12.01" y2="8"/>
      </svg>
      <p><?= e($warung['cara_pesan']) ?></p>
    </div>

    <!-- KOLOM CARI & FILTER TERSEDIA -->
    <section class="toolbar-section" aria-label="Pencarian dan filter menu">
      <div class="search-field">
        <svg class="icon-sm search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="11" cy="11" r="7"/>
          <line x1="20" y1="20" x2="16.2" y2="16.2"/>
        </svg>
        <input
          type="search"
          id="search-input"
          placeholder="Cari pecel ayam, lele, mie..."
          autocomplete="off"
          enterkeyhint="search"
          aria-label="Cari menu"
        />
        <button type="button" id="clear-search" class="clear-btn hidden" aria-label="Hapus pencarian">
          <svg class="icon-xs" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="18" y1="6" x2="6" y2="18"/>
            <line x1="6" y1="6" x2="18" y2="18"/>
          </svg>
        </button>
      </div>

      <label class="available-toggle" for="only-available">
        <input type="checkbox" id="only-available" />
        <span>Tersedia saja</span>
      </label>
    </section>

    <!-- TAB KATEGORI RAMPING MENEMPEL DI ATAS -->
    <nav class="sticky-tabs" aria-label="Kategori menu">
      <div class="category-tabs" id="category-tabs" role="tablist">
        <!-- Diisi otomatis oleh app.js dari data MySQL -->
      </div>
    </nav>

    <!-- DAFTAR MENU -->
    <main class="menu-main" id="menu-container">
      <noscript>
        <div class="empty-state">
          <strong>Aktifkan JavaScript</strong>
          <p>Halaman ini memerlukan JavaScript untuk menampilkan filter menu interaktif.</p>
        </div>
      </noscript>
    </main>

    <!-- FOOTER -->
    <footer class="site-footer">
      <p class="footer-title"><?= e($warung['nama']) ?></p>
      <p class="footer-address"><?= e($warung['alamat']) ?></p>
      <?php if (!empty($warung['kontak_pesanan'])): ?>
        <p class="footer-contact">Info pesanan acara: <?= e($warung['kontak_pesanan']) ?></p>
      <?php endif; ?>
      <div class="payment-list">
        <?php foreach ($metodeBayarList as $metode): ?>
          <span class="payment-chip">Bayar: <?= e($metode) ?></span>
        <?php endforeach; ?>
      </div>
      <div class="footer-bottom-row">
        <p class="footer-note">Harga dan ketersediaan menu dapat berubah sewaktu-waktu.</p>
        <a href="login.php" class="admin-entry-link">Kelola Menu (Admin)</a>
      </div>
    </footer>
  </div>

  <!-- TOMBOL KEMBALI KE ATAS -->
  <button type="button" id="back-to-top" class="back-to-top hidden" aria-label="Kembali ke atas">
    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <polyline points="18 15 12 9 6 15"/>
    </svg>
  </button>

  <!-- BOTTOM SHEET DETAIL MENU -->
  <div class="sheet-backdrop hidden" id="detail-sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-title">
    <div class="sheet-panel">
      <div class="sheet-handle-bar" aria-hidden="true">
        <span class="sheet-handle"></span>
      </div>

      <div class="sheet-media" id="sheet-media"></div>

      <div class="sheet-body">
        <div class="sheet-head-row">
          <h2 class="sheet-title" id="sheet-title">Nama Menu</h2>
          <span class="sheet-status" id="sheet-status"></span>
        </div>

        <p class="sheet-desc" id="sheet-desc"></p>

        <div class="sheet-price-box" id="sheet-price-box"></div>

        <p class="sheet-hint">Sampaikan menu pilihan Anda langsung kepada penjual.</p>
      </div>

      <div class="sheet-footer">
        <button type="button" class="sheet-close-btn" id="close-sheet-btn">Tutup</button>
      </div>
    </div>
  </div>

  <!-- DATA DARI MYSQL UNTUK FILTER CEPAT -->
  <script>
    const KATEGORI_MENU = <?= json_encode($kategoriPayload, $jsonFlags) ?>;
    const DAFTAR_MENU = <?= json_encode($menuPayload, $jsonFlags) ?>;
  </script>
  <script src="app.js"></script>
</body>
</html>
