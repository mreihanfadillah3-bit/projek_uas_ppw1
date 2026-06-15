<?php
require_once __DIR__ . '/config.php';
$pageTitle  = 'Beranda';
$activePage = 'home';

$pdo = getDB();

// QUERY KOMPLEKS 1: Game terbaru dengan avg rating dan genre (JOIN 4 tabel)
$featured = $pdo->query("
    SELECT g.game_id, g.game_title, g.price, g.discount, g.discount_end_date, g.developer, g.platform,
           gi.image_url AS cover,
           ROUND(AVG(r.rating),1) AS avg_rating,
           COUNT(DISTINCT r.review_id) AS review_count,
           GROUP_CONCAT(DISTINCT ge.genre_name ORDER BY ge.genre_name SEPARATOR ', ') AS genres,
           CASE
             WHEN g.discount > 0 AND (g.discount_end_date IS NULL OR g.discount_end_date > NOW())
             THEN ROUND(g.price * (1 - g.discount / 100), 2)
             ELSE g.price
           END AS effective_price
    FROM game g
    LEFT JOIN game_images gi ON gi.game_id = g.game_id AND gi.image_type = 'cover'
    LEFT JOIN reviews r ON r.game_id = g.game_id
    LEFT JOIN game_genres gg ON gg.game_id = g.game_id
    LEFT JOIN genres ge ON ge.genre_id = gg.genre_id
    WHERE g.is_active = 1
    GROUP BY g.game_id, gi.image_url
    ORDER BY g.game_id DESC
    LIMIT 8
")->fetchAll();

// QUERY KOMPLEKS 2: Game diskon aktif (filter kondisional)
$onSale = $pdo->query("
    SELECT g.game_id, g.game_title, g.price, g.discount, g.developer,
           gi.image_url AS cover,
           ROUND(g.price * (1 - g.discount / 100), 2) AS effective_price
    FROM game g
    LEFT JOIN game_images gi ON gi.game_id = g.game_id AND gi.image_type = 'cover'
    WHERE g.is_active = 1 AND g.discount > 0
      AND (g.discount_end_date IS NULL OR g.discount_end_date > NOW())
    ORDER BY g.discount DESC
    LIMIT 4
")->fetchAll();

// QUERY SEDERHANA: Semua genre
$genres = $pdo->query("SELECT * FROM genres ORDER BY genre_name")->fetchAll();

require_once __DIR__ . '/php/header.php';
?>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>

<!-- ── Hero ─────────────────────────────────────────────────── -->
<section class="hero">
  <div class="hero-inner">
    <div>
      <div class="hero-tag">⬡ Platform Gaming #1 Indonesia</div>
      <h1>Temukan Game<br><span>Favoritmu</span><br>Sekarang</h1>
      <p>Koleksi ribuan judul game PC terbaik dengan harga terjangkau. Beli sekali, mainkan selamanya di library-mu.</p>
      <div class="hero-actions">
        <a href="<?= SITE_URL ?>/catalog.php" class="btn btn-primary btn-lg">🎮 Jelajahi Katalog</a>
        <?php if (!isLoggedIn()): ?>
        <a href="<?= SITE_URL ?>/register.php" class="btn btn-outline btn-lg">Daftar Gratis</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="hero-img">
      <?php if (!empty($featured[0]['cover'])): ?>
      <img src="<?= h($featured[0]['cover']) ?>" alt="<?= h($featured[0]['game_title']) ?>" onerror="this.src='https://via.placeholder.com/800x380/161b2e/7c3aed?text=NexusPlay'">
      <?php else: ?>
      <img src="https://via.placeholder.com/800x380/161b2e/7c3aed?text=NexusPlay" alt="NexusPlay">
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ── Diskon Aktif ───────────────────────────────────────────── -->
<?php if (!empty($onSale)): ?>
<section style="background:linear-gradient(135deg,rgba(124,58,237,.08),rgba(6,182,212,.05));border-top:1px solid var(--bg-600);border-bottom:1px solid var(--bg-600);padding:2rem 0;">
  <div class="container">
    <div class="section-header">
      <h2 class="section-title">🔥 <span>Penawaran</span> Hari Ini</h2>
      <a href="<?= SITE_URL ?>/catalog.php?sort=discount" class="btn btn-outline btn-sm">Lihat Semua</a>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1rem;">
      <?php foreach ($onSale as $g): ?>
      <a href="<?= SITE_URL ?>/game.php?id=<?= $g['game_id'] ?>" style="text-decoration:none;">
        <div class="game-card" style="flex-direction:row;padding:.75rem;gap:.85rem;border-color:rgba(245,158,11,.2);">
          <img src="<?= h($g['cover'] ?? '') ?>" alt="<?= h($g['game_title']) ?>"
               style="width:90px;border-radius:6px;aspect-ratio:1;object-fit:cover;flex-shrink:0;"
               onerror="this.src='https://via.placeholder.com/90x90/161b2e/7c3aed?text=IMG'">
          <div>
            <div class="game-title" style="font-size:.9rem;"><?= h($g['game_title']) ?></div>
            <div class="game-dev"><?= h($g['developer']) ?></div>
            <div class="game-price-row">
              <span class="price-original"><?= formatRupiah($g['price']) ?></span>
              <span style="background:var(--gold);color:var(--bg-900);font-size:.72rem;font-weight:700;padding:.1rem .4rem;border-radius:4px;">-<?= (int)$g['discount'] ?>%</span>
            </div>
            <div class="price-current"><?= formatRupiah($g['effective_price']) ?></div>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ── Game Terbaru ───────────────────────────────────────────── -->
<section class="page-wrapper">
  <div class="container">
    <div class="section-header">
      <h2 class="section-title">🎮 Game <span>Tersedia</span></h2>
      <a href="<?= SITE_URL ?>/catalog.php" class="btn btn-outline btn-sm">Lihat Semua →</a>
    </div>

    <!-- Genre quick filter -->
    <div class="filters-bar">
      <button class="filter-chip active" data-genre="all" onclick="filterByGenre('all',this)">Semua</button>
      <?php foreach ($genres as $g): ?>
      <button class="filter-chip" data-genre="<?= h($g['genre_name']) ?>" onclick="filterByGenre('<?= h($g['genre_name']) ?>',this)"><?= h($g['genre_name']) ?></button>
      <?php endforeach; ?>
    </div>

    <div class="games-grid" id="gamesGrid">
      <?php foreach ($featured as $game): ?>
      <?php
        $hasDiscount = $game['discount'] > 0 && (!$game['discount_end_date'] || strtotime($game['discount_end_date']) > time());
        $isFree = $game['price'] == 0;
      ?>
      <div class="game-card" data-genres="<?= h($game['genres'] ?? '') ?>">
        <div class="game-card-img">
          <a href="<?= SITE_URL ?>/game.php?id=<?= $game['game_id'] ?>">
            <img src="<?= h($game['cover'] ?? '') ?>" alt="<?= h($game['game_title']) ?>"
                 onerror="this.src='https://via.placeholder.com/460x215/161b2e/7c3aed?text=<?= urlencode($game['game_title']) ?>'">
          </a>
          <?php if ($isFree): ?>
          <span class="game-badge free">GRATIS</span>
          <?php elseif ($hasDiscount): ?>
          <span class="game-badge">-<?= (int)$game['discount'] ?>%</span>
          <?php endif; ?>
        </div>
        <div class="game-card-body">
          <a href="<?= SITE_URL ?>/game.php?id=<?= $game['game_id'] ?>" style="text-decoration:none;color:inherit;">
            <div class="game-title"><?= h($game['game_title']) ?></div>
          </a>
          <div class="game-dev"><?= h($game['developer'] ?? 'Unknown Developer') ?></div>
          <?php if ($game['avg_rating']): ?>
          <div class="game-rating">
            ★ <?= $game['avg_rating'] ?> <span>(<?= $game['review_count'] ?> ulasan)</span>
          </div>
          <?php endif; ?>
          <?php if ($game['genres']): ?>
          <div class="game-genres">
            <?php foreach (array_slice(explode(', ', $game['genres']), 0, 2) as $genre): ?>
            <span class="genre-tag"><?= h($genre) ?></span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="game-price-row">
            <?php if ($isFree): ?>
              <span class="price-free">Gratis</span>
            <?php elseif ($hasDiscount): ?>
              <span class="price-original"><?= formatRupiah($game['price']) ?></span>
              <span class="price-current"><?= formatRupiah($game['effective_price']) ?></span>
            <?php else: ?>
              <span class="price-current"><?= formatRupiah($game['price']) ?></span>
            <?php endif; ?>
          </div>
          <div style="margin-top:.75rem;">
            <button onclick="addToCart(<?= $game['game_id'] ?>, this)"
                    class="btn btn-primary btn-sm" style="width:100%;">
              🛒 Tambah ke Keranjang
            </button>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div style="text-align:center;margin-top:2rem;">
      <a href="<?= SITE_URL ?>/catalog.php" class="btn btn-outline">Lihat Semua Game →</a>
    </div>
  </div>
</section>

<!-- ── CTA Section ────────────────────────────────────────────── -->
<?php if (!isLoggedIn()): ?>
<section style="background:linear-gradient(135deg,var(--accent) 0%,var(--neon) 100%);padding:3rem 1.5rem;text-align:center;">
  <h2 style="font-size:1.8rem;margin-bottom:.5rem;">Siap Mulai Main?</h2>
  <p style="opacity:.9;margin-bottom:1.5rem;">Daftar sekarang dan dapatkan akses ke ribuan game terbaik!</p>
  <a href="<?= SITE_URL ?>/register.php" class="btn" style="background:#fff;color:var(--accent);font-weight:700;">Daftar Gratis Sekarang</a>
</section>
<?php endif; ?>

<script>
// Client-side genre filter di halaman home
function filterByGenre(genre, clickedBtn) {
  document.querySelectorAll('.filter-chip').forEach(c => c.classList.remove('active'));
  clickedBtn.classList.add('active');

  const cards = document.querySelectorAll('#gamesGrid .game-card');
  cards.forEach(card => {
    const genres = card.dataset.genres || '';
    const show   = genre === 'all' || genres.toLowerCase().includes(genre.toLowerCase());
    card.style.display = show ? '' : 'none';
  });
}
</script>

<?php require_once __DIR__ . '/php/footer.php'; ?>
