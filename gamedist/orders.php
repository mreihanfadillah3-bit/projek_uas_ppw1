<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pdo = getDB();
$uid = $_SESSION['user_id'];

// QUERY KOMPLEKS: Riwayat order + detail item (JOIN 4 tabel)
$orders = $pdo->prepare("
    SELECT o.order_id, o.created_at, o.status, o.payment_method,
           o.total_price, o.discount_amount,
           COUNT(oi.order_item_id) AS item_count,
           GROUP_CONCAT(g.game_title ORDER BY g.game_title SEPARATOR ', ') AS game_titles
    FROM orders o
    JOIN order_items oi ON oi.order_id = o.order_id
    JOIN game g         ON g.game_id   = oi.game_id
    WHERE o.user_id = ?
    GROUP BY o.order_id
    ORDER BY o.created_at DESC
");
$orders->execute([$uid]);
$orders = $orders->fetchAll();

// Detail per order (jika diminta)
$detailOrderId = (int)($_GET['order'] ?? 0);
$orderDetail   = [];
if ($detailOrderId) {
    $d = $pdo->prepare("
        SELECT oi.*, g.game_title, g.developer, gi.image_url AS cover, o.status
        FROM order_items oi
        JOIN game g  ON g.game_id   = oi.game_id
        JOIN orders o ON o.order_id = oi.order_id
        LEFT JOIN game_images gi ON gi.game_id = g.game_id AND gi.image_type='cover'
        WHERE oi.order_id=? AND o.user_id=?
    ");
    $d->execute([$detailOrderId, $uid]);
    $orderDetail = $d->fetchAll();
}

$pageTitle  = 'Riwayat Order';
$activePage = '';
require_once __DIR__ . '/php/header.php';

$statusLabel = ['paid'=>'Lunas','pending'=>'Menunggu','cancelled'=>'Dibatalkan','refunded'=>'Dikembalikan'];
$statusClass = ['paid'=>'status-paid','pending'=>'status-pending','cancelled'=>'status-cancelled','refunded'=>'status-refunded'];
?>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>

<div class="page-wrapper">
  <div class="container">
    <h1 class="section-title" style="margin-bottom:1.5rem;">📋 Riwayat <span>Order</span></h1>

    <?php if (empty($orders)): ?>
    <div class="empty-state">
      <div class="icon">📋</div>
      <h3>Belum ada order</h3>
      <p>Beli game pertamamu dan mulailah bersenang-senang!</p>
      <a href="<?= SITE_URL ?>/catalog.php" class="btn btn-primary">🎮 Jelajahi Katalog</a>
    </div>
    <?php else: ?>

    <!-- Detail panel -->
    <?php if ($detailOrderId && !empty($orderDetail)): ?>
    <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1.5rem;margin-bottom:1.5rem;">
      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;">
        <h3>Detail Order #<?= $detailOrderId ?></h3>
        <a href="<?= SITE_URL ?>/orders.php" class="btn btn-outline btn-sm">✕ Tutup</a>
      </div>
      <?php foreach ($orderDetail as $di): ?>
      <div style="display:flex;align-items:center;gap:1rem;padding:.75rem 0;border-bottom:1px solid var(--bg-600);">
        <img src="<?= h($di['cover'] ?? '') ?>" alt="" style="width:80px;border-radius:6px;"
             onerror="this.style.display='none'">
        <div style="flex:1;">
          <div style="font-weight:600;"><?= h($di['game_title']) ?></div>
          <div style="font-size:.82rem;color:var(--text-400);"><?= h($di['developer'] ?? '') ?></div>
          <?php if ($di['discount_applied'] > 0): ?>
          <div style="font-size:.78rem;color:var(--green);">Hemat <?= formatRupiah($di['discount_applied']) ?></div>
          <?php endif; ?>
        </div>
        <div style="font-weight:700;color:var(--neon);"><?= formatRupiah($di['price_at_purchase']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Orders table -->
    <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);overflow:hidden;">
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>#Order</th>
              <th>Tanggal</th>
              <th>Game</th>
              <th>Metode</th>
              <th>Total</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $order): ?>
            <tr>
              <td style="font-weight:600;color:var(--accent-l);">#<?= $order['order_id'] ?></td>
              <td style="font-size:.82rem;"><?= date('d M Y, H:i', strtotime($order['created_at'])) ?></td>
              <td>
                <div style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:.85rem;">
                  <?= h($order['game_titles']) ?>
                </div>
                <div style="font-size:.75rem;color:var(--text-400);"><?= $order['item_count'] ?> item</div>
              </td>
              <td style="font-size:.85rem;"><?= h(str_replace('_',' ',ucfirst($order['payment_method'] ?? '-'))) ?></td>
              <td style="font-weight:700;color:var(--neon);"><?= formatRupiah($order['total_price']) ?></td>
              <td>
                <span class="status-badge <?= $statusClass[$order['status']] ?? '' ?>">
                  <?= $statusLabel[$order['status']] ?? $order['status'] ?>
                </span>
              </td>
              <td>
                <a href="?order=<?= $order['order_id'] ?>" class="btn btn-outline btn-sm">👁 Detail</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/php/footer.php'; ?>
