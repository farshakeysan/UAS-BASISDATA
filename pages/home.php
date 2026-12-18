<?php
require_once __DIR__ . '/../includes/library_helpers.php';
$userId = (int)$_SESSION['user']['id_user'];
$role = $_SESSION['user']['level'] ?? 'peminjam';
$isStaff = in_array($role, ['admin', 'petugas'], true);
$name = e($_SESSION['user']['nama'] ?? $_SESSION['user']['username'] ?? 'Pembaca');

$count = static function (string $sql, string $types = '', array $values = []) use ($koneksi): int {
    $stmt = mysqli_prepare($koneksi, $sql);
    if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$values);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    return (int)($row['total'] ?? 0);
};

$stats = [
    ['Koleksi buku', $count('SELECT COUNT(*) AS total FROM buku'), 'menu_book', 'buku', 'Total judul dalam katalog'],
    ['Sedang dipinjam', $count($isStaff ? "SELECT COUNT(*) AS total FROM peminjaman WHERE status_peminjaman='dipinjam'" : "SELECT COUNT(*) AS total FROM peminjaman WHERE status_peminjaman='dipinjam' AND id_user=?", $isStaff ? '' : 'i', $isStaff ? [] : [$userId]), 'auto_stories', 'peminjaman', 'Peminjaman yang belum dikembalikan'],
    ['Permintaan aktif', $count($isStaff ? "SELECT COUNT(*) AS total FROM reservasi_buku WHERE status IN ('menunggu','disetujui')" : "SELECT COUNT(*) AS total FROM reservasi_buku WHERE id_user=? AND status IN ('menunggu','disetujui')", $isStaff ? '' : 'i', $isStaff ? [] : [$userId]), 'event_available', 'reservasi', 'Menunggu atau disetujui'],
    ['Belum dibaca', $count('SELECT COUNT(*) AS total FROM notifikasi WHERE id_user=? AND dibaca=0', 'i', [$userId]), 'notifications', 'notifikasi', 'Pesan baru untukmu']
];
if ($isStaff) {
    $stats[] = ['Anggota', $count("SELECT COUNT(*) AS total FROM user WHERE level='peminjam'"), 'group', 'peminjaman', 'Akun pembaca terdaftar'];
}
?>
<?php include __DIR__ . '/../includes/flash_messages.php'; ?>
<section class="pc-dashboard-greeting" data-reveal><span class="pc-eyebrow">RUANG BACA DIGITAL · <?= date('d M Y') ?></span><h1>Selamat datang, <?= $name ?> <span style="color:var(--pc-terracotta)">✳</span></h1><p><?= $isStaff ? 'Kelola koleksi dan bantu anggota menemukan bacaan berikutnya.' : 'Perpustakaan kecilmu terasa lebih hidup hari ini. Apa yang ingin kamu jelajahi?' ?></p></section>
<div class="row g-3">
<?php foreach ($stats as $index => $stat): ?>
  <div class="col-xl-3 col-sm-6" data-reveal style="animation-delay:<?= $index * 70 ?>ms"><article class="card pc-stat-card h-100"><div class="card-header p-3"><div class="d-flex justify-content-between align-items-center"><div><p class="text-sm mb-1"><?= e($stat[0]) ?></p><h4 class="mb-0"><?= (int)$stat[1] ?></h4><small class="text-muted"><?= e($stat[4]) ?></small></div><span class="pc-stat-icon material-symbols-rounded" style="font-size:25px;color:var(--pc-sage)"><?= e($stat[2]) ?></span></div></div><div class="card-footer pt-0 pb-3 px-3"><a href="../pages/index.php?page=<?= e($stat[3]) ?>" class="text-sm" style="color:var(--pc-sage);font-weight:700;text-decoration:none">Buka halaman →</a></div></article></div>
<?php endforeach; ?>
</div>
<div class="row g-3 mt-2">
  <div class="col-lg-7"><section class="card h-100"><div class="card-header p-3"><span class="pc-eyebrow">JELAJAHI</span><h5 class="mb-0 mt-2"><?= $isStaff ? 'Pengelolaan perpustakaan' : 'Apa yang ingin kamu baca?' ?></h5></div><div class="card-body pt-0"><p class="text-sm"><?= $isStaff ? 'Periksa permintaan peminjaman, perbarui koleksi, dan pantau sirkulasi buku.' : 'Temukan koleksi baru, simpan buku favorit, ajukan peminjaman, lalu pantau statusnya dari sini.' ?></p><div class="d-flex flex-wrap gap-2"><a class="btn btn-dark btn-sm" href="../pages/index.php?page=buku">Lihat katalog buku →</a><a class="btn btn-outline-secondary btn-sm" href="../pages/index.php?page=reservasi">Permintaan buku</a><a class="btn btn-outline-secondary btn-sm" href="../pages/index.php?page=peminjaman">Peminjaman</a><?php if (!$isStaff): ?><a class="btn btn-outline-secondary btn-sm" href="../pages/index.php?page=favorit">Buku favorit</a><?php endif; ?></div></div></section></div>
  <div class="col-lg-5"><aside class="card h-100" style="background:#e7ece3!important"><div class="card-body p-4"><span class="pc-eyebrow">CATATAN KECIL</span><div class="d-flex gap-3 align-items-start mt-3"><span style="font-family:'Pixelify Sans';font-size:35px;color:var(--pc-terracotta)">✦</span><div><h5 class="mb-2">Buku bagus selalu layak dibagikan.</h5><p class="text-sm mb-3">Tinggalkan ulasan untuk membantu pembaca lain menemukan cerita berikutnya.</p><a href="../pages/index.php?page=ulasan_tambah" style="font-weight:700;color:var(--pc-sage);text-decoration:none">Tulis ulasan →</a></div></div></div></aside></div>
</div>
