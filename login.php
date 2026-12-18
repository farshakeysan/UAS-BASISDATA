<?php
require_once __DIR__ . '/config/koneksi.php';
$error = '';
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $password = $_POST['password'] ?? '';
  if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
    $error = 'Sesi formulir kedaluwarsa. Muat ulang lalu coba lagi.';
  } elseif ($username === '' || $password === '') {
    $error = 'Username dan password wajib diisi.';
  } else {
    $stmt = mysqli_prepare($koneksi, 'SELECT * FROM user WHERE username = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $valid = $user && (password_verify($password, $user['password']) || hash_equals($user['password'], md5($password)));
    if ($valid) {
      if (hash_equals($user['password'], md5($password))) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $upgrade = mysqli_prepare($koneksi, 'UPDATE user SET password = ? WHERE id_user = ?');
        mysqli_stmt_bind_param($upgrade, 'si', $hash, $user['id_user']);
        mysqli_stmt_execute($upgrade);
        $user['password'] = $hash;
      }
      session_regenerate_id(true);
      $_SESSION['user'] = $user;
      header('Location: pages/index.php');
      exit;
    }
    $error = 'Username atau password tidak cocok.';
  }
}
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Masuk · Pustaka Lampung</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Literata:opsz,wght@7..72,500;7..72,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/material-dashboard.css">
  <link rel="stylesheet" href="assets/css/pixel-comfy.css">
</head>

<body class="pc-auth"><a class="pc-brand" href="index.php"><span class="pc-mark" aria-hidden="true">PL</span> Pustaka Lampung</a>
  <main class="pc-auth-wrap">
    <aside class="pc-auth-art">
      <div class="pc-shelf"><i></i><i></i><i></i><i></i><i></i><i></i></div>
      <div class="pc-lamp" aria-hidden="true"></div>
      <div class="pc-art-copy"><span class="pc-eyebrow">RUANG BACA DIGITAL</span>
        <h1>Temukan cerita<br>yang terasa seperti rumah.</h1>
        <p>Tempat yang hangat untuk menyimpan, berbagi, dan kembali pada buku kesukaanmu.</p>
      </div>
    </aside>
    <section class="pc-auth-form">
      <div class="pc-form-heading"><span class="pc-eyebrow">SELAMAT DATANG KEMBALI</span>
        <h2>Masuk ke perpustakaan</h2>
        <p>Lanjutkan membaca dari tempat terakhir.</p>
      </div><?php if ($error): ?><div class="pc-alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><form method="post" class="pc-form" data-loading-form><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"><label>Username<input name="username" autocomplete="username" required placeholder="Nama pengguna"></label><label>Password<span class="pc-password"><input id="password" type="password" name="password" autocomplete="current-password" required placeholder="Kata sandi"><button type="button" data-toggle-password="password" aria-label="Tampilkan password">Lihat</button></span></label><button class="pc-button pc-button-primary" type="submit">Masuk <span aria-hidden="true">→</span></button></form>
      <p class="pc-auth-switch">Belum punya akun? <a href="register.php">Daftar di sini</a></p><a class="pc-back" href="index.php"><span aria-hidden="true">←</span> Kembali ke beranda</a>
    </section>
  </main>
  <script src="assets/js/pixel-comfy.js" defer></script>
  <script type="module" src="assets/js/animations.js"></script>
</body>

</html>