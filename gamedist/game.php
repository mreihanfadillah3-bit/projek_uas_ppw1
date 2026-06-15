<?php
require_once __DIR__ . '/config.php';

$gameId = (int)($_GET['id'] ?? 0);
if (!$gameId) { redirect(SITE_URL . '/catalog.php'); }

$pdo = getDB();

// QUERY KOMPLEKS: Game detail + genre + stats (JOIN 5 tabel)
$stmt = $pdo->prepare("
    SELECT g.*,
           gi.image_url AS cover,
           ROUND(AVG(r.rating),1) AS avg_rating,
           COUNT(DISTINCT r.review_id) AS review_count,
           COUNT(DISTINCT oi.order_item_id) AS purchase_count,
           GROUP_CONCAT(DISTINCT ge.genre_name ORDER BY ge.genre_name SEPARATOR ', ') AS genres,
           CASE
             WHEN g.discount > 0 AND (g.discount_end_date IS NULL OR g.discount_end_date > NOW())
             THEN ROUND(g.price * (1 - g.discount / 100), 2)
             ELSE g.price
           END AS effective_price
    FROM game g
    LEFT JOIN game_images gi ON gi.game_id = g.game_id AND gi.image_type = 'cover'
    LEFT JOIN reviews r      ON r.game_id  = g.game_id
    LEFT JOIN order_items oi ON oi.game_id = g.game_id
    LEFT JOIN game_genres gg ON gg.game_id = g.game_id
    LEFT JOIN genres ge      ON ge.genre_id = gg.genre_id
    WHERE g.game_id = ? AND g.is_active = 1
    GROUP BY g.game_id, gi.image_url
");
$stmt->execute([$gameId]);
$game = $stmt->fetch();
if (!$game) { redirect(SITE_URL . '/catalog.php'); }

// Screenshots
$screenshots = $pdo->prepare("SELECT * FROM game_images WHERE game_id = ? AND image_type = 'screenshot' ORDER BY sort_order");
$screenshots->execute([$gameId]);
$screenshots = $screenshots->fetchAll();

// Reviews (JOIN user table)
$reviews = $pdo->prepare("
    SELECT r.*, u.username, u.full_name
    FROM reviews r
    JOIN `user` u ON u.user_id = r.user_id
    WHERE r.game_id = ?
    ORDER BY r.helpful_count DESC, r.created_at DESC
    LIMIT 10
");
$reviews->execute([$gameId]);
$reviews = $reviews->fetchAll();

// User-specific
$userOwns       = false;
$userInCart     = false;
$userInWishlist = false;
$userReview     = null;

if (isLoggedIn()) {
    $uid = $_SESSION['user_id'];
    $userOwns = (bool)$pdo->prepare("SELECT COUNT(*) FROM libraries WHERE user_id=? AND game_id=?")->execute([$uid,$gameId]);
    $r = $pdo->prepare("SELECT COUNT(*) FROM libraries WHERE user_id=? AND game_id=?"); $r->execute([$uid,$gameId]); $userOwns = (bool)$r->fetchColumn();
    $r = $pdo->prepare("SELECT COUNT(*) FROM shopping_carts WHERE user_id=? AND game_id=?"); $r->execute([$uid,$gameId]); $userInCart = (bool)$r->fetchColumn();
    $r = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id=? AND game_id=?"); $r->execute([$uid,$gameId]); $userInWishlist = (bool)$r->fetchColumn();
    $r = $pdo->prepare("SELECT * FROM reviews WHERE user_id=? AND game_id=?"); $r->execute([$uid,$gameId]); $userReview = $r->fetch();
}

// Handle review submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    requireLogin();
    $rating  = (int)$_POST['rating'];
    $text    = trim($_POST['review_text']);
    $rec     = isset($_POST['is_recommended']) ? 1 : 0;
    if ($rating >= 1 && $rating <= 10) {
        try {
            if ($userReview) {
                $pdo->prepare("UPDATE reviews SET rating=?,review_text=?,is_recommended=?,updated_at=NOW() WHERE review_id=?")
                    ->execute([$rating,$text,$rec,$userReview['review_id']]);
                setFlash('success', 'Review berhasil diperbarui!');
            } else {
                $pdo->prepare("INSERT INTO reviews (user_id,game_id,rating,review_text,is_recommended) VALUES (?,?,?,?,?)")
                    ->execute([$_SESSION['user_id'],$gameId,$rating,$text,$rec]);
                setFlash('success', 'Review berhasil dikirim!');
            }
        } catch (Exception $e) {
            setFlash('error', 'Gagal menyimpan review.');
        }
        redirect(SITE_URL . "/game.php?id=$gameId");
    }
}

$pageTitle  = $game['game_title'];
$activePage = 'catalog';
$hasDiscount = $game['discount'] > 0 && (!$game['discount_end_date'] || strtotime($game['discount_end_date']) > time());
$isFree = $game['price'] == 0;

require_once __DIR__ . '/php/header.php';
?>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>

<div class="page-wrapper">
  <div class="container">
    <!-- Breadcrumb -->
    <div style="font-size:.85rem;color:var(--text-400);margin-bottom:1.5rem;">
      <a href="<?= SITE_URL ?>">Beranda</a> › <a href="<?= SITE_URL ?>/catalog.php">Katalog</a> › <?= h($game['game_title']) ?>
    </div>

    <div class="detail-main">
      <!-- Left: info -->
      <div>
        <h1 style="font-size:2rem;margin-bottom:.4rem;"><?= h($game['game_title']) ?></h1>
        <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;color:var(--text-400);font-size:.9rem;">
          <span>👨‍💻 <?= h($game['developer'] ?? '') ?></span>
          <span>🏢 <?= h($game['publisher'] ?? '') ?></span>
          <?php if ($game['release_date']): ?>
          <span>📅 <?= date('d M Y', strtotime($game['release_date'])) ?></span>
          <?php endif; ?>
          <span>💻 <?= h($game['platform'] ?? '') ?></span>
        </div>

        <!-- Cover -->
        <div class="detail-cover" style="margin-bottom:1.25rem;">
          <img src="<?= h($game['cover'] ?? '') ?>" alt="<?= h($game['game_title']) ?>"
               onerror="this.src='https://via.placeholder.com/616x353/161b2e/7c3aed?text=<?= urlencode($game['game_title']) ?>'"
               style="width:100%;aspect-ratio:16/9;object-fit:cover;">
        </div>

        <!-- Screenshots -->
        <?php if (!empty($screenshots)): ?>
        <div class="screenshots" style="margin-bottom:1.5rem;">
          <?php foreach ($screenshots as $ss): ?>
          <img src="<?= h($ss['image_url']) ?>" alt="Screenshot" onclick="openScreenshot('<?= h($ss['image_url']) ?>')"
               onerror="this.style.display='none'">
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Description -->
        <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1.5rem;margin-bottom:1.5rem;">
          <h3 style="margin-bottom:.75rem;">Tentang Game</h3>
          <p style="color:var(--text-200);line-height:1.8;"><?= nl2br(h($game['description'] ?? '')) ?></p>
        </div>

        <!-- Genres -->
        <?php if ($game['genres']): ?>
        <div style="margin-bottom:1.5rem;">
          <h4 style="margin-bottom:.6rem;">Genre</h4>
          <div class="game-genres">
            <?php foreach (explode(', ', $game['genres']) as $gn): ?>
            <a href="<?= SITE_URL ?>/catalog.php?genre=<?= urlencode($gn) ?>" class="genre-tag" style="text-decoration:none;"><?= h($gn) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>

        <!-- Stats -->
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem;">
          <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1rem;text-align:center;">
            <div style="font-size:1.5rem;font-weight:700;font-family:'Rajdhani';color:var(--gold);">
              <?= $game['avg_rating'] ? '★ ' . $game['avg_rating'] : 'N/A' ?>
            </div>
            <div style="font-size:.8rem;color:var(--text-400);"><?= $game['review_count'] ?> ulasan</div>
          </div>
          <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1rem;text-align:center;">
            <div style="font-size:1.5rem;font-weight:700;font-family:'Rajdhani';color:var(--neon);"><?= number_format($game['purchase_count']) ?></div>
            <div style="font-size:.8rem;color:var(--text-400);">Terjual</div>
          </div>
          <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1rem;text-align:center;">
            <div style="font-size:1.5rem;font-weight:700;font-family:'Rajdhani';color:var(--accent-l);"><?= $game['discount'] > 0 ? (int)$game['discount'] . '%' : '0%' ?></div>
            <div style="font-size:.8rem;color:var(--text-400);">Diskon</div>
          </div>
        </div>

        <!-- Reviews Section -->
        <div>
          <h2 style="margin-bottom:1.25rem;">💬 Ulasan Pengguna</h2>

          <!-- Write review form -->
          <?php if (isLoggedIn()): ?>
          <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1.5rem;margin-bottom:1.5rem;">
            <h4 style="margin-bottom:1rem;"><?= $userReview ? 'Edit Ulasanmu' : 'Tulis Ulasan' ?></h4>
            <form method="POST">
              <div class="form-group">
                <label class="form-label">Rating (1-10)</label>
                <!-- Star rating visual - mapped to 1-10 range via 5 stars × 2 -->
                <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.5rem;">
                  <input type="range" name="rating" min="1" max="10"
                         value="<?= $userReview['rating'] ?? 8 ?>" class="form-control"
                         id="ratingRange" oninput="document.getElementById('ratingVal').textContent=this.value"
                         style="padding:0;background:transparent;border:none;">
                  <span id="ratingVal" style="font-size:1.4rem;font-weight:700;color:var(--gold);min-width:30px;">
                    <?= $userReview['rating'] ?? 8 ?>
                  </span>
                  <span style="color:var(--text-400);font-size:.85rem;">/ 10</span>
                </div>
              </div>
              <div class="form-group">
                <label class="form-label">Ulasanmu</label>
                <textarea name="review_text" class="form-control" placeholder="Bagikan pengalamanmu dengan game ini..."><?= h($userReview['review_text'] ?? '') ?></textarea>
              </div>
              <div class="form-group">
                <label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;">
                  <input type="checkbox" name="is_recommended" <?= (!$userReview || $userReview['is_recommended']) ? 'checked' : '' ?>>
                  <span style="font-size:.9rem;">Saya merekomendasikan game ini</span>
                </label>
              </div>
              <button type="submit" name="submit_review" class="btn btn-primary">
                <?= $userReview ? '💾 Perbarui Ulasan' : '✉️ Kirim Ulasan' ?>
              </button>
            </form>
          </div>
          <?php else: ?>
          <div style="background:rgba(124,58,237,.08);border:1px solid rgba(124,58,237,.2);border-radius:var(--radius);padding:1.25rem;margin-bottom:1.5rem;text-align:center;">
            <a href="<?= SITE_URL ?>/login.php">Masuk</a> untuk menulis ulasan
          </div>
          <?php endif; ?>

          <!-- Review list -->
          <?php if (empty($reviews)): ?>
          <div class="empty-state" style="padding:2rem;">
            <div class="icon">💬</div>
            <p>Belum ada ulasan. Jadilah yang pertama!</p>
          </div>
          <?php else: ?>
          <?php foreach ($reviews as $rev): ?>
          <div class="review-card">
            <div class="review-header">
              <div class="reviewer-avatar"><?= strtoupper(substr($rev['username'],0,1)) ?></div>
              <div style="flex:1;">
                <div style="font-weight:600;font-size:.9rem;"><?= h($rev['full_name'] ?: $rev['username']) ?></div>
                <div style="font-size:.78rem;color:var(--text-400);"><?= date('d M Y', strtotime($rev['created_at'])) ?></div>
              </div>
              <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
                <span style="background:rgba(245,158,11,.15);color:var(--gold);padding:.2rem .6rem;border-radius:4px;font-size:.85rem;font-weight:700;">
                  ★ <?= $rev['rating'] ?>/10
                </span>
                <?php if ($rev['is_verified_purchase']): ?>
                <span class="verified-badge">✅ Terverifikasi</span>
                <?php endif; ?>
                <?php if ($rev['is_recommended']): ?>
                <span style="background:rgba(16,185,129,.1);color:var(--green);font-size:.72rem;padding:.15rem .5rem;border-radius:4px;">👍 Rekomen</span>
                <?php endif; ?>
              </div>
            </div>
            <?php if ($rev['review_text']): ?>
            <p style="color:var(--text-200);font-size:.9rem;line-height:1.7;"><?= nl2br(h($rev['review_text'])) ?></p>
            <?php endif; ?>
            <?php if ($rev['helpful_count'] > 0): ?>
            <div style="margin-top:.75rem;font-size:.8rem;color:var(--text-400);">👍 <?= $rev['helpful_count'] ?> orang merasa ini membantu</div>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Sidebar -->
      <div>
        <div class="detail-sidebar">
          <div class="price-block">
            <?php if ($isFree): ?>
            <div class="price-big" style="color:var(--green);">Gratis</div>
            <?php elseif ($hasDiscount): ?>
            <div style="text-decoration:line-through;color:var(--text-400);margin-bottom:.25rem;"><?= formatRupiah($game['price']) ?></div>
            <div style="display:flex;align-items:center;justify-content:center;gap:.5rem;">
              <span style="background:var(--gold);color:var(--bg-900);font-size:.8rem;font-weight:700;padding:.2rem .5rem;border-radius:4px;">-<?= (int)$game['discount'] ?>%</span>
              <span class="price-big"><?= formatRupiah($game['effective_price']) ?></span>
            </div>
            <?php if ($game['discount_end_date']): ?>
            <div style="font-size:.78rem;color:var(--text-400);margin-top:.3rem;">
              Berakhir: <?= date('d M Y', strtotime($game['discount_end_date'])) ?>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <div class="price-big"><?= formatRupiah($game['price']) ?></div>
            <?php endif; ?>
          </div>

          <div class="sidebar-actions">
            <?php if ($userOwns): ?>
            <button class="btn btn-success btn-lg" disabled>✅ Sudah Dimiliki</button>
            <?php else: ?>
            <button onclick="addToCart(<?= $gameId ?>, this)"
                    class="btn btn-primary btn-lg <?= $userInCart ? 'disabled' : '' ?>"
                    <?= $userInCart ? 'disabled' : '' ?>>
              <?= $userInCart ? '✅ Di Keranjang' : '🛒 Tambah ke Keranjang' ?>
            </button>
            <?php if ($userInCart): ?>
            <a href="<?= SITE_URL ?>/cart.php" class="btn btn-neon btn-lg">➡️ Ke Keranjang</a>
            <?php endif; ?>
            <?php endif; ?>

            <?php if (isLoggedIn()): ?>
            <button onclick="toggleWishlist(<?= $gameId ?>, this)"
                    class="btn <?= $userInWishlist ? 'btn-danger' : 'btn-outline' ?> btn-sm">
              <?= $userInWishlist ? '❤️ Di Wishlist' : '🤍 Wishlist' ?>
            </button>
            <?php else: ?>
            <a href="<?= SITE_URL ?>/login.php" class="btn btn-outline btn-sm">🤍 Wishlist</a>
            <?php endif; ?>
          </div>

          <div class="detail-meta">
            <div class="meta-item">
              <label>Developer</label>
              <span><?= h($game['developer'] ?? '-') ?></span>
            </div>
            <div class="meta-item">
              <label>Publisher</label>
              <span><?= h($game['publisher'] ?? '-') ?></span>
            </div>
            <div class="meta-item">
              <label>Platform</label>
              <span><?= h($game['platform'] ?? '-') ?></span>
            </div>
            <div class="meta-item">
              <label>Rilis</label>
              <span><?= $game['release_date'] ? date('Y', strtotime($game['release_date'])) : '-' ?></span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/php/footer.php'; ?>
