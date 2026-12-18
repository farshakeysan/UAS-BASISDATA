<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/library_helpers.php';

if (!isset($_SESSION['user'])) {
    header('Location: ../login.php');
    exit;
}
ensure_csrf_token();

$role = $_SESSION['user']['level'] ?? 'peminjam';
$page = $_GET['page'] ?? 'home';
if (!preg_match('/^[a-z0-9_]+$/', $page)) {
    $page = '404';
}

$staffPages = [
    'kategori', 'kategori_hapus', 'kategori_ubah', 'kategori_tambah',
    'laporan', 'buku_tambah', 'buku_ubah', 'buku_hapus',
    'peminjaman_tambah', 'peminjaman_ubah', 'peminjaman_hapus', 'eksemplar',
    'ulasan_ubah', 'ulasan_hapus'
];
if ($role === 'peminjam' && in_array($page, $staffPages, true)) {
    $page = 'home';
}

$pageMap = [
    'home' => '../pages/home.php',
    '404' => '../pages/404.php',
    'kategori' => '../pages/kategori/kategori.php',
    'kategori_hapus' => '../pages/kategori/kategori_hapus.php',
    'kategori_ubah' => '../pages/kategori/kategori_ubah.php',
    'kategori_tambah' => '../pages/kategori/kategori_tambah.php',
    'ulasan' => '../pages/ulasan/ulasan.php',
    'ulasan_hapus' => '../pages/ulasan/ulasan_hapus.php',
    'ulasan_tambah' => '../pages/ulasan/ulasan_tambah.php',
    'ulasan_ubah' => '../pages/ulasan/ulasan_ubah.php',
    'peminjaman' => '../pages/peminjaman/peminjaman.php',
    'peminjaman_ubah' => '../pages/peminjaman/peminjaman_ubah.php',
    'peminjaman_tambah' => '../pages/peminjaman/peminjaman_tambah.php',
    'peminjaman_hapus' => '../pages/peminjaman/peminjaman_hapus.php',
    'buku' => '../pages/buku/buku.php',
    'buku_ubah' => '../pages/buku/buku_ubah.php',
    'buku_tambah' => '../pages/buku/buku_tambah.php',
    'buku_hapus' => '../pages/buku/buku_hapus.php',
    'laporan' => '../pages/laporan/laporan_peminjaman.php',
    'favorit' => '../pages/favorit.php',
    'reservasi' => '../pages/reservasi/reservasi.php',
    'notifikasi' => '../pages/notifikasi/notifikasi.php',
    'eksemplar' => '../pages/eksemplar/eksemplar.php',
    'ebook' => '../pages/ebook/ebook.php',
    'denda' => '../pages/denda/denda.php'
];
$pagePath = $pageMap[$page] ?? '../pages/404.php';

$unreadCount = 0;
$countStmt = mysqli_prepare($koneksi, 'SELECT COUNT(*) AS total FROM notifikasi WHERE id_user = ? AND dibaca = 0');
if ($countStmt) {
    $currentUserId = (int)$_SESSION['user']['id_user'];
    mysqli_stmt_bind_param($countStmt, 'i', $currentUserId);
    mysqli_stmt_execute($countStmt);
    $unreadCount = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'] ?? 0);
    mysqli_stmt_close($countStmt);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../assets/img/favicon.png">
  <title>Pustaka Lampung · Ruang Baca Digital</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Literata:opsz,wght@7..72,500;7..72,600&display=swap">
  <link href="../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../assets/css/nucleo-svg.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link id="pagestyle" href="../assets/css/material-dashboard.css?v=3.2.0" rel="stylesheet" />
  <link href="../assets/css/pixel-comfy.css" rel="stylesheet" />
</head>
<body class="g-sidenav-show bg-gray-100 pc-dashboard">
  <div class="pc-drawer-backdrop" aria-hidden="true"></div>
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-radius-lg fixed-start ms-2 bg-white my-2" id="sidenav-main">
    <div class="sidenav-header">
      <i class="fas fa-times p-3 cursor-pointer text-dark opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
      <a class="navbar-brand px-4 py-3 m-0" href="../pages/index.php">
        <span class="ms-1 text-sm text-dark"><span class="pc-sidebar-mark" aria-hidden="true">PL</span> Pustaka Lampung</span>
      </a>
    </div>
    <hr class="horizontal dark mt-0 mb-3">
    <div class="collapse navbar-collapse w-auto" id="sidenav-collapse-main">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php"><i class="material-symbols-rounded opacity-5">dashboard</i><span class="nav-link-text ms-1">Dashboard</span></a></li>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=buku"><i class="material-symbols-rounded opacity-5">menu_book</i><span class="nav-link-text ms-1">Katalog Buku</span></a></li>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=peminjaman"><i class="material-symbols-rounded opacity-5">receipt_long</i><span class="nav-link-text ms-1">Peminjaman</span></a></li>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=denda"><i class="material-symbols-rounded opacity-5">payments</i><span class="nav-link-text ms-1">Denda</span></a></li>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=ebook"><i class="material-symbols-rounded opacity-5">auto_stories</i><span class="nav-link-text ms-1">E-book</span></a></li>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=reservasi"><i class="material-symbols-rounded opacity-5">event_available</i><span class="nav-link-text ms-1">Permintaan Buku</span></a></li>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=favorit"><i class="material-symbols-rounded opacity-5">favorite</i><span class="nav-link-text ms-1">Buku Favorit</span></a></li>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=notifikasi"><i class="material-symbols-rounded opacity-5">notifications</i><span class="nav-link-text ms-1">Notifikasi<?php if ($unreadCount > 0): ?> <span class="badge bg-danger"><?= $unreadCount ?></span><?php endif; ?></span></a></li>
        <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=ulasan"><i class="material-symbols-rounded opacity-5">rate_review</i><span class="nav-link-text ms-1">Ulasan</span></a></li>
        <?php if ($role !== 'peminjam'): ?>
          <hr class="horizontal dark mt-2 mb-2">
          <li class="nav-item"><h6 class="ps-4 ms-2 text-uppercase text-xs text-dark font-weight-bolder opacity-5">Pengelolaan</h6></li>
          <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=eksemplar"><i class="material-symbols-rounded opacity-5">barcode</i><span class="nav-link-text ms-1">Eksemplar &amp; Barcode</span></a></li>
          <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=kategori"><i class="material-symbols-rounded opacity-5">category</i><span class="nav-link-text ms-1">Kategori</span></a></li>
          <li class="nav-item"><a class="nav-link text-dark" href="../pages/index.php?page=laporan"><i class="material-symbols-rounded opacity-5">bar_chart</i><span class="nav-link-text ms-1">Laporan</span></a></li>
        <?php endif; ?>
        <li class="nav-item mt-3"><h6 class="ps-4 ms-2 text-uppercase text-xs text-dark font-weight-bolder opacity-5">Halaman Akun</h6></li>
        <li class="nav-item"><a class="nav-link text-dark" href="../config/logout.php"><i class="material-symbols-rounded opacity-5">logout</i><span class="nav-link-text ms-1">Keluar</span></a></li>
      </ul>
    </div>
  </aside>
  <main class="main-content position-relative border-radius-lg">
    <?php include '../components/v2/navbar.php'; ?>
    <div class="container-fluid py-2 ms-0">
      <?php
      if (is_file($pagePath)) {
          include $pagePath;
      } else {
          include '../pages/404.php';
      }
      ?>
    </div>
    <footer class="footer py-4">
      <div class="container-fluid footer-container">
        <div class="copyright text-sm text-muted">© <?= date('Y') ?> Pustaka Lampung · Ruang kecil untuk cerita besar.</div>
      </div>
    </footer>
  </main>
  <script src="../assets/js/pixel-comfy.js" defer></script><script type="module" src="../assets/js/animations.js"></script>
</body>
</html>
