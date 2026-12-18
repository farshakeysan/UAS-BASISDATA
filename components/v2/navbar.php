<?php
$currentLabel = [
    'home' => 'Dashboard', 'buku' => 'Katalog Buku', 'favorit' => 'Buku Favorit',
    'reservasi' => 'Permintaan Buku', 'notifikasi' => 'Notifikasi', 'peminjaman' => 'Peminjaman',
    'ulasan' => 'Ulasan', 'kategori' => 'Kategori', 'laporan' => 'Laporan',
    'denda' => 'Denda Peminjaman', 'ebook' => 'E-book PDF & EPUB', 'eksemplar' => 'Eksemplar & Barcode'
][$_GET['page'] ?? 'home'] ?? 'Perpustakaan';
$userName = $_SESSION['user']['nama'] ?? $_SESSION['user']['username'] ?? 'Pembaca';
?>
<nav class="navbar navbar-main navbar-expand-lg px-0 mx-3 shadow-none border-radius-xl" id="navbarBlur" data-scroll="true">
  <div class="container-fluid py-1 px-3">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0">
        <li class="breadcrumb-item text-sm"><a href="../pages/index.php">Perpustakaan</a></li>
        <li class="breadcrumb-item text-sm text-dark active" aria-current="page"><?= htmlspecialchars($currentLabel, ENT_QUOTES, 'UTF-8') ?></li>
      </ol>
    </nav>
    <ul class="navbar-nav ms-auto align-items-center flex-row gap-2">
      <li class="nav-item d-xl-none d-flex align-items-center">
        <a href="#sidenav-main" class="nav-link text-body p-0" id="iconNavbarSidenav" aria-label="Buka navigasi" aria-controls="sidenav-main" aria-expanded="false">
          <span class="sidenav-toggler-inner" aria-hidden="true"><i class="sidenav-toggler-line"></i><i class="sidenav-toggler-line"></i><i class="sidenav-toggler-line"></i></span>
        </a>
      </li>
      <li class="nav-item d-flex align-items-center">
        <a href="../pages/index.php?page=notifikasi" class="nav-link text-body px-2 d-flex align-items-center" aria-label="Notifikasi">
          <i class="material-symbols-rounded fs-4">notifications</i>
        </a>
      </li>
      <li class="nav-item d-flex align-items-center">
        <a href="../pages/index.php?page=notifikasi" class="nav-link text-body font-weight-bold px-0 d-flex align-items-center gap-1">
          <span class="text-dark"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span><i class="material-symbols-rounded fs-4">account_circle</i>
        </a>
      </li>
    </ul>
  </div>
</nav>
