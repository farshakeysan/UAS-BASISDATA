<?php
require_once __DIR__ . '/config/koneksi.php';
$error = '';
$success = false;
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $username = trim($_POST['username'] ?? '');
  $email = trim($_POST['email'] ?? '');
  $nama = trim($_POST['nama'] ?? '');
  $telepon = trim($_POST['no_telepon'] ?? '');
  $alamat = trim($_POST['alamat'] ?? '');
  $password = $_POST['password'] ?? '';
  if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) $error = 'Sesi formulir kedaluwarsa. Muat ulang lalu coba lagi.';
  elseif (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $username)) $error = 'Username perlu 3–40 karakter: huruf, angka, titik, garis, atau garis bawah.';
  elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Masukkan alamat email yang valid.';
  elseif ($nama === '' || $telepon === '' || strlen($password) < 8) $error = 'Lengkapi semua data. Password minimal 8 karakter.';
  else {
    $check = mysqli_prepare($koneksi, 'SELECT id_user FROM user WHERE username=? OR email=? LIMIT 1');
    mysqli_stmt_bind_param($check, 'ss', $username, $email);
    mysqli_stmt_execute($check);
    if (mysqli_stmt_get_result($check)->num_rows) $error = 'Username atau email sudah terdaftar.';
    else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $level = 'peminjam';
      $stmt = mysqli_prepare($koneksi, 'INSERT INTO user(username,email,nama,no_telepon,alamat,password,level) VALUES(?,?,?,?,?,?,?)');
      mysqli_stmt_bind_param($stmt, 'sssssss', $username, $email, $nama, $telepon, $alamat, $hash, $level);
      $success = mysqli_stmt_execute($stmt);
      if (!$success) $error = 'Registrasi belum berhasil. Silakan coba kembali.';
    }
  }
}
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Daftar · Pustaka Lampung</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Literata:opsz,wght@7..72,500;7..72,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/material-dashboard.css">
  <link rel="stylesheet" href="assets/css/pixel-comfy.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
</head>

<body class="pc-auth pc-register"><a class="pc-brand" href="index.php"><span class="pc-mark" aria-hidden="true">PL</span> Pustaka Lampung</a>
  <main class="pc-auth-wrap">
    <aside class="pc-auth-art">
      <div class="pc-shelf"><i></i><i></i><i></i><i></i><i></i><i></i></div>
      <div class="pc-lamp" aria-hidden="true"></div>
      <div class="pc-art-copy"><span class="pc-eyebrow">SUDUT BACA BARUMU</span>
        <h1>Selalu ada<br>bab berikutnya.</h1>
        <p>Buat akun dan temukan koleksi yang ingin kamu bawa pulang.</p>
      </div>
    </aside>
    <section class="pc-auth-form">
      <div class="pc-form-heading"><span class="pc-eyebrow">MULAI MEMBACA</span>
        <h2>Buat akun baru</h2>
        <p>Isi detail di bawah untuk bergabung.</p>
      </div><?php if ($error): ?><div class="pc-alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><form method="post" class="pc-form pc-register-grid" data-loading-form novalidate><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"><label>Username<input name="username" required minlength="3" maxlength="40" autocomplete="username" placeholder="nama.pengguna" value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><small data-error="username"></small></label><label>Email<input type="email" name="email" required autocomplete="email" placeholder="nama@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"><small data-error="email"></small></label><label>Nama lengkap<input name="nama" required autocomplete="name" placeholder="Nama kamu" value="<?= htmlspecialchars($_POST['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label><label>Nomor telepon<input name="no_telepon" required autocomplete="tel" placeholder="08xxxxxxxxxx" value="<?= htmlspecialchars($_POST['no_telepon'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></label><label class="pc-full">Alamat<textarea name="alamat" rows="2" placeholder="Alamat (opsional)"><?= htmlspecialchars($_POST['alamat'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></label><label class="pc-full">Password<span class="pc-password"><input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter"><button type="button" data-toggle-password="password" aria-label="Tampilkan password">Lihat</button></span><span class="pc-strength"><i></i></span><small class="pc-strength-label">Gunakan setidaknya 8 karakter.</small></label><button class="pc-button pc-button-primary pc-full" type="submit">Buat akun <span aria-hidden="true">→</span></button></form>
      <p class="pc-auth-switch">Sudah punya akun? <a href="login.php">Masuk</a></p><a class="pc-back" href="index.php"><span aria-hidden="true">←</span> Kembali ke beranda</a>
    </section>
  </main>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="assets/js/pixel-comfy.js" defer></script>
  <script type="module" src="assets/js/animations.js"></script><?php if ($success): ?><script>
      document.addEventListener('DOMContentLoaded', () => Swal.fire({
        icon: 'success',
        title: 'Akun siap!',
        text: 'Silakan masuk dengan akun barumu.',
        confirmButtonText: 'Ke halaman masuk',
        customClass: {
          popup: 'pc-swal'
        }
      }).then(() => location.href = 'login.php'));
    </script><?php endif; ?>
</body>

</html>