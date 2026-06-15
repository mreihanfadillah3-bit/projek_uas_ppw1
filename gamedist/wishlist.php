<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pdo = getDB();
$uid = $_SESSION['user_id'];

// QUERY KOMPLEKS: Wishlist + info game + cek kepemilikan + cek cart (subquery)
$wishlist = $pdo->prepare("
    SELECT w.wishlist_id, w.added_at,
           g.game_id, g.game_title, g.developer, g.price, g.discount, g.discount_end_date,
           gi.image_url AS cover,
           ROUND(AVG(r.rating),1) AS avg_rating,
           COUNT(DISTINCT r.review_id) AS review_count,
           GROUP_CONCAT(DISTINCT ge.genre_name SEPARATOR ', ') AS genres,
           CASE
             WHEN g.discount>0 AND (g.discount_end_date IS NULL OR g.discount_end_date>NOW())
             THEN ROUND(g.price*(1-g.discount/100),2)
             ELSE g.price
           END AS effective_price,
           (SELECT COUNT(*) FROM libraries l WHERE l.user_id=w.user_id AND l.game_id=g.game_id) AS already_owned,
           (SELECT COUNT(*) FROM shopping_carts sc WHERE sc.user_id=w.user_id AND sc.game_id=g.game_id) AS in_cart
    FROM wishlist w
    JOIN game g ON g.game_id=w.game_id
    LEFT JOIN game_images gi ON gi.game_id=g.game_id AND gi.image_type='cover'
    LEFT JOIN reviews r      ON r.game_id=g.game_id
    LEFT JOIN game_genres gg ON gg.game_id=g.game_id
    LEFT JOIN genres ge      ON ge.genre_id=gg.genre_id
    WHERE w.user_id=?
    GROUP BY w.wishlist_id, g.game_id, gi.image_url
    ORDER BY w.added_at DESC
");
$wishlist->execute([$uid]);
$wishlist = $wishlist->fetchAll();

$pageTitle  = 'Wishlist Saya';
$activePage = 'wishlist';
require_once __DIR__ . '/php/header.php';
?>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>

<div class="page-wrapper">
  <div class="container">
    <div class="section-header" style="margin-bottom:1.5rem;">
      <div>
        <h1 class="section-title">❤️ <span>Wishlist</span> Saya</h1>
        <p style="color:var(--text-400);font-size:.9rem;margin-top:.3rem;"><?= count($wishlist) ?> game di wishlist</p>
      </div>
    </div>

    <?php if (empty($wishlist)): ?>
    <div class="empty-state">
      <div class="icon">❤️</div>
      <h3>Wishlist-mu masih kosong</h3>
      <p>Tambahkan game yang ingin kamu beli nanti ke wishlist.</p>
      <a href="<?= SITE_URL ?>/catalog.php" class="btn btn-primary">🎮 Jelajahi Katalog</a>
    </div>
    <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1.25rem;">
      <?php foreach ($wishlist as $item):
        $hasDiscount = $item['discount'] > 0 && (!$item['discount_end_date'] || strtotime($item['discount_end_date']) > time());
        $isFree = $item['price'] == 0;
      ?>
      <div class="game-card" id="wish-<?= $item['wishlist_id'] ?>">
        <div class="game-card-img">
          <a href="<?= SITE_URL ?>/game.php?id=<?= $item['game_id'] ?>">
            <img src="<?= h($item['cover'] ?? '') ?>" alt="<?= h($item['game_title']) ?>"
                 onerror="this.src='https://via.placeholder.com/460x215/161b2e/7c3aed?text=<?= urlencode($item['game_title']) ?>'">
          </a>
          <?php if ($isFree): ?>
          <span class="game-badge free">GRATIS</span>
          <?php elseif ($hasDiscount): ?>
          <span class="game-badge">-<?= (int)$item['discount'] ?>%</span>
          <?php endif; ?>
        </div>
        <div class="game-card-body">
          <a href="<?= SITE_URL ?>/game.php?id=<?= $item['game_id'] ?>" style="text-decoration:none;color:inherit;">
            <div class="game-title"><?= h($item['game_title']) ?></div>
          </a>
          <div class="game-dev"><?= h($item['developer'] ?? '') ?></div>
          <?php if ($item['avg_rating']): ?>
          <div class="game-rating">★ <?= $item['avg_rating'] ?> <span>(<?= $item['review_count'] ?>)</span></div>
          <?php endif; ?>
          <?php if ($item['genres']): ?>
          <div class="game-genres">
            <?php foreach (array_slice(explode(', ', $item['genres']), 0, 2) as $gn): ?>
            <span class="genre-tag"><?= h($gn) ?></span>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
          <div class="game-price-row" style="margin-top:auto;">
            <?php if ($isFree): ?>
              <span class="price-free">Gratis</span>
            <?php elseif ($hasDiscount): ?>
              <span class="price-original"><?= formatRupiah($item['price']) ?></span>
              <span class="price-current"><?= formatRupiah($item['effective_price']) ?></span>
            <?php else: ?>
              <span class="price-current"><?= formatRupiah($item['price']) ?></span>
            <?php endif; ?>
          </div>

          <div style="display:flex;gap:.4rem;margin-top:.75rem;">
            <?php if ($item['already_owned']): ?>
            <button class="btn btn-success btn-sm" style="flex:1;" disabled>✅ Dimiliki</button>
            <?php elseif ($item['in_cart']): ?>
            <a href="<?= SITE_URL ?>/cart.php" class="btn btn-neon btn-sm" style="flex:1;text-align:center;">🛒 Di Keranjang</a>
            <?php else: ?>
            <button onclick="addToCart(<?= $item['game_id'] ?>, this)" class="btn btn-primary btn-sm" style="flex:1;">
              🛒 Beli
            </button>
            <?php endif; ?>
            <button onclick="removeFromWishlist(<?= $item['wishlist_id'] ?>, this)"
                    class="btn btn-outline btn-sm" title="Hapus dari wishlist">✕</button>
          </div>
          <div style="font-size:.75rem;color:var(--text-400);margin-top:.4rem;">
            Ditambahkan <?= date('d M Y', strtotime($item['added_at'])) ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
async function removeFromWishlist(wishlistId, btn) {
  const card = document.getElementById('wish-' + wishlistId);
  try {
    // Find game_id from sibling cart button or use direct delete
    const res  = await fetch(SITE_URL + '/php/wishlist_remove.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({wishlist_id: wishlistId})
    });
    const data = await res.json();
    if (data.success) {
      if (card) card.remove();
      Toast.show('Dihapus dari wishlist.', 'info');
    }
  } catch(e) {
    Toast.show('Gagal menghapus.', 'error');
  }
}
</script>

<?php require_once __DIR__ . '/php/footer.php'; ?>
