<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/library_helpers.php';

$loggedIn = isset($_SESSION['user']);
$landingBooks = static function (string $order) use ($koneksi): array {
  $allowedOrder = $order === 'featured'
    ? 'u.rating_rata DESC, u.jumlah_ulasan DESC, b.id_buku DESC'
    : 'b.id_buku DESC';
  $sql = "SELECT b.id_buku, b.judul, b.penulis, k.kategori,
                   (SELECT COUNT(*) FROM eksemplar_buku e WHERE e.id_buku=b.id_buku AND e.status='tersedia') AS stok_tersedia,
                   COALESCE(u.rating_rata, 0) AS rating_rata, COALESCE(u.jumlah_ulasan, 0) AS jumlah_ulasan
            FROM buku b
            LEFT JOIN kategori k ON k.id_kategori=b.id_kategori
            LEFT JOIN (SELECT id_buku, AVG(rating) AS rating_rata, COUNT(id_ulasan) AS jumlah_ulasan
                       FROM ulasan GROUP BY id_buku) u ON u.id_buku=b.id_buku
            ORDER BY {$allowedOrder}
            LIMIT 4";
  $result = mysqli_query($koneksi, $sql);
  return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
};

$featuredBooks = $landingBooks('featured');
$recentBooks = $landingBooks('recent');
$categoryResult = mysqli_query($koneksi, 'SELECT id_kategori, kategori FROM kategori ORDER BY kategori');
$categories = $categoryResult ? mysqli_fetch_all($categoryResult, MYSQLI_ASSOC) : [];
$searchTerm = trim((string)($_GET['q'] ?? ''));
$selectedCategory = filter_input(INPUT_GET, 'kategori', FILTER_VALIDATE_INT) ?: 0;
$catalogResults = [];
if ($searchTerm !== '' || $selectedCategory > 0) {
  $searchSql = "SELECT b.id_buku, b.judul, b.penulis, k.kategori,
                         (SELECT COUNT(*) FROM eksemplar_buku e WHERE e.id_buku=b.id_buku AND e.status='tersedia') AS stok_tersedia
                  FROM buku b LEFT JOIN kategori k ON k.id_kategori=b.id_kategori
                  WHERE (? = '' OR b.judul LIKE CONCAT('%', ?, '%') OR b.penulis LIKE CONCAT('%', ?, '%'))
                    AND (? = 0 OR b.id_kategori=?)
                  ORDER BY b.judul ASC LIMIT 12";
  $searchStmt = mysqli_prepare($koneksi, $searchSql);
  if ($searchStmt) {
    mysqli_stmt_bind_param($searchStmt, 'sssii', $searchTerm, $searchTerm, $searchTerm, $selectedCategory, $selectedCategory);
    mysqli_stmt_execute($searchStmt);
    $searchResult = mysqli_stmt_get_result($searchStmt);
    if ($searchResult) $catalogResults = mysqli_fetch_all($searchResult, MYSQLI_ASSOC);
    mysqli_stmt_close($searchStmt);
  }
}
$reviewResult = mysqli_query($koneksi, "SELECT u.ulasan, u.rating, p.nama, p.username, b.judul
    FROM ulasan u
    INNER JOIN user p ON p.id_user=u.id_user
    INNER JOIN buku b ON b.id_buku=u.id_buku
    WHERE u.ulasan IS NOT NULL AND TRIM(u.ulasan) <> ''
    ORDER BY u.id_ulasan DESC LIMIT 3");
$reviews = $reviewResult ? mysqli_fetch_all($reviewResult, MYSQLI_ASSOC) : [];
$coverColors = ['#788b70', '#b67e65', '#ad9867', '#687c79'];
?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Pustaka Lampung · Cerita yang terasa seperti rumah</title>
  <meta name="description" content="Perpustakaan digital yang hangat untuk menjelajahi, menyimpan, dan berbagi cerita.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Literata:opsz,wght@7..72,500;7..72,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/pixel-comfy.css">
</head>

<body class="pc-landing">
  <nav class="pc-topbar" aria-label="Navigasi utama">
    <a class="pc-brand" href="index.php" aria-label="Pustaka Lampung, beranda"><span class="pc-mark" aria-hidden="true">PL</span> Pustaka Lampung</a>
    <button class="pc-mobile-nav-toggle" id="pc-nav-toggle" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="pc-nav-links"><span></span><span></span><span></span></button>
    <div class="pc-topbar-links" id="pc-nav-links">
      <a href="#tentang">Tentang</a><a href="#fitur">Fitur</a><a href="<?= $featuredBooks ? '#pilihan' : '#discover-title' ?>">Koleksi</a>
      <?php if ($loggedIn): ?><a class="pc-button pc-button-primary" href="pages/index.php">Buka perpustakaan <span aria-hidden="true">→</span></a>
      <?php else: ?><a href="login.php">Masuk</a><a class="pc-button pc-button-primary" href="register.php">Mulai membaca <span aria-hidden="true">→</span></a><?php endif; ?>
    </div>
  </nav>

  <main>
    <section class="pc-hero">
      <div class="pc-hero-copy">
        <span class="pc-eyebrow"><i aria-hidden="true"></i> RUANG BACA DIGITAL KITA</span>
        <h1>Setiap buku<br>membuka <em>dunia kecil.</em></h1>
        <p>Temukan cerita baru, rapikan koleksi, dan nikmati suasana perpustakaan yang selalu dekat — di mana pun kamu berada.</p>
        <div class="pc-hero-actions">
          <a class="pc-button pc-button-primary" href="<?= $loggedIn ? 'pages/index.php?page=buku' : 'register.php' ?>">Jelajahi koleksi <span aria-hidden="true">→</span></a>
          <a class="pc-text-link" href="#tentang">Kenali ruang kami <span aria-hidden="true">↓</span></a>
        </div>
        <div class="pc-proof"><span class="pc-proof-icon" aria-hidden="true"><svg viewBox="0 0 24 24">
              <path d="M12 2.8 14.3 9l6.3.2-5 3.8 1.8 6.1-5.4-3.5-5.4 3.5 1.8-6.1-5-3.8 6.3-.2L12 2.8Z" />
            </svg></span><span><b>Ruang untuk rasa ingin tahu</b><small>Koleksi, peminjaman, dan cerita dalam satu tempat.</small></span></div>
      </div>
      <div class="pc-hero-art" role="img" aria-label="Ilustrasi rak buku di ruang baca yang hangat">
        <div class="pc-window" aria-hidden="true"><span></span><span></span><span></span></div>
        <div class="pc-plant" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="pc-books" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></div>
        <div class="pc-book-stack" aria-hidden="true"><i></i><i></i><i></i></div>
        <div class="pc-cat" aria-hidden="true"></div>
        <div class="pc-art-caption">Koleksi yang selalu ingin dikunjungi kembali</div>
      </div>
    </section>

    <section id="tentang" class="pc-about pc-section-shell" data-motion-section>
      <div><span class="pc-eyebrow">SEBUAH PERPUSTAKAAN, DALAM GENGGAMAN</span>
        <h2>Lebih banyak waktu<br>untuk <em>menemukan.</em></h2>
      </div>
      <p>Pustaka Lampung membantu pengelola merawat koleksi dan peminjaman, sekaligus memberi pembaca cara sederhana untuk menjelajahi buku dan membagikan ulasan.</p>
    </section>

    <section class="pc-discover pc-section-shell" aria-labelledby="discover-title">
      <div class="pc-section-heading">
        <div><span class="pc-eyebrow">MULAI DARI SINI</span>
          <h2 id="discover-title">Temukan bacaan berikutnya.</h2>
          <p>Cari judul atau penulis, atau jelajahi koleksi berdasarkan kategori.</p>
        </div>
      </div>
      <form class="pc-home-search" method="get" action="<?= $loggedIn ? 'pages/index.php' : 'index.php' ?>" role="search">
        <?php if ($loggedIn): ?><input type="hidden" name="page" value="buku"><?php endif; ?>
        <label class="pc-sr-only" for="home-book-search">Cari judul atau penulis</label>
        <svg aria-hidden="true" viewBox="0 0 24 24">
          <circle cx="10.8" cy="10.8" r="6.8" />
          <path d="m16 16 4.5 4.5" />
        </svg>
        <input id="home-book-search" type="search" name="q" value="<?= e($searchTerm) ?>" placeholder="Judul buku atau nama penulis" autocomplete="off">
        <button class="pc-button pc-button-primary" type="submit">Cari buku <span aria-hidden="true">→</span></button>
      </form>
      <?php if ($categories): ?><div class="pc-category-area"><span class="pc-category-label">Jelajahi kategori</span>
          <div class="pc-category-list">
            <?php foreach ($categories as $category): $categoryHref = $loggedIn ? 'pages/index.php?page=buku&kategori=' . (int)$category['id_kategori'] : 'index.php?kategori=' . (int)$category['id_kategori']; ?><a class="pc-category-chip" href="<?= e($categoryHref) ?>" <?= $selectedCategory === (int)$category['id_kategori'] ? 'aria-current="page"' : '' ?>><?= e($category['kategori']) ?><span aria-hidden="true">↗</span></a><?php endforeach; ?>
          </div>
        </div><?php endif; ?>
    </section>

    <?php if ($searchTerm !== '' || $selectedCategory > 0): ?>
      <section class="pc-search-results pc-section-shell" aria-live="polite" aria-labelledby="search-results-title">
        <div class="pc-section-heading">
          <div><span class="pc-eyebrow">HASIL PENCARIAN</span>
            <h2 id="search-results-title"><?= $searchTerm !== '' ? 'Hasil untuk “' . e($searchTerm) . '”' : 'Buku dalam kategori ini.' ?></h2>
            <p><?= count($catalogResults) ?> buku ditemukan dalam koleksi.</p>
          </div>
        </div>
        <?php if ($catalogResults): ?><div class="pc-search-result-list"><?php foreach ($catalogResults as $book): ?><article class="pc-search-result"><span class="pc-recent-book-mark" aria-hidden="true"><svg viewBox="0 0 24 24">
                    <path d="M4 5.5c2.8-.8 5.4-.3 8 1.2v12c-2.6-1.5-5.2-2-8-1.2v-12Zm16 0c-2.8-.8-5.4-.3-8 1.2v12c2.6-1.5 5.2-2 8-1.2v-12Z" />
                  </svg></span><span class="pc-search-result-copy"><small><?= e($book['kategori'] ?: 'Tanpa kategori') ?></small><b><?= e($book['judul']) ?></b><span>Oleh <?= e($book['penulis']) ?></span></span><span class="pc-search-result-status <?= (int)$book['stok_tersedia'] > 0 ? 'is-available' : 'is-unavailable' ?>"><i aria-hidden="true"></i><?= (int)$book['stok_tersedia'] > 0 ? 'Tersedia' : 'Tidak tersedia' ?></span><a class="pc-search-result-link" href="<?= $loggedIn ? 'pages/index.php?page=buku&amp;q=' . rawurlencode($book['judul']) : 'index.php?q=' . rawurlencode($book['judul']) ?>">Lihat buku <span aria-hidden="true">→</span></a></article><?php endforeach; ?></div><?php else: ?><div class="pc-search-empty">
            <p>Tidak ada buku yang cocok. Coba judul, nama penulis, atau kategori lain.</p>
          </div><?php endif; ?>
      </section>
    <?php endif; ?>

    <?php if ($featuredBooks): ?>
      <section id="pilihan" class="pc-book-section pc-section-shell" aria-labelledby="featured-title" data-motion-section>
        <div class="pc-section-heading pc-section-heading-row">
          <div><span class="pc-eyebrow">DARI KOLEKSI KAMI</span>
            <h2 id="featured-title">Pilihan untuk dijelajahi.</h2>
            <p>Buku dengan ulasan pembaca terbanyak dan rating tertinggi.</p>
          </div><a class="pc-section-link" href="<?= $loggedIn ? 'pages/index.php?page=buku' : 'login.php' ?>">Lihat seluruh katalog <span aria-hidden="true">→</span></a>
        </div>
        <div class="pc-book-grid">
          <?php foreach ($featuredBooks as $book): $tone = $coverColors[(int)$book['id_buku'] % count($coverColors)];
            $bookHref = $loggedIn ? 'pages/index.php?page=buku&q=' . rawurlencode($book['judul']) : 'index.php?q=' . rawurlencode($book['judul']); ?>
            <article class="pc-book-card" data-book-card>
              <a class="pc-book-cover" style="--cover-color:<?= e($tone) ?>" href="<?= e($bookHref) ?>" aria-label="Cari <?= e($book['judul']) ?> di katalog">
                <span class="pc-cover-mark" aria-hidden="true"><svg viewBox="0 0 24 24">
                    <path d="M4 5.5c2.8-.8 5.4-.3 8 1.2v12c-2.6-1.5-5.2-2-8-1.2v-12Zm16 0c-2.8-.8-5.4-.3-8 1.2v12c2.6-1.5 5.2-2 8-1.2v-12Z" />
                  </svg></span>
                <span class="pc-cover-title"><?= e($book['judul']) ?></span><span class="pc-cover-author"><?= e($book['penulis']) ?></span>
              </a>
              <div class="pc-book-info"><span class="pc-book-category"><?= e($book['kategori'] ?: 'Tanpa kategori') ?></span>
                <h3><a href="<?= e($bookHref) ?>"><?= e($book['judul']) ?></a></h3>
                <p>Oleh <?= e($book['penulis']) ?></p>
                <div class="pc-book-meta"><span class="<?= (int)$book['stok_tersedia'] > 0 ? 'is-available' : 'is-unavailable' ?>"><i aria-hidden="true"></i><?= (int)$book['stok_tersedia'] > 0 ? 'Tersedia' : 'Tidak tersedia' ?></span><?php if ((int)$book['jumlah_ulasan'] > 0): ?><span class="pc-book-rating" aria-label="Rating <?= number_format((float)$book['rating_rata'], 1) ?> dari 5">★ <?= number_format((float)$book['rating_rata'], 1) ?></span><?php endif; ?></div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($recentBooks): ?>
      <section class="pc-book-section pc-section-shell pc-recent-section" aria-labelledby="recent-title" data-motion-section>
        <div class="pc-section-heading pc-section-heading-row">
          <div><span class="pc-eyebrow">BARU DI KATALOG</span>
            <h2 id="recent-title">Tambahan terbaru.</h2>
            <p>Judul yang paling baru masuk ke koleksi.</p>
          </div><a class="pc-section-link" href="<?= $loggedIn ? 'pages/index.php?page=buku' : 'login.php' ?>">Jelajahi katalog <span aria-hidden="true">→</span></a>
        </div>
        <div class="pc-recent-grid">
          <?php foreach ($recentBooks as $book): $bookHref = $loggedIn ? 'pages/index.php?page=buku&q=' . rawurlencode($book['judul']) : 'index.php?q=' . rawurlencode($book['judul']); ?><a class="pc-recent-book" href="<?= e($bookHref) ?>"><span class="pc-recent-book-mark" aria-hidden="true"><svg viewBox="0 0 24 24">
                  <path d="M4 5.5c2.8-.8 5.4-.3 8 1.2v12c-2.6-1.5-5.2-2-8-1.2v-12Zm16 0c-2.8-.8-5.4-.3-8 1.2v12c2.6-1.5 5.2-2 8-1.2v-12Z" />
                </svg></span><span><small><?= e($book['kategori'] ?: 'Tanpa kategori') ?></small><b><?= e($book['judul']) ?></b><span class="pc-recent-author"><?= e($book['penulis']) ?></span></span><span class="pc-recent-arrow" aria-hidden="true">↗</span></a><?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <section id="fitur" class="pc-features pc-section-shell" aria-labelledby="features-title" data-motion-section>
      <div class="pc-section-heading">
        <div><span class="pc-eyebrow">RUANG BACA DALAM GENGGAMAN</span>
          <h2 id="features-title">Perpustakaan yang terasa dekat.</h2>
        </div>
      </div>
      <div class="pc-feature-grid">
        <article class="pc-feature pc-feature-large"><span class="pc-feature-symbol" aria-hidden="true"><svg viewBox="0 0 24 24">
              <path d="M4 5.5c2.8-.8 5.4-.3 8 1.2v12c-2.6-1.5-5.2-2-8-1.2v-12Zm16 0c-2.8-.8-5.4-.3-8 1.2v12c2.6-1.5 5.2-2 8-1.2v-12Z" />
            </svg></span><span class="pc-eyebrow">01 · KOLEKSI</span>
          <h3>Semua cerita, mudah ditemukan.</h3>
          <p>Jelajahi buku berdasarkan judul, penulis, dan kategori koleksi.</p><a href="<?= $loggedIn ? 'pages/index.php?page=buku' : 'login.php' ?>">Lihat koleksi <span aria-hidden="true">→</span></a>
          <div class="pc-feature-books" aria-hidden="true"><i></i><i></i><i></i></div>
        </article>
        <article class="pc-feature pc-feature-green"><span class="pc-feature-symbol" aria-hidden="true"><svg viewBox="0 0 24 24">
              <path d="M5 7h14M5 12h14M5 17h9" />
              <circle cx="18" cy="17" r="3" />
            </svg></span><span class="pc-eyebrow">02 · PEMINJAMAN</span>
          <h3>Pinjam dan kembali dengan tenang.</h3>
          <p>Informasi peminjaman tersimpan rapi di satu tempat.</p>
        </article>
        <article class="pc-feature pc-feature-peach"><span class="pc-feature-symbol" aria-hidden="true"><svg viewBox="0 0 24 24">
              <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-9.5a7.5 7.5 0 1 1 15 0Z" />
              <path d="m12.5 6 .8 2.4 2.5.1-2 1.5.7 2.4-2-1.4-2 1.4.7-2.4-2-1.5 2.5-.1.8-2.4Z" />
            </svg></span><span class="pc-eyebrow">03 · ULASAN</span>
          <h3>Ceritakan buku yang kamu suka.</h3>
          <p>Bantu pembaca lain memilih bacaan berikutnya.</p>
        </article>
      </div>
    </section>

    <?php if ($reviews): ?>
      <section class="pc-reviews pc-section-shell" aria-labelledby="reviews-title" data-motion-section>
        <div class="pc-section-heading">
          <div><span class="pc-eyebrow">CATATAN PARA PEMBACA</span>
            <h2 id="reviews-title">Cerita setelah membaca.</h2>
          </div><a class="pc-section-link" href="<?= $loggedIn ? 'pages/index.php?page=ulasan' : 'login.php' ?>">Semua ulasan <span aria-hidden="true">→</span></a>
        </div>
        <div class="pc-review-grid"><?php foreach ($reviews as $review): ?><article class="pc-review-card">
              <div class="pc-review-rating" aria-label="Rating <?= (int)$review['rating'] ?> dari 5"><?php for ($star = 1; $star <= 5; $star++): ?><span class="<?= $star <= (int)$review['rating'] ? 'is-filled' : '' ?>" aria-hidden="true">★</span><?php endfor; ?></div>
              <blockquote>“<?= e(short_text($review['ulasan'], 150)) ?>”</blockquote>
              <p class="pc-review-book"><?= e($review['judul']) ?></p>
              <p class="pc-review-reader"><?= e($review['nama'] ?: $review['username']) ?></p>
            </article><?php endforeach; ?></div>
      </section>
    <?php endif; ?>

    <section class="pc-cta"><span class="pc-eyebrow">BUKA HALAMAN PERTAMAMU</span>
      <h2>Ada cerita yang menunggu.</h2><a class="pc-button pc-button-light" href="<?= $loggedIn ? 'pages/index.php' : 'register.php' ?>">Masuk ke perpustakaan <span aria-hidden="true">→</span></a>
    </section>
  </main>
  <footer class="pc-footer"><a class="pc-brand" href="index.php"><span class="pc-mark" aria-hidden="true">PL</span> Pustaka Lampung</a><span>Ruang kecil untuk cerita besar. © <?= date('Y') ?> Pustaka Lampung</span><a href="login.php">Masuk anggota <span aria-hidden="true">→</span></a></footer>
  <script src="assets/js/pixel-comfy.js" defer></script>
  <script type="module" src="assets/js/animations.js"></script>
</body>

</html>