<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$pdo = getDB();

// Stats dashboard
$totalGames   = $pdo->query("SELECT COUNT(*) FROM game WHERE is_active=1")->fetchColumn();
$totalUsers   = $pdo->query("SELECT COUNT(*) FROM `user` WHERE is_active=1")->fetchColumn();
$totalOrders  = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='paid'")->fetchColumn();
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(total_price),0) FROM orders WHERE status='paid'")->fetchColumn();

// Recent orders (QUERY KOMPLEKS: JOIN user + order_items + game)
$recentOrders = $pdo->query("
    SELECT o.order_id, o.created_at, o.status, o.total_price, o.payment_method,
           u.username, u.full_name,
           COUNT(oi.order_item_id) AS item_count
    FROM orders o
    JOIN `user` u        ON u.user_id  = o.user_id
    JOIN order_items oi  ON oi.order_id = o.order_id
    GROUP BY o.order_id, u.username, u.full_name
    ORDER BY o.created_at DESC
    LIMIT 10
")->fetchAll();

// Top games (dari view)
$topGames = $pdo->query("
    SELECT g.game_id, g.game_title, g.developer,
           COUNT(oi.order_item_id) AS sold,
           COALESCE(SUM(oi.price_at_purchase),0) AS revenue,
           gi.image_url AS cover
    FROM game g
    LEFT JOIN order_items oi ON oi.game_id=g.game_id
    LEFT JOIN orders o       ON o.order_id=oi.order_id AND o.status='paid'
    LEFT JOIN game_images gi ON gi.game_id=g.game_id AND gi.image_type='cover'
    GROUP BY g.game_id, gi.image_url
    ORDER BY sold DESC
    LIMIT 5
")->fetchAll();

$pageTitle  = 'Admin Panel';
$activePage = 'admin';

$statusLabel = ['paid'=>'Lunas','pending'=>'Menunggu','cancelled'=>'Dibatalkan','refunded'=>'Dikembalikan'];
$statusClass = ['paid'=>'status-paid','pending'=>'status-pending','cancelled'=>'status-cancelled','refunded'=>'status-refunded'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel — <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<div id="toast-container"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>

<div class="admin-layout">
  <!-- Sidebar -->
  <aside class="admin-sidebar">
    <div class="admin-sidebar-logo">⬡ Nexus<span>Play</span></div>
    <a class="admin-nav-item active" href="<?= SITE_URL ?>/admin/index.php">📊 Dashboard</a>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/games.php">🎮 Kelola Game</a>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/users.php">👥 Kelola User</a>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/orders.php">📋 Kelola Order</a>
    <div style="margin-top:auto;padding:1rem 1.25rem;border-top:1px solid var(--bg-500);margin-top:2rem;">
      <a href="<?= SITE_URL ?>/index.php" class="admin-nav-item" style="padding:.5rem 0;font-size:.85rem;">← Kembali ke Toko</a>
    </div>
  </aside>

  <!-- Content -->
  <main class="admin-content">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:2rem;">
      <div>
        <h1 style="font-size:1.6rem;margin-bottom:.2rem;">Dashboard Admin</h1>
        <p style="color:var(--text-400);font-size:.875rem;">Selamat datang, <?= h(getCurrentUser()['full_name'] ?: getCurrentUser()['username']) ?></p>
      </div>
      <a href="<?= SITE_URL ?>/admin/games.php?action=add" class="btn btn-primary">+ Tambah Game</a>
    </div>

    <!-- Stat cards -->
    <div class="stats-cards">
      <div class="stat-card">
        <div class="stat-icon purple">🎮</div>
        <div>
          <div class="stat-value"><?= number_format($totalGames) ?></div>
          <div class="stat-label">Total Game</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon cyan">👥</div>
        <div>
          <div class="stat-value"><?= number_format($totalUsers) ?></div>
          <div class="stat-label">Total User</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon gold">📋</div>
        <div>
          <div class="stat-value"><?= number_format($totalOrders) ?></div>
          <div class="stat-label">Order Lunas</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon green">💰</div>
        <div>
          <div class="stat-value" style="font-size:1.1rem;"><?= formatRupiah($totalRevenue) ?></div>
          <div class="stat-label">Total Pendapatan</div>
        </div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 320px;gap:1.5rem;">
      <!-- Recent orders -->
      <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);overflow:hidden;">
        <div style="padding:1.1rem 1.25rem;border-bottom:1px solid var(--bg-600);display:flex;align-items:center;justify-content:space-between;">
          <h3 style="font-size:1rem;">Order Terbaru</h3>
          <a href="<?= SITE_URL ?>/admin/orders.php" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>#</th><th>User</th><th>Item</th><th>Total</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php foreach ($recentOrders as $o): ?>
              <tr>
                <td style="color:var(--accent-l);font-weight:600;">#<?= $o['order_id'] ?></td>
                <td>
                  <div style="font-size:.875rem;"><?= h($o['full_name'] ?: $o['username']) ?></div>
                  <div style="font-size:.75rem;color:var(--text-400);"><?= date('d M, H:i', strtotime($o['created_at'])) ?></div>
                </td>
                <td style="font-size:.85rem;"><?= $o['item_count'] ?> game</td>
                <td style="font-weight:600;color:var(--neon);font-size:.9rem;"><?= formatRupiah($o['total_price']) ?></td>
                <td><span class="status-badge <?= $statusClass[$o['status']] ?? '' ?>"><?= $statusLabel[$o['status']] ?? $o['status'] ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Top games -->
      <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);overflow:hidden;">
        <div style="padding:1.1rem 1.25rem;border-bottom:1px solid var(--bg-600);">
          <h3 style="font-size:1rem;">🏆 Game Terlaris</h3>
        </div>
        <div style="padding:.75rem;">
          <?php foreach ($topGames as $i => $tg): ?>
          <div style="display:flex;align-items:center;gap:.75rem;padding:.6rem 0;border-bottom:1px solid var(--bg-700);">
            <span style="font-size:1.1rem;font-weight:700;color:var(--text-400);min-width:24px;"><?= $i+1 ?></span>
            <img src="<?= h($tg['cover'] ?? '') ?>" alt="" style="width:48px;border-radius:4px;"
                 onerror="this.style.display='none'">
            <div style="flex:1;min-width:0;">
              <div style="font-size:.85rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= h($tg['game_title']) ?></div>
              <div style="font-size:.75rem;color:var(--text-400);"><?= $tg['sold'] ?> terjual</div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<script src="<?= SITE_URL ?>/js/main.js"></script>
</body>
</html>
