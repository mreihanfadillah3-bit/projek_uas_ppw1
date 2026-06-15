<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pdo = getDB();
$uid = $_SESSION['user_id'];

// QUERY KOMPLEKS: Library user — JOIN library, game, order_items, orders
$games = $pdo->prepare("
    SELECT l.library_id, l.added_at,
           g.game_id, g.game_title, g.developer, g.platform,
           gi.image_url AS cover,
           oi.price_at_purchase,
           o.order_id,
           ROUND(AVG(r.rating),1) AS avg_rating,
           COUNT(DISTINCT r2.review_id) AS total_reviews,
           ur.rating AS user_rating, ur.review_text AS user_review
    FROM libraries l
    JOIN game g        ON g.game_id        = l.game_id
    JOIN order_items oi ON oi.order_item_id = l.order_item_id
    JOIN orders o      ON o.order_id        = oi.order_id
    LEFT JOIN game_images gi ON gi.game_id  = g.game_id AND gi.image_type = 'cover'
    LEFT JOIN reviews r      ON r.game_id   = g.game_id
    LEFT JOIN reviews r2     ON r2.game_id  = g.game_id
    LEFT JOIN reviews ur     ON ur.game_id  = g.game_id AND ur.user_id = l.user_id
    WHERE l.user_id = ?
    GROUP BY l.library_id, g.game_id, gi.image_url, oi.price_at_purchase, o.order_id, ur.rating, ur.review_text
    ORDER BY l.added_at DESC
");
$games->execute([$uid]);
$games = $games->fetchAll();

$pageTitle  = 'Library Saya';
$activePage = 'library';
require_once __DIR__ . '/php/header.php';
?>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>

<div class="page-wrapper">
  <div class="container">
    <div class="section-header" style="margin-bottom:1.5rem;">
      <div>
        <h1 class="section-title">📦 Library <span>Saya</span></h1>
        <p style="color:var(--text-400);font-size:.9rem;margin-top:.3rem;"><?= count($games) ?> game dimiliki</p>
      </div>
      <a href="<?= SITE_URL ?>/catalog.php" class="btn btn-primary btn-sm">+ Tambah Game</a>
    </div>

    <?php if (empty($games)): ?>
    <div class="empty-state">
      <div class="icon">📦</div>
      <h3>Library-mu masih kosong</h3>
      <p>Beli game pertamamu dan mulai koleksimu!</p>
      <a href="<?= SITE_URL ?>/catalog.php" class="btn btn-primary">🎮 Jelajahi Katalog</a>
    </div>
    <?php else: ?>

    <!-- Search bar library -->
    <div style="margin-bottom:1.25rem;">
      <div class="nav-search" style="max-width:320px;">
        <span>🔍</span>
        <input type="text" id="librarySearch" placeholder="Cari di library..." style="width:100%;" oninput="filterLibrary(this.value)">
      </div>
    </div>

    <div class="library-grid" id="libraryGrid">
      <?php foreach ($games as $game): ?>
      <div class="library-card" data-title="<?= strtolower(h($game['game_title'])) ?>">
        <a href="<?= SITE_URL ?>/game.php?id=<?= $game['game_id'] ?>">
          <img src="<?= h($game['cover'] ?? '') ?>" alt="<?= h($game['game_title']) ?>"
               onerror="this.src='https://via.placeholder.com/460x215/161b2e/7c3aed?text=<?= urlencode($game['game_title']) ?>'">
        </a>
        <div class="library-card-body">
          <div class="game-title" style="font-size:.95rem;margin-bottom:.2rem;">
            <a href="<?= SITE_URL ?>/game.php?id=<?= $game['game_id'] ?>" style="color:var(--text-100);text-decoration:none;">
              <?= h($game['game_title']) ?>
            </a>
          </div>
          <div class="game-dev" style="margin-bottom:.5rem;"><?= h($game['developer'] ?? '') ?></div>

          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.4rem;margin-bottom:.6rem;">
            <?php if ($game['avg_rating']): ?>
            <span style="color:var(--gold);font-size:.82rem;">★ <?= $game['avg_rating'] ?> (<?= $game['total_reviews'] ?>)</span>
            <?php endif; ?>
            <span style="font-size:.75rem;color:var(--text-400);"><?= date('d M Y', strtotime($game['added_at'])) ?></span>
          </div>

          <?php if ($game['user_rating']): ?>
          <div style="background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.2);border-radius:6px;padding:.4rem .6rem;font-size:.78rem;color:var(--gold);margin-bottom:.5rem;">
            ⭐ Ulasanmu: <?= $game['user_rating'] ?>/10
          </div>
          <?php endif; ?>

          <div style="font-size:.78rem;color:var(--text-400);">
            Dibeli: <?= $game['price_at_purchase'] == 0 ? 'Gratis' : formatRupiah($game['price_at_purchase']) ?>
          </div>

          <div style="margin-top:.75rem;display:flex;gap:.4rem;">
            <a href="<?= SITE_URL ?>/game.php?id=<?= $game['game_id'] ?>#review" class="btn btn-outline btn-sm" style="flex:1;text-align:center;">
              <?= $game['user_review'] ? '✏️ Edit Review' : '💬 Review' ?>
            </a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
function filterLibrary(query) {
  const q = query.toLowerCase();
  document.querySelectorAll('#libraryGrid .library-card').forEach(card => {
    const title = card.dataset.title || '';
    card.style.display = title.includes(q) ? '' : 'none';
  });
}
</script>

<?php require_once __DIR__ . '/php/footer.php'; ?>
