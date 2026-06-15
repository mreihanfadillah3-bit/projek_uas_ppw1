<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pdo = getDB();
$uid = $_SESSION['user_id'];

// QUERY KOMPLEKS: Cart dengan JOIN ke game + effective price
$cartItems = $pdo->prepare("
    SELECT sc.cart_id, sc.added_at,
           g.game_id, g.game_title, g.price, g.discount, g.discount_end_date, g.developer,
           gi.image_url AS cover,
           CASE
             WHEN g.discount > 0 AND (g.discount_end_date IS NULL OR g.discount_end_date > NOW())
             THEN ROUND(g.price * (1 - g.discount / 100), 2)
             ELSE g.price
           END AS effective_price
    FROM shopping_carts sc
    JOIN game g ON g.game_id = sc.game_id
    LEFT JOIN game_images gi ON gi.game_id = g.game_id AND gi.image_type = 'cover'
    WHERE sc.user_id = ?
    ORDER BY sc.added_at DESC
");
$cartItems->execute([$uid]);
$cartItems = $cartItems->fetchAll();

$subtotal    = array_sum(array_column($cartItems, 'effective_price'));
$origTotal   = array_sum(array_column($cartItems, 'price'));
$savings     = $origTotal - $subtotal;

// Handle checkout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $payment = trim($_POST['payment_method'] ?? '');
    if (empty($cartItems)) {
        setFlash('error', 'Keranjangmu kosong!');
        redirect(SITE_URL . '/cart.php');
    }
    if (!$payment) {
        setFlash('error', 'Pilih metode pembayaran terlebih dahulu!');
        redirect(SITE_URL . '/cart.php');
    }

    try {
        $pdo->beginTransaction();

        // Buat order
        $pdo->prepare("INSERT INTO orders (user_id,total_price,status,payment_method,discount_amount) VALUES (?,?,'paid',?,?)")
            ->execute([$uid, $subtotal, $payment, $savings]);
        $orderId = $pdo->lastInsertId();

        // Insert order items
        foreach ($cartItems as $item) {
            $disc = $item['price'] - $item['effective_price'];
            $pdo->prepare("INSERT INTO order_items (order_id,game_id,price_at_purchase,original_price,discount_applied) VALUES (?,?,?,?,?)")
                ->execute([$orderId, $item['game_id'], $item['effective_price'], $item['price'], $disc]);
            $oiId = $pdo->lastInsertId();
            // Library — trigger akan aktif setelah status = 'paid', tapi karena kita insert langsung paid, insert manual
            $pdo->prepare("INSERT IGNORE INTO libraries (user_id,order_item_id,game_id) VALUES (?,?,?)")
                ->execute([$uid, $oiId, $item['game_id']]);
        }

        // Hapus cart
        $pdo->prepare("DELETE FROM shopping_carts WHERE user_id=?")->execute([$uid]);

        $pdo->commit();
        setFlash('success', "🎉 Pembelian berhasil! Order #$orderId telah dikonfirmasi. Cek library-mu!");
        redirect(SITE_URL . '/library.php');
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', 'Checkout gagal. Silakan coba lagi.');
        redirect(SITE_URL . '/cart.php');
    }
}

$pageTitle  = 'Keranjang Belanja';
$activePage = '';
require_once __DIR__ . '/php/header.php';
?>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>

<div class="page-wrapper">
  <div class="container">
    <h1 class="section-title" style="margin-bottom:1.5rem;">🛒 Keranjang <span>Belanja</span></h1>

    <?php if (empty($cartItems)): ?>
    <div class="empty-state">
      <div class="icon">🛒</div>
      <h3>Keranjangmu kosong</h3>
      <p>Tambahkan game yang kamu inginkan dari katalog kami.</p>
      <a href="<?= SITE_URL ?>/catalog.php" class="btn btn-primary">🎮 Jelajahi Katalog</a>
    </div>
    <?php else: ?>
    <div class="cart-layout">
      <!-- Cart Items -->
      <div>
        <?php foreach ($cartItems as $item):
          $hasDiscount = $item['discount'] > 0 && (!$item['discount_end_date'] || strtotime($item['discount_end_date']) > time());
        ?>
        <div class="cart-item" id="cart-item-<?= $item['cart_id'] ?>">
          <img src="<?= h($item['cover'] ?? '') ?>" alt="<?= h($item['game_title']) ?>"
               onerror="this.src='https://via.placeholder.com/120x56/161b2e/7c3aed?text=IMG'">
          <div class="cart-item-info">
            <div style="font-weight:600;margin-bottom:.2rem;">
              <a href="<?= SITE_URL ?>/game.php?id=<?= $item['game_id'] ?>" style="color:var(--text-100);text-decoration:none;">
                <?= h($item['game_title']) ?>
              </a>
            </div>
            <div style="font-size:.82rem;color:var(--text-400);margin-bottom:.5rem;"><?= h($item['developer'] ?? '') ?></div>
            <div class="game-price-row">
              <?php if ($hasDiscount): ?>
              <span class="price-original"><?= formatRupiah($item['price']) ?></span>
              <span style="background:var(--gold);color:var(--bg-900);font-size:.7rem;font-weight:700;padding:.1rem .4rem;border-radius:3px;">-<?= (int)$item['discount'] ?>%</span>
              <?php endif; ?>
              <span class="price-current"><?= $item['price'] == 0 ? '<span class="price-free">Gratis</span>' : formatRupiah($item['effective_price']) ?></span>
            </div>
          </div>
          <button onclick="removeFromCart(<?= $item['cart_id'] ?>, document.getElementById('cart-item-<?= $item['cart_id'] ?>'))"
                  class="btn btn-outline btn-sm" style="flex-shrink:0;">✕</button>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Summary -->
      <div>
        <div class="cart-summary">
          <h3 style="margin-bottom:1.25rem;">Ringkasan Order</h3>

          <?php foreach ($cartItems as $item): ?>
          <div style="display:flex;justify-content:space-between;font-size:.85rem;padding:.3rem 0;color:var(--text-400);">
            <span><?= h(mb_substr($item['game_title'], 0, 25)) ?><?= mb_strlen($item['game_title']) > 25 ? '...' : '' ?></span>
            <span><?= $item['price'] == 0 ? 'Gratis' : formatRupiah($item['effective_price']) ?></span>
          </div>
          <?php endforeach; ?>

          <div class="summary-row" style="margin-top:.5rem;">
            <span>Subtotal</span><span><?= formatRupiah($origTotal) ?></span>
          </div>
          <?php if ($savings > 0): ?>
          <div class="summary-row discount">
            <span>💚 Total Hemat</span><span>-<?= formatRupiah($savings) ?></span>
          </div>
          <?php endif; ?>
          <div class="summary-row total">
            <span>Total</span>
            <span id="cart-total"><?= formatRupiah($subtotal) ?></span>
          </div>

          <!-- Payment methods -->
          <div style="margin:1.25rem 0;">
            <div style="font-size:.85rem;font-weight:600;margin-bottom:.75rem;color:var(--text-200);">Metode Pembayaran</div>
            <style>
              .payment-option { border:1px solid var(--bg-500);border-radius:8px;padding:.65rem .85rem;cursor:pointer;display:flex;align-items:center;gap:.6rem;margin-bottom:.5rem;transition:all .2s;color:var(--text-200);font-size:.875rem; }
              .payment-option:hover { border-color:var(--accent); }
              .payment-option.selected { border-color:var(--accent);background:rgba(124,58,237,.1);color:var(--text-100); }
            </style>
            <div class="payment-option" onclick="selectPayment('transfer_bank',this)">
              🏦 Transfer Bank
            </div>
            <div class="payment-option" onclick="selectPayment('e_wallet',this)">
              📱 E-Wallet (GoPay / OVO / DANA)
            </div>
            <div class="payment-option" onclick="selectPayment('kartu_kredit',this)">
              💳 Kartu Kredit / Debit
            </div>
            <div class="payment-option" onclick="selectPayment('minimarket',this)">
              🏪 Minimarket (Indomaret / Alfamart)
            </div>
          </div>

          <form method="POST" onsubmit="return validateCheckout()">
            <input type="hidden" name="payment_method" id="payment_method_input" value="">
            <input type="hidden" name="checkout" value="1">
            <button type="submit" class="btn btn-primary" style="width:100%;padding:.75rem;font-size:1rem;">
              ✅ Konfirmasi Pembelian
            </button>
          </form>

          <div style="margin-top:.85rem;font-size:.78rem;color:var(--text-400);text-align:center;">
            🔒 Pembayaran aman & terenkripsi
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
function validateCheckout() {
  const method = document.getElementById('payment_method_input').value;
  if (!method) {
    if (typeof Toast !== 'undefined') Toast.show('Pilih metode pembayaran dulu!', 'error');
    else alert('Pilih metode pembayaran dulu!');
    return false;
  }
  return true;
}
</script>

<?php require_once __DIR__ . '/php/footer.php'; ?>
