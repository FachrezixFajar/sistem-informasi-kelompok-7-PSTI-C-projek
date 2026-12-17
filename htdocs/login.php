<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/auth.php';

if (isAdminLoggedIn()) {
    header('Location: admin.php');
    exit;
}

$error = '';
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Sesi formulir tidak valid. Silakan coba lagi.';
    } else {
        $usernameInput = trim((string)($_POST['username'] ?? ''));
        $passwordInput = (string)($_POST['password'] ?? '');

        if ($usernameInput === '' || $passwordInput === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $stmt = $pdo->prepare('SELECT id, username, password_hash, nama_lengkap FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$usernameInput]);
            $user = $stmt->fetch();

            $valid = false;
            $needsUpgrade = false;

            if ($user) {
                $stored = (string)$user['password_hash'];
                if (strpos($stored, 'sha256:') === 0) {
                    $expectedHex = substr($stored, 7);
                    if (hash_equals($expectedHex, hash('sha256', $passwordInput))) {
                        $valid = true;
                        $needsUpgrade = true;
                    }
                } elseif (password_verify($passwordInput, $stored)) {
                    $valid = true;
                    if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                        $needsUpgrade = true;
                    }
                }
            }

            if ($valid && $user) {
                if ($needsUpgrade) {
                    $newHash = password_hash($passwordInput, PASSWORD_DEFAULT);
                    $up = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                    $up->execute([$newHash, $user['id']]);
                }

                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$user['id'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_nama'] = $user['nama_lengkap'];

                header('Location: admin.php');
                exit;
            } else {
                $error = 'Username atau password salah.';
            }
        }
    }
}

$csrfToken = getCsrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login Admin — Pecel Lele 3 Putra</title>
  <link rel="icon" type="image/svg+xml" href="favicon.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="admin.css" />
</head>
<body class="login-page">
  <div class="login-card">
    <div class="login-brand">
      <div class="brand-logo" aria-hidden="true">
        <svg viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect width="48" height="48" rx="10" fill="#991B1B"/>
          <rect x="3.5" y="3.5" width="41" height="41" rx="7.5" stroke="#FDE68A" stroke-opacity="0.5" stroke-width="1.2"/>
          <text x="24" y="30" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-weight="700" font-size="19" fill="#FFFFFF" letter-spacing="-0.5">3P</text>
        </svg>
      </div>
      <div>
        <h1 class="login-title">Panel Pengelola</h1>
        <p class="login-subtitle">Pecel Lele 3 Putra</p>
      </div>
    </div>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="stack-form">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

      <div class="field">
        <label for="username">Username</label>
        <input
          type="text"
          id="username"
          name="username"
          value="<?= e($usernameInput) ?>"
          autocomplete="username"
          required
          autofocus
        />
      </div>

      <div class="field">
        <label for="password">Password</label>
        <input
          type="password"
          id="password"
          name="password"
          autocomplete="current-password"
          required
        />
      </div>

      <button type="submit" class="btn-primary btn-full">Masuk</button>
    </form>

    <div class="login-footer">
      <a href="index.php" class="text-link">&larr; Kembali ke Daftar Menu</a>
    </div>
  </div>
</body>
</html>
