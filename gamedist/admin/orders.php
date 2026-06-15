<?php
// admin/orders.php
require_once __DIR__ . '/../config.php';
requireLogin();

$pdo   = getDB();
$flash = getFlash();

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $oid    = (int)$_POST['order_id'];
    $status = $_POST['status'];
    $allowed = ['paid','pending','cancelled','refunded'];
    if (in_array($status, $allowed)) {
        $pdo->prepare("UPDATE orders SET status=? WHERE order_id=?")->execute([$status,$oid]);
        setFlash('success', "Status order #$oid berhasil diperbarui.");
    }
    redirect(SITE_URL . '/admin/orders.php');
}

// Filter
$filterStatus = $_GET['status'] ?? 'all';
$where = $filterStatus !== 'all' ? "WHERE o.status = " . $pdo->quote($filterStatus) : '';

// QUERY KOMPLEKS: Orders dengan detail user + item count + game list
$orders = $pdo->query("
    SELECT o.order_id, o.created_at, o.status, o.total_price, o.discount_amount,
           o.payment_method,
           u.username, u.full_name, u.email,
           COUNT(DISTINCT oi.order_item_id) AS item_count,
           GROUP_CONCAT(DISTINCT g.game_title SEPARATOR ' | ') AS game_list
    FROM orders o
    JOIN `user` u       ON u.user_id   = o.user_id
    JOIN order_items oi ON oi.order_id = o.order_id
    JOIN game g         ON g.game_id   = oi.game_id
    $where
    GROUP BY o.order_id, u.username, u.full_name, u.email
    ORDER BY o.created_at DESC
    LIMIT 100
")->fetchAll();

$statusLabel = ['paid'=>'Lunas','pending'=>'Menunggu','cancelled'=>'Dibatalkan','refunded'=>'Dikembalikan'];
$statusClass = ['paid'=>'status-paid','pending'=>'status-pending','cancelled'=>'status-cancelled','refunded'=>'status-refunded'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Kelola Order — Admin</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<div id="toast-container"></div>
<div class="admin-layout">
  <aside class="admin-sidebar">
    <div class="admin-sidebar-logo">⬡ Nexus<span>Play</span></div>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/index.php">📊 Dashboard</a>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/games.php">🎮 Kelola Game</a>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/users.php">👥 Kelola User</a>
    <a class="admin-nav-item active" href="<?= SITE_URL ?>/admin/orders.php">📋 Kelola Order</a>
    <div style="padding:1rem 1.25rem;border-top:1px solid var(--bg-500);margin-top:2rem;">
      <a href="<?= SITE_URL ?>/index.php" class="admin-nav-item" style="padding:.5rem 0;font-size:.85rem;">← Kembali ke Toko</a>
    </div>
  </aside>
  <main class="admin-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
    <?php endif; ?>

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem;">
      <h1 style="font-size:1.4rem;">📋 Kelola Order</h1>
      <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
        <?php foreach (['all'=>'Semua','paid'=>'Lunas','pending'=>'Menunggu','cancelled'=>'Dibatalkan','refunded'=>'Dikembalikan'] as $s=>$l): ?>
        <a href="?status=<?= $s ?>" class="btn <?= $filterStatus===$s ? 'btn-primary' : 'btn-outline' ?> btn-sm"><?= $l ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);overflow:hidden;">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>#Order</th><th>User</th><th>Game</th><th>Metode</th><th>Diskon</th><th>Total</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
            <tr>
              <td style="font-weight:600;color:var(--accent-l);">#<?= $o['order_id'] ?></td>
              <td>
                <div style="font-size:.875rem;font-weight:600;"><?= h($o['full_name'] ?: $o['username']) ?></div>
                <div style="font-size:.75rem;color:var(--text-400);"><?= h($o['email']) ?></div>
              </td>
              <td style="font-size:.8rem;max-width:180px;">
                <?= h(mb_substr($o['game_list'],0,60)) ?><?= mb_strlen($o['game_list'])>60 ? '...' : '' ?>
                <div style="color:var(--text-400);font-size:.72rem;"><?= $o['item_count'] ?> item</div>
              </td>
              <td style="font-size:.82rem;"><?= h(str_replace('_',' ',ucfirst($o['payment_method'] ?? '-'))) ?></td>
              <td style="color:var(--green);font-size:.85rem;"><?= $o['discount_amount']>0 ? '-'.formatRupiah($o['discount_amount']) : '-' ?></td>
              <td style="font-weight:700;color:var(--neon);"><?= formatRupiah($o['total_price']) ?></td>
              <td style="font-size:.78rem;"><?= date('d M Y\nH:i', strtotime($o['created_at'])) ?></td>
              <td><span class="status-badge <?= $statusClass[$o['status']] ?? '' ?>"><?= $statusLabel[$o['status']] ?? $o['status'] ?></span></td>
              <td>
                <form method="POST" style="display:flex;gap:.3rem;align-items:center;">
                  <input type="hidden" name="order_id" value="<?= $o['order_id'] ?>">
                  <select name="status" class="form-control" style="padding:.3rem .5rem;font-size:.8rem;min-width:100px;">
                    <?php foreach (['paid','pending','cancelled','refunded'] as $s): ?>
                    <option value="<?= $s ?>" <?= $o['status']===$s?'selected':'' ?>><?= $statusLabel[$s] ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button type="submit" name="update_status" class="btn btn-primary btn-sm">✓</button>
                </form>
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
