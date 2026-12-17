<?php
// =========================================================================
// KONFIGURASI KONEKSI DATABASE (INFINITYFREE / XAMPP)
// =========================================================================
// Sesuaikan 4 baris di bawah ini dengan data dari menu "MySQL Databases"
// di Control Panel InfinityFree Anda (atau biarkan default jika pakai XAMPP).

define('DB_HOST', 'localhost');        // Di InfinityFree contoh: sql213.infinityfree.com
define('DB_USER', 'root');             // Di InfinityFree contoh: if0_38123456
define('DB_PASS', '');                 // Password akun hosting InfinityFree Anda
define('DB_NAME', 'pecel_lele_3putra');// Di InfinityFree contoh: if0_38123456_pecellele

date_default_timezone_set('Asia/Jakarta');

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
      <meta charset="UTF-8" />
      <meta name="viewport" content="width=device-width, initial-scale=1.0" />
      <title>Konfigurasi Database — Pecel Lele 3 Putra</title>
      <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #F6F4F0; color: #18181B; padding: 24px; line-height: 1.5; }
        .box { max-width: 520px; margin: 40px auto; background: #FFF; border: 1px solid #E7E2DA; border-radius: 12px; padding: 24px; }
        h1 { font-size: 18px; margin: 0 0 8px; color: #991B1B; }
        p { font-size: 14px; color: #52525B; margin: 0 0 12px; }
        code { background: #F3EFEA; padding: 2px 6px; border-radius: 4px; font-size: 13px; }
      </style>
    </head>
    <body>
      <div class="box">
        <h1>Koneksi Database Belum Terhubung</h1>
        <p>Website belum dapat terhubung ke database MySQL. Pastikan Anda sudah:</p>
        <p>1. Mengimpor file <code>database.sql</code> melalui phpMyAdmin.<br>
           2. Mengisi <code>DB_HOST</code>, <code>DB_USER</code>, <code>DB_PASS</code>, dan <code>DB_NAME</code> di file <code>koneksi.php</code> sesuai data di Control Panel InfinityFree.</p>
      </div>
    </body>
    </html>
    <?php
    exit;
}

// =========================================================================
// FUNGSI BANTU UMUM
// =========================================================================

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function formatRupiah($angka): string {
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}

/**
 * Mengubah string varian menjadi array untuk tampilan & JSON.
 * Mendukung 2 format:
 *   - "Goreng, Bakar" -> ["Goreng", "Bakar"]
 *   - "Kopi Hitam:5000, Kopi Susu:6000" -> [["nama" => "Kopi Hitam", "harga" => 5000], ...]
 */
function parseVarianText(string $raw): array {
    $raw = trim($raw);
    if ($raw === '') {
        return [];
    }

    $parts = array_filter(array_map('trim', explode(',', $raw)), fn($v) => $v !== '');
    if (empty($parts)) {
        return [];
    }

    $hasPrice = false;
    foreach ($parts as $p) {
        if (strpos($p, ':') !== false) {
            $hasPrice = true;
            break;
        }
    }

    if (!$hasPrice) {
        return array_values($parts);
    }

    $result = [];
    foreach ($parts as $p) {
        if (strpos($p, ':') !== false) {
            [$label, $priceStr] = explode(':', $p, 2);
            $price = (int)preg_replace('/[^0-9]/', '', $priceStr);
            $result[] = [
                'nama'  => trim($label),
                'harga' => $price,
            ];
        } else {
            $result[] = [
                'nama'  => $p,
                'harga' => 0,
            ];
        }
    }

    return $result;
}
