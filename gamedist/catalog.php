<?php
require_once __DIR__ . '/config.php';
$pageTitle  = 'Katalog Game';
$activePage = 'catalog';

$pdo = getDB();

// Params
$q     = trim($_GET['q']     ?? '');
$genre = trim($_GET['genre'] ?? 'all');
$sort  = $_GET['sort']       ?? 'popular';
$page  = max(1, (int)($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

// Genres
$genres = $pdo->query("SELECT * FROM genres ORDER BY genre_name")->fetchAll();

// Build query — QUERY KOMPLEKS: JOIN 4 tabel + filter + ORDER dinamis
$where  = ['g.is_active = 1'];
$params = [];

if ($q !== '') {
    $where[]  = '(g.game_title LIKE ? OR g.developer LIKE ? OR g.description LIKE ?)';
    $like     = "%$q%";
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($genre !== 'all') {
    $where[]  = 'ge.genre_name = ?';
    $params[] = $genre;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$orderMap = [
    'popular'  => 'purchase_count DESC',
    'newest'   => 'g.game_id DESC',
    'price_asc'  => 'effective_price ASC',
    'price_desc' => 'effective_price DESC',
    'rating'   => 'avg_rating DESC',
    'discount' => 'g.discount DESC',
];
$orderSql = $orderMap[$sort] ?? 'purchase_count DESC';

$countSql = "
    SELECT COUNT(DISTINCT g.game_id)
    FROM game g
    LEFT JOIN game_genres gg ON gg.game_id = g.game_id
    LEFT JOIN genres ge      ON ge.genre_id = gg.genre_id
    $whereSql
";
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$totalGames = (int)$stmt->fetchColumn();
$totalPages = max(1, ceil($totalGames / $limit));

$sql = "
    SELECT g.game_id, g.game_title, g.price, g.discount, g.discount_end_date, g.developer, g.platform,
           gi.image_url AS cover,
           ROUND(AVG(r.rating),1) AS avg_rating,
           COUNT(DISTINCT r.review_id) AS review_count,
           COUNT(DISTINCT oi.order_item_id) AS purchase_count,
           GROUP_CONCAT(DISTINCT ge2.genre_name ORDER BY ge2.genre_name SEPARATOR ', ') AS genres,
           CASE
             WHEN g.discount > 0 AND (g.discount_end_date IS NULL OR g.discount_end_date > NOW())
             THEN ROUND(g.price * (1 - g.discount / 100), 2)
             ELSE g.price
           END AS effective_price
    FROM game g
    LEFT JOIN game_images gi  ON gi.game_id  = g.game_id AND gi.image_type = 'cover'
    LEFT JOIN reviews r       ON r.game_id   = g.game_id
    LEFT JOIN order_items oi  ON oi.game_id  = g.game_id
    LEFT JOIN game_genres gg  ON gg.game_id  = g.game_id
    LEFT JOIN genres ge       ON ge.genre_id = gg.genre_id
    LEFT JOIN game_genres gg2 ON gg2.game_id = g.game_id
    LEFT JOIN genres ge2      ON ge2.genre_id = gg2.genre_id
    $whereSql
    GROUP BY g.game_id, gi.image_url
    ORDER BY $orderSql
    LIMIT $limit OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$games = $stmt->fetchAll();

require_once __DIR__ . '/php/header.php';
?>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>

<div class="page-wrapper">
  <div class="container">
    <!-- Header -->
    <div style="margin-bottom:1.5rem;">
      <h1 class="section-title">🎮 Katalog <span>Game</span></h1>
      <p style="color:var(--text-400);font-size:.9rem;margin-top:.3rem;">
        Menampilkan <?= $totalGames ?> game<?= $q ? " untuk \"$q\"" : '' ?>
      </p>
    </div>

    <!-- Search bar (visible on catalog) -->
    <div style="margin-bottom:1.25rem;">
      <form action="" method="GET" style="display:flex;gap:.75rem;flex-wrap:wrap;">
        <input type="hidden" name="genre" value="<?= h($genre) ?>">
        <input type="hidden" name="sort"  value="<?= h($sort) ?>">
        <div class="nav-search catalog-search-bar" style="flex:1;min-width:200px;max-width:400px;">
          <span>🔍</span>
          <input type="text" name="q" placeholder="Cari game, developer..." value="<?= h($q) ?>" class="catalog-search" style="width:100%;">
        </div>
        <button type="submit" class="btn btn-primary">Cari</button>
        <?php if ($q || $genre !== 'all'): ?>
        <a href="<?= SITE_URL ?>/catalog.php" class="btn btn-outline">✕ Reset</a>
        <?php endif; ?>
      </form>
    </div>

    <!-- Filters -->
    <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;margin-bottom:1.5rem;">
      <div class="filters-bar" style="padding:0;margin:0;flex:1;">
        <a href="?q=<?= urlencode($q) ?>&genre=all&sort=<?= h($sort) ?>"
           class="filter-chip <?= $genre === 'all' ? 'active' : '' ?>">Semua</a>
        <?php foreach ($genres as $g): ?>
        <a href="?q=<?= urlencode($q) ?>&genre=<?= urlencode($g['genre_name']) ?>&sort=<?= h($sort) ?>"
           class="filter-chip <?= $genre === $g['genre_name'] ? 'active' : '' ?>">
          <?= h($g['genre_name']) ?>
        </a>
        <?php endforeach; ?>
      </div>
      <select class="sort-select" onchange="window.location='?q=<?= urlencode($q) ?>&genre=<?= urlencode($genre) ?>&sort='+this.value">
        <option value="popular"   <?= $sort==='popular'   ?'selected':'' ?>>Terpopuler</option>
        <option value="newest"    <?= $sort==='newest'    ?'selected':'' ?>>Terbaru</option>
        <option value="rating"    <?= $sort==='rating'    ?'selected':'' ?>>Rating Tertinggi</option>
        <option value="price_asc" <?= $sort==='price_asc' ?'selected':'' ?>>Harga: Murah</option>
        <option value="price_desc"<?= $sort==='price_desc'?'selected':'' ?>>Harga: Mahal</option>
        <option value="discount"  <?= $sort==='discount'  ?'selected':'' ?>>Diskon Terbesar</option>
      </select>
    </div>

    <!-- Games grid -->
    <?php if (empty($games)): ?>
    <div class="empty-state">
      <div class="icon">🎮</div>
      <h3>Game tidak ditemukan</h3>
      <p>Coba ubah kata kunci atau filter yang kamu gunakan.</p>
      <a href="<?= SITE_URL ?>/catalog.php" class="btn btn-primary">Lihat Semua Game</a>
    </div>
    <?php else: ?>
    <div class="games-grid">
      <?php foreach ($games as $game):
        $hasDiscount = $game['discount'] > 0 && (!$game['discount_end_date'] || strtotime($game['discount_end_date']) > time());
        $isFree = $game['price'] == 0;
      ?>
      <div class="game-card">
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
          <div class="game-dev"><?= h($game['developer'] ?? '') ?></div>
          <?php if ($game['avg_rating']): ?>
          <div class="game-rating">★ <?= $game['avg_rating'] ?> <span>(<?= $game['review_count'] ?>)</span></div>
          <?php endif; ?>
          <?php if ($game['genres']): ?>
          <div class="game-genres">
            <?php foreach (array_slice(explode(', ', $game['genres']), 0, 2) as $gn): ?>
            <span class="genre-tag"><?= h($gn) ?></span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="game-price-row" style="margin-top:auto;">
            <?php if ($isFree): ?>
              <span class="price-free">Gratis</span>
            <?php elseif ($hasDiscount): ?>
              <span class="price-original"><?= formatRupiah($game['price']) ?></span>
              <span class="price-current"><?= formatRupiah($game['effective_price']) ?></span>
            <?php else: ?>
              <span class="price-current"><?= formatRupiah($game['price']) ?></span>
            <?php endif; ?>
          </div>
          <button onclick="addToCart(<?= $game['game_id'] ?>, this)"
                  class="btn btn-primary btn-sm" style="width:100%;margin-top:.75rem;">
            🛒 Tambah ke Keranjang
          </button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <?php if ($page > 1): ?>
      <a href="?q=<?= urlencode($q) ?>&genre=<?= urlencode($genre) ?>&sort=<?= h($sort) ?>&page=<?= $page-1 ?>" class="page-btn">‹</a>
      <?php endif; ?>
      <?php for ($i = max(1, $page-2); $i <= min($totalPages, $page+2); $i++): ?>
      <a href="?q=<?= urlencode($q) ?>&genre=<?= urlencode($genre) ?>&sort=<?= h($sort) ?>&page=<?= $i ?>"
         class="page-btn <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor; ?>
      <?php if ($page < $totalPages): ?>
      <a href="?q=<?= urlencode($q) ?>&genre=<?= urlencode($genre) ?>&sort=<?= h($sort) ?>&page=<?= $page+1 ?>" class="page-btn">›</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/php/footer.php'; ?>
