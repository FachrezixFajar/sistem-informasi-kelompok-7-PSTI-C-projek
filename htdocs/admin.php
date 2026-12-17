<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/auth.php';

requireAdminLogin();

// Helper upload gambar aman ke folder images/
function handleImageUpload(array $file, string $currentPath = ''): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => $currentPath];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Gagal mengunggah gambar (kode error: ' . $file['error'] . ').'];
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Ukuran foto maksimal 2 MB agar halaman cepat dimuat di HP.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'error' => 'Format foto harus JPG, PNG, atau WebP.'];
    }

    $imgInfo = @getimagesize($file['tmp_name']);
    if ($imgInfo === false) {
        return ['ok' => false, 'error' => 'File yang diunggah bukan gambar yang valid.'];
    }

    $uploadDir = __DIR__ . '/images';
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }

    $baseSlug = preg_replace('/[^a-z0-9]+/', '-', strtolower(pathinfo($file['name'], PATHINFO_FILENAME)));
    $baseSlug = trim((string)$baseSlug, '-');
    if ($baseSlug === '') {
        $baseSlug = 'menu';
    }
    $newFileName = $baseSlug . '-' . time() . '.' . $ext;
    $targetAbs = $uploadDir . '/' . $newFileName;

    if (!move_uploaded_file($file['tmp_name'], $targetAbs)) {
        return ['ok' => false, 'error' => 'Tidak dapat menyimpan file ke folder images/. Pastikan izin folder sudah benar.'];
    }

    return ['ok' => true, 'path' => 'images/' . $newFileName];
}

// =========================================================================
// PROSES POST (CRUD MENU, TOGGLE STOK, EDIT INFO WARUNG, GANTI PASSWORD)
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlash('error', 'Token keamanan tidak valid. Silakan ulangi aksi Anda.');
        header('Location: admin.php');
        exit;
    }

    $action = (string)($_POST['action'] ?? '');

    // 1. Toggle cepat status Tersedia / Habis
    if ($action === 'toggle_status') {
        $menuId = (int)($_POST['menu_id'] ?? 0);
        if ($menuId > 0) {
            $stmt = $pdo->prepare('UPDATE menu SET tersedia = IF(tersedia = 1, 0, 1) WHERE id = ?');
            $stmt->execute([$menuId]);
            setFlash('success', 'Status ketersediaan menu berhasil diperbarui.');
        }
        header('Location: admin.php?tab=menu');
        exit;
    }

    // 2. Tambah menu baru
    if ($action === 'create_menu') {
        $kategoriId = (int)($_POST['kategori_id'] ?? 0);
        $nama       = trim((string)($_POST['nama'] ?? ''));
        $deskripsi  = trim((string)($_POST['deskripsi'] ?? ''));
        $harga      = (int)preg_replace('/[^0-9]/', '', (string)($_POST['harga'] ?? '0'));
        $varianText = trim((string)($_POST['varian_text'] ?? ''));
        $gambarText = trim((string)($_POST['gambar_manual'] ?? ''));
        $tersedia   = isset($_POST['tersedia']) ? 1 : 0;
        $terlaris   = isset($_POST['terlaris']) ? 1 : 0;
        $urutan     = (int)($_POST['urutan'] ?? 0);

        if ($nama === '' || $kategoriId <= 0) {
            setFlash('error', 'Nama menu dan kategori wajib diisi.');
            header('Location: admin.php?tab=tambah');
            exit;
        }

        $upload = handleImageUpload($_FILES['foto_file'] ?? [], $gambarText);
        if (!$upload['ok']) {
            setFlash('error', $upload['error']);
            header('Location: admin.php?tab=tambah');
            exit;
        }

        $stmt = $pdo->prepare(
            'INSERT INTO menu (kategori_id, nama, deskripsi, harga, varian_text, gambar, tersedia, terlaris, urutan)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $kategoriId, $nama, $deskripsi, $harga, $varianText,
            $upload['path'], $tersedia, $terlaris, $urutan
        ]);

        setFlash('success', 'Menu "' . $nama . '" berhasil ditambahkan.');
        header('Location: admin.php?tab=menu');
        exit;
    }

    // 3. Perbarui menu
    if ($action === 'update_menu') {
        $menuId     = (int)($_POST['menu_id'] ?? 0);
        $kategoriId = (int)($_POST['kategori_id'] ?? 0);
        $nama       = trim((string)($_POST['nama'] ?? ''));
        $deskripsi  = trim((string)($_POST['deskripsi'] ?? ''));
        $harga      = (int)preg_replace('/[^0-9]/', '', (string)($_POST['harga'] ?? '0'));
        $varianText = trim((string)($_POST['varian_text'] ?? ''));
        $gambarText = trim((string)($_POST['gambar_manual'] ?? ''));
        $tersedia   = isset($_POST['tersedia']) ? 1 : 0;
        $terlaris   = isset($_POST['terlaris']) ? 1 : 0;
        $urutan     = (int)($_POST['urutan'] ?? 0);

        if ($menuId <= 0 || $nama === '' || $kategoriId <= 0) {
            setFlash('error', 'Data menu tidak lengkap.');
            header('Location: admin.php?tab=menu');
            exit;
        }

        $upload = handleImageUpload($_FILES['foto_file'] ?? [], $gambarText);
        if (!$upload['ok']) {
            setFlash('error', $upload['error']);
            header('Location: admin.php?tab=edit&id=' . $menuId);
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE menu
             SET kategori_id = ?, nama = ?, deskripsi = ?, harga = ?, varian_text = ?,
                 gambar = ?, tersedia = ?, terlaris = ?, urutan = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $kategoriId, $nama, $deskripsi, $harga, $varianText,
            $upload['path'], $tersedia, $terlaris, $urutan, $menuId
        ]);

        setFlash('success', 'Perubahan pada menu "' . $nama . '" berhasil disimpan.');
        header('Location: admin.php?tab=menu');
        exit;
    }

    // 4. Hapus menu
    if ($action === 'delete_menu') {
        $menuId = (int)($_POST['menu_id'] ?? 0);
        if ($menuId > 0) {
            $stmt = $pdo->prepare('DELETE FROM menu WHERE id = ?');
            $stmt->execute([$menuId]);
            setFlash('success', 'Menu berhasil dihapus dari daftar.');
        }
        header('Location: admin.php?tab=menu');
        exit;
    }

    // 5. Simpan info warung (termasuk jam buka)
    if ($action === 'update_warung') {
        $nama           = trim((string)($_POST['nama'] ?? ''));
        $slogan         = trim((string)($_POST['slogan'] ?? ''));
        $jamBuka        = trim((string)($_POST['jam_buka'] ?? ''));
        $areaSingkat    = trim((string)($_POST['area_singkat'] ?? ''));
        $alamat         = trim((string)($_POST['alamat'] ?? ''));
        $caraPesan      = trim((string)($_POST['cara_pesan'] ?? ''));
        $kontakPesanan  = trim((string)($_POST['kontak_pesanan'] ?? ''));
        $linkMaps       = trim((string)($_POST['link_google_maps'] ?? ''));
        $metodeBayar    = trim((string)($_POST['metode_bayar'] ?? ''));

        if ($nama === '' || $jamBuka === '') {
            setFlash('error', 'Nama warung dan jam buka wajib diisi.');
            header('Location: admin.php?tab=warung');
            exit;
        }

        $stmt = $pdo->prepare(
            'UPDATE info_warung
             SET nama = ?, slogan = ?, jam_buka = ?, area_singkat = ?, alamat = ?,
                 cara_pesan = ?, kontak_pesanan = ?, link_google_maps = ?, metode_bayar = ?
             WHERE id = 1'
        );
        $stmt->execute([
            $nama, $slogan, $jamBuka, $areaSingkat, $alamat,
            $caraPesan, $kontakPesanan, $linkMaps, $metodeBayar
        ]);

        setFlash('success', 'Informasi warung & jam buka berhasil diperbarui.');
        header('Location: admin.php?tab=warung');
        exit;
    }

    // 6. Ganti password admin
    if ($action === 'update_password') {
        $oldPass     = (string)($_POST['old_password'] ?? '');
        $newPass     = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if (strlen($newPass) < 6) {
            setFlash('error', 'Password baru minimal 6 karakter.');
            header('Location: admin.php?tab=akun');
            exit;
        }
        if ($newPass !== $confirmPass) {
            setFlash('error', 'Konfirmasi password baru tidak cocok.');
            header('Location: admin.php?tab=akun');
            exit;
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['admin_id']]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($oldPass, (string)$row['password_hash'])) {
            setFlash('error', 'Password lama yang Anda masukkan salah.');
            header('Location: admin.php?tab=akun');
            exit;
        }

        $newHash = password_hash($newPass, PASSWORD_DEFAULT);
        $up = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $up->execute([$newHash, $_SESSION['admin_id']]);

        setFlash('success', 'Password admin berhasil diubah.');
        header('Location: admin.php?tab=akun');
        exit;
    }
}

// =========================================================================
// AMBIL DATA UNTUK TAMPILAN
// =========================================================================
$tab = (string)($_GET['tab'] ?? 'menu');
$allowedTabs = ['menu', 'tambah', 'edit', 'warung', 'akun'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'menu';
}

$kategoriList = $pdo->query('SELECT id, slug, nama FROM kategori ORDER BY urutan ASC, id ASC')->fetchAll();
$warung = $pdo->query('SELECT * FROM info_warung WHERE id = 1 LIMIT 1')->fetch();

$menuList = $pdo->query(
    'SELECT m.*, k.nama AS kategori_nama
     FROM menu m
     INNER JOIN kategori k ON k.id = m.kategori_id
     ORDER BY k.urutan ASC, m.urutan ASC, m.id ASC'
)->fetchAll();

$totalMenu = count($menuList);
$totalTersedia = 0;
foreach ($menuList as $item) {
    if ((int)$item['tersedia'] === 1) {
        $totalTersedia++;
    }
}
$totalHabis = $totalMenu - $totalTersedia;

$editItem = null;
if ($tab === 'edit') {
    $editId = (int)($_GET['id'] ?? 0);
    $stmtEdit = $pdo->prepare('SELECT * FROM menu WHERE id = ? LIMIT 1');
    $stmtEdit->execute([$editId]);
    $editItem = $stmtEdit->fetch();
    if (!$editItem) {
        setFlash('error', 'Menu yang dipilih tidak ditemukan.');
        header('Location: admin.php?tab=menu');
        exit;
    }
}

$flash = getFlash();
$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panel Admin — <?= e($warung['nama'] ?? 'Pecel Lele 3 Putra') ?></title>
  <link rel="icon" type="image/svg+xml" href="favicon.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="admin.css" />
</head>
<body>
  <div class="top-accent" aria-hidden="true"></div>

  <header class="admin-header">
    <div class="admin-container header-bar">
      <div class="header-brand">
        <div class="brand-logo-sm" aria-hidden="true">
          <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="48" height="48" rx="10" fill="#991B1B"/>
            <rect x="3.5" y="3.5" width="41" height="41" rx="7.5" stroke="#FDE68A" stroke-opacity="0.5" stroke-width="1.2"/>
            <text x="24" y="30" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-weight="700" font-size="19" fill="#FFFFFF" letter-spacing="-0.5">3P</text>
          </svg>
        </div>
        <div>
          <strong class="brand-title"><?= e($warung['nama'] ?? 'Pecel Lele 3 Putra') ?></strong>
          <span class="brand-sub">Panel Pengelola</span>
        </div>
      </div>

      <div class="header-actions">
        <a href="index.php" target="_blank" rel="noopener" class="btn-outline btn-sm">Lihat Menu</a>
        <a href="logout.php" class="btn-ghost btn-sm">Keluar</a>
      </div>
    </div>

    <nav class="admin-nav" aria-label="Menu admin">
      <div class="admin-container nav-tabs">
        <a href="admin.php?tab=menu" class="nav-tab <?= ($tab === 'menu' || $tab === 'tambah' || $tab === 'edit') ? 'active' : '' ?>">Daftar Menu</a>
        <a href="admin.php?tab=warung" class="nav-tab <?= $tab === 'warung' ? 'active' : '' ?>">Info Warung &amp; Jam Buka</a>
        <a href="admin.php?tab=akun" class="nav-tab <?= $tab === 'akun' ? 'active' : '' ?>">Akun Admin</a>
      </div>
    </nav>
  </header>

  <main class="admin-container admin-main">
    <?php if ($flash): ?>
      <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?>" role="status">
        <?= e($flash['message']) ?>
      </div>
    <?php endif; ?>

    <!-- ===================================================================
         TAB 1: DAFTAR MENU & TOGGLE STOK
         =================================================================== -->
    <?php if ($tab === 'menu'): ?>
      <section class="stats-grid" aria-label="Ringkasan stok menu">
        <div class="stat-card">
          <span class="stat-label">Total Menu</span>
          <strong class="stat-value"><?= $totalMenu ?></strong>
        </div>
        <div class="stat-card">
          <span class="stat-label">Tersedia</span>
          <strong class="stat-value stat-green"><?= $totalTersedia ?></strong>
        </div>
        <div class="stat-card">
          <span class="stat-label">Stok Habis</span>
          <strong class="stat-value stat-muted"><?= $totalHabis ?></strong>
        </div>
      </section>

      <div class="section-head">
        <div>
          <h1 class="section-title">Daftar Menu</h1>
          <p class="section-sub">Ketuk tombol status untuk mengubah ketersediaan hari ini secara langsung.</p>
        </div>
        <a href="admin.php?tab=tambah" class="btn-primary">+ Tambah Menu</a>
      </div>

      <?php if (empty($menuList)): ?>
        <div class="panel empty-box">
          <p>Belum ada menu di database. Klik <strong>+ Tambah Menu</strong> untuk memulai.</p>
        </div>
      <?php else: ?>
        <div class="panel menu-admin-list">
          <?php foreach ($menuList as $item): ?>
            <?php $isReady = (int)$item['tersedia'] === 1; ?>
            <div class="admin-menu-row <?= $isReady ? '' : 'is-soldout' ?>">
              <div class="row-left">
                <div class="row-thumb">
                  <?php if (!empty($item['gambar'])): ?>
                    <img src="<?= e($item['gambar']) ?>" alt="<?= e($item['nama']) ?>" onerror="this.style.display='none'" />
                  <?php endif; ?>
                </div>
                <div class="row-info">
                  <div class="row-title-line">
                    <strong><?= e($item['nama']) ?></strong>
                    <span class="cat-pill"><?= e($item['kategori_nama']) ?></span>
                    <?php if ((int)$item['terlaris'] === 1): ?>
                      <span class="fav-pill">Favorit</span>
                    <?php endif; ?>
                  </div>
                  <div class="row-price-line">
                    <span class="price-text"><?= formatRupiah($item['harga']) ?></span>
                    <?php if (!empty($item['varian_text'])): ?>
                      <span class="varian-meta">• <?= e($item['varian_text']) ?></span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>

              <div class="row-actions">
                <form method="POST" action="admin.php" class="inline-form">
                  <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
                  <input type="hidden" name="action" value="toggle_status" />
                  <input type="hidden" name="menu_id" value="<?= (int)$item['id'] ?>" />
                  <button type="submit" class="status-toggle-btn <?= $isReady ? 'btn-avail' : 'btn-empty' ?>" title="Ubah status stok">
                    <?= $isReady ? 'Tersedia' : 'Habis' ?>
                  </button>
                </form>

                <a href="admin.php?tab=edit&id=<?= (int)$item['id'] ?>" class="btn-outline btn-sm">Edit</a>

                <form method="POST" action="admin.php" class="inline-form" onsubmit="return confirm('Hapus menu <?= e(str_replace("'", "\\'", (string)$item['nama'])) ?>?');">
                  <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
                  <input type="hidden" name="action" value="delete_menu" />
                  <input type="hidden" name="menu_id" value="<?= (int)$item['id'] ?>" />
                  <button type="submit" class="btn-danger-outline btn-sm">Hapus</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    <!-- ===================================================================
         TAB 2: FORM TAMBAH / EDIT MENU
         =================================================================== -->
    <?php elseif ($tab === 'tambah' || $tab === 'edit'): ?>
      <?php $isEdit = ($tab === 'edit' && $editItem !== null); ?>
      <div class="section-head">
        <div>
          <h1 class="section-title"><?= $isEdit ? 'Edit Menu' : 'Tambah Menu Baru' ?></h1>
          <p class="section-sub">Perubahan akan langsung tampil di halaman QR Menu pembeli.</p>
        </div>
        <a href="admin.php?tab=menu" class="btn-outline btn-sm">&larr; Kembali</a>
      </div>

      <div class="panel form-panel">
        <form method="POST" action="admin.php" enctype="multipart/form-data" class="stack-form">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
          <input type="hidden" name="action" value="<?= $isEdit ? 'update_menu' : 'create_menu' ?>" />
          <?php if ($isEdit): ?>
            <input type="hidden" name="menu_id" value="<?= (int)$editItem['id'] ?>" />
          <?php endif; ?>

          <div class="field-row">
            <div class="field">
              <label for="nama">Nama Menu</label>
              <input type="text" id="nama" name="nama" value="<?= e($isEdit ? $editItem['nama'] : '') ?>" placeholder="Contoh: Pecel Ayam" required />
            </div>

            <div class="field">
              <label for="kategori_id">Kategori</label>
              <select id="kategori_id" name="kategori_id" required>
                <?php foreach ($kategoriList as $kat): ?>
                  <option value="<?= (int)$kat['id'] ?>" <?= ($isEdit && (int)$editItem['kategori_id'] === (int)$kat['id']) ? 'selected' : '' ?>>
                    <?= e($kat['nama']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="harga">Harga Dasar (Rp)</label>
              <input type="number" id="harga" name="harga" min="0" step="500" value="<?= e($isEdit ? $editItem['harga'] : '15000') ?>" required />
              <small class="help-text">Tulis angka saja tanpa titik, misal: 18000</small>
            </div>

            <div class="field">
              <label for="urutan">Urutan Tampil</label>
              <input type="number" id="urutan" name="urutan" min="0" value="<?= e($isEdit ? $editItem['urutan'] : ($totalMenu + 1)) ?>" />
              <small class="help-text">Angka kecil tampil lebih atas.</small>
            </div>
          </div>

          <div class="field">
            <label for="deskripsi">Deskripsi Singkat</label>
            <textarea id="deskripsi" name="deskripsi" rows="2" placeholder="Penjelasan singkat porsi atau pelengkap..."><?= e($isEdit ? $editItem['deskripsi'] : '') ?></textarea>
          </div>

          <div class="field">
            <label for="varian_text">Pilihan Varian (Opsional)</label>
            <input type="text" id="varian_text" name="varian_text" value="<?= e($isEdit ? $editItem['varian_text'] : '') ?>" placeholder="Goreng, Bakar  ATAU  Kopi Hitam:5000, Kopi Susu:6000" />
            <small class="help-text">Pisahkan dengan koma. Jika harga tiap varian berbeda, gunakan tanda titik dua (contoh: <code>Kopi Hitam:5000, Kopi Susu:6000</code>).</small>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="foto_file">Upload Foto Baru (JPG/PNG/WebP, maks. 2 MB)</label>
              <input type="file" id="foto_file" name="foto_file" accept=".jpg,.jpeg,.png,.webp" />
            </div>

            <div class="field">
              <label for="gambar_manual">Atau Path Foto di Folder images/</label>
              <input type="text" id="gambar_manual" name="gambar_manual" value="<?= e($isEdit ? $editItem['gambar'] : '') ?>" placeholder="images/ayam.jpg" />
              <small class="help-text">Akan terisi otomatis jika Anda mengunggah foto baru di samping.</small>
            </div>
          </div>

          <div class="check-row">
            <label class="check-label">
              <input type="checkbox" name="tersedia" value="1" <?= (!$isEdit || (int)$editItem['tersedia'] === 1) ? 'checked' : '' ?> />
              <span>Menu tersedia hari ini</span>
            </label>

            <label class="check-label">
              <input type="checkbox" name="terlaris" value="1" <?= ($isEdit && (int)$editItem['terlaris'] === 1) ? 'checked' : '' ?> />
              <span>Tampilkan label "Favorit"</span>
            </label>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Tambahkan Menu' ?></button>
            <a href="admin.php?tab=menu" class="btn-outline">Batal</a>
          </div>
        </form>
      </div>

    <!-- ===================================================================
         TAB 3: INFO WARUNG & JAM BUKA
         =================================================================== -->
    <?php elseif ($tab === 'warung'): ?>
      <div class="section-head">
        <div>
          <h1 class="section-title">Info Warung &amp; Jam Buka</h1>
          <p class="section-sub">Ubah jam operasional, slogan, alamat, atau catatan cara pesan tanpa menyentuh kode.</p>
        </div>
      </div>

      <div class="panel form-panel">
        <form method="POST" action="admin.php" class="stack-form">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
          <input type="hidden" name="action" value="update_warung" />

          <div class="field-row">
            <div class="field">
              <label for="w_nama">Nama Warung</label>
              <input type="text" id="w_nama" name="nama" value="<?= e($warung['nama']) ?>" required />
            </div>
            <div class="field">
              <label for="w_jam">Jam Buka</label>
              <input type="text" id="w_jam" name="jam_buka" value="<?= e($warung['jam_buka']) ?>" placeholder="17.00 – 00.00 WIB" required />
            </div>
          </div>

          <div class="field">
            <label for="w_slogan">Slogan Singkat</label>
            <input type="text" id="w_slogan" name="slogan" value="<?= e($warung['slogan']) ?>" />
          </div>

          <div class="field-row">
            <div class="field">
              <label for="w_area">Area Singkat (Header)</label>
              <input type="text" id="w_area" name="area_singkat" value="<?= e($warung['area_singkat']) ?>" />
            </div>
            <div class="field">
              <label for="w_kontak">Nomor Kontak Pesanan (Opsional)</label>
              <input type="text" id="w_kontak" name="kontak_pesanan" value="<?= e($warung['kontak_pesanan']) ?>" />
            </div>
          </div>

          <div class="field">
            <label for="w_alamat">Alamat Lengkap (Footer)</label>
            <textarea id="w_alamat" name="alamat" rows="2"><?= e($warung['alamat']) ?></textarea>
          </div>

          <div class="field">
            <label for="w_cara">Informasi Cara Pesan (Banner Atas)</label>
            <textarea id="w_cara" name="cara_pesan" rows="2"><?= e($warung['cara_pesan']) ?></textarea>
          </div>

          <div class="field-row">
            <div class="field">
              <label for="w_bayar">Metode Pembayaran (pisahkan koma)</label>
              <input type="text" id="w_bayar" name="metode_bayar" value="<?= e($warung['metode_bayar']) ?>" placeholder="Tunai, QRIS" />
            </div>
            <div class="field">
              <label for="w_maps">Link Google Maps</label>
              <input type="url" id="w_maps" name="link_google_maps" value="<?= e($warung['link_google_maps']) ?>" />
            </div>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn-primary">Simpan Informasi Warung</button>
          </div>
        </form>
      </div>

    <!-- ===================================================================
         TAB 4: GANTI PASSWORD ADMIN
         =================================================================== -->
    <?php elseif ($tab === 'akun'): ?>
      <div class="section-head">
        <div>
          <h1 class="section-title">Keamanan Akun Admin</h1>
          <p class="section-sub">Disarankan mengganti password bawaan (<code>admin123</code>) setelah website online di InfinityFree.</p>
        </div>
      </div>

      <div class="panel form-panel narrow-panel">
        <form method="POST" action="admin.php" class="stack-form">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
          <input type="hidden" name="action" value="update_password" />

          <div class="field">
            <label>Username Aktif</label>
            <input type="text" value="<?= e($_SESSION['admin_username'] ?? 'admin') ?>" disabled />
          </div>

          <div class="field">
            <label for="old_password">Password Lama</label>
            <input type="password" id="old_password" name="old_password" required />
          </div>

          <div class="field">
            <label for="new_password">Password Baru (min. 6 karakter)</label>
            <input type="password" id="new_password" name="new_password" minlength="6" required />
          </div>

          <div class="field">
            <label for="confirm_password">Ulangi Password Baru</label>
            <input type="password" id="confirm_password" name="confirm_password" minlength="6" required />
          </div>

          <div class="form-actions">
            <button type="submit" class="btn-primary">Perbarui Password</button>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
