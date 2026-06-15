<?php
// admin/users.php
require_once __DIR__ . '/../config.php';
requireLogin();

$pdo = getDB();
$flash = getFlash();

// Toggle user active status
$toggleId = (int)($_GET['toggle'] ?? 0);
if ($toggleId) {
    $pdo->prepare("UPDATE `user` SET is_active = NOT is_active WHERE user_id=?")->execute([$toggleId]);
    setFlash('success', 'Status user diperbarui.');
    redirect(SITE_URL . '/admin/users.php');
}

// QUERY KOMPLEKS: User list dengan statistik (JOIN + subquery aggregasi)
$users = $pdo->query("
    SELECT u.user_id, u.username, u.full_name, u.email, u.is_active, u.is_verified,
           u.created_at, u.avatar,
           COUNT(DISTINCT l.game_id) AS games_owned,
           COUNT(DISTINCT o.order_id) AS total_orders,
           COALESCE(SUM(CASE WHEN o.status='paid' THEN o.total_price ELSE 0 END),0) AS total_spent
    FROM `user` u
    LEFT JOIN libraries l ON l.user_id = u.user_id
    LEFT JOIN orders o    ON o.user_id = u.user_id
    GROUP BY u.user_id
    ORDER BY u.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Kelola User — Admin</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<div id="toast-container"></div>
<div class="admin-layout">
  <aside class="admin-sidebar">
    <div class="admin-sidebar-logo">⬡ Nexus<span>Play</span></div>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/index.php">📊 Dashboard</a>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/games.php">🎮 Kelola Game</a>
    <a class="admin-nav-item active" href="<?= SITE_URL ?>/admin/users.php">👥 Kelola User</a>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/orders.php">📋 Kelola Order</a>
    <div style="padding:1rem 1.25rem;border-top:1px solid var(--bg-500);margin-top:2rem;">
      <a href="<?= SITE_URL ?>/index.php" class="admin-nav-item" style="padding:.5rem 0;font-size:.85rem;">← Kembali ke Toko</a>
    </div>
  </aside>
  <main class="admin-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
    <?php endif; ?>

    <h1 style="font-size:1.4rem;margin-bottom:1.5rem;">👥 Kelola User <span style="color:var(--text-400);font-size:1rem;font-weight:400;">(<?= count($users) ?> akun)</span></h1>

    <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);overflow:hidden;">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>User</th><th>Email</th><th>Bergabung</th><th>Game</th><th>Order</th><th>Total Belanja</th><th>Status</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:.6rem;">
                  <?php if ($u['avatar']): ?>
                  <img src="<?= h($u['avatar']) ?>" alt="" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                  <?php else: ?>
                  <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--neon));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;">
                    <?= strtoupper(substr($u['username'],0,1)) ?>
                  </div>
                  <?php endif; ?>
                  <div>
                    <div style="font-weight:600;font-size:.875rem;"><?= h($u['full_name'] ?: $u['username']) ?></div>
                    <div style="font-size:.75rem;color:var(--text-400);">@<?= h($u['username']) ?></div>
                  </div>
                </div>
              </td>
              <td style="font-size:.85rem;"><?= h($u['email']) ?></td>
              <td style="font-size:.82rem;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
              <td style="text-align:center;"><?= $u['games_owned'] ?></td>
              <td style="text-align:center;"><?= $u['total_orders'] ?></td>
              <td style="color:var(--neon);font-size:.85rem;"><?= formatRupiah($u['total_spent']) ?></td>
              <td>
                <div style="display:flex;flex-direction:column;gap:.25rem;">
                  <span class="status-badge <?= $u['is_active'] ? 'status-paid' : 'status-cancelled' ?>"><?= $u['is_active'] ? 'Aktif' : 'Nonaktif' ?></span>
                  <?php if ($u['is_verified']): ?>
                  <span class="status-badge" style="background:rgba(6,182,212,.1);color:var(--neon);">Terverif.</span>
                  <?php endif; ?>
                </div>
              </td>
              <td>
                <a href="?toggle=<?= $u['user_id'] ?>" class="btn <?= $u['is_active'] ? 'btn-danger' : 'btn-success' ?> btn-sm"
                   onclick="return confirm('<?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> user ini?')">
                  <?= $u['is_active'] ? '🚫 Nonaktif' : '✅ Aktifkan' ?>
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>
<script src="<?= SITE_URL ?>/js/main.js"></script>
</body>
</html>
