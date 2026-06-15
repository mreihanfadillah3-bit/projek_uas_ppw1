<?php
// php/header.php — Reusable HTML header & navbar
if (!defined('SITE_NAME')) require_once __DIR__ . '/../config.php';
$currentUser = getCurrentUser();
$cartCount   = getCartCount();
$flash       = getFlash();
$activePage  = $activePage ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($pageTitle ?? SITE_NAME) ?> — <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <meta name="description" content="NexusPlay — Platform distribusi game PC terbaik. Beli game favoritmu dengan harga terbaik.">
  <style>
    /* Inline icon workaround tanpa library eksternal */
    .icon { display: inline-block; font-style: normal; }
  </style>
</head>
<body>

<!-- Toast container -->
<div id="toast-container"></div>

<!-- Navbar -->
<nav class="navbar">
  <div class="nav-inner">
    <a href="<?= SITE_URL ?>/index.php" class="nav-logo">
      ⬡ Nexus<span>Play</span>
    </a>

    <div class="nav-links" id="navLinks">
      <a href="<?= SITE_URL ?>/index.php"     class="<?= $activePage==='home'     ? 'active' : '' ?>">Beranda</a>
      <a href="<?= SITE_URL ?>/catalog.php"   class="<?= $activePage==='catalog'  ? 'active' : '' ?>">Katalog</a>
      <?php if (isLoggedIn()): ?>
      <a href="<?= SITE_URL ?>/library.php"   class="<?= $activePage==='library'  ? 'active' : '' ?>">Library</a>
      <a href="<?= SITE_URL ?>/wishlist.php"  class="<?= $activePage==='wishlist' ? 'active' : '' ?>">Wishlist</a>
      <?php endif; ?>
    </div>

    <!-- Search -->
    <form class="nav-search" action="<?= SITE_URL ?>/catalog.php" method="GET">
      <span>🔍</span>
      <input type="text" name="q" placeholder="Cari game..." value="<?= h($_GET['q'] ?? '') ?>" autocomplete="off">
    </form>

    <div class="nav-right">
      <?php if (isLoggedIn()): ?>
      <!-- Cart -->
      <a href="<?= SITE_URL ?>/cart.php" class="cart-btn">
        🛒
        <?php if ($cartCount > 0): ?>
        <span class="cart-count"><?= $cartCount ?></span>
        <?php endif; ?>
      </a>
      <!-- User menu -->
      <div class="user-menu">
        <div class="user-avatar" onclick="toggleDropdown()" title="<?= h($currentUser['username']) ?>">
          <?= strtoupper(substr($currentUser['username'], 0, 1)) ?>
        </div>
        <div class="dropdown-menu" id="userDropdown">
          <div style="padding:.4rem .85rem .6rem; border-bottom:1px solid var(--bg-500); margin-bottom:.3rem;">
            <div style="font-weight:600;font-size:.9rem;"><?= h($currentUser['full_name'] ?: $currentUser['username']) ?></div>
            <div style="font-size:.78rem;color:var(--text-400);"><?= h($currentUser['email']) ?></div>
          </div>
          <a href="<?= SITE_URL ?>/library.php">📦 Library Saya</a>
          <a href="<?= SITE_URL ?>/wishlist.php">❤️ Wishlist</a>
          <a href="<?= SITE_URL ?>/orders.php">📋 Riwayat Order</a>
          <a href="<?= SITE_URL ?>/profile.php">👤 Profil</a>
          <?php if (isset($currentUser['is_admin']) && $currentUser['is_admin']): ?>
          <div class="dropdown-divider"></div>
          <a href="<?= SITE_URL ?>/admin/index.php">⚙️ Admin Panel</a>
          <?php endif; ?>
          <div class="dropdown-divider"></div>
          <form action="<?= SITE_URL ?>/php/logout.php" method="POST">
            <button type="submit">🚪 Keluar</button>
          </form>
        </div>
      </div>
      <?php else: ?>
      <a href="<?= SITE_URL ?>/login.php"    class="btn btn-outline btn-sm">Masuk</a>
      <a href="<?= SITE_URL ?>/register.php" class="btn btn-primary btn-sm">Daftar</a>
      <?php endif; ?>

      <button class="nav-toggle" onclick="toggleMobileNav()" aria-label="Menu">☰</button>
    </div>
  </div>
</nav>

<?php if ($flash): ?>
<div class="container" style="padding-top:1rem;">
  <div class="alert alert-<?= h($flash['type']) ?>">
    <?= $flash['type'] === 'success' ? '✅' : ($flash['type'] === 'error' ? '❌' : 'ℹ️') ?>
    <?= h($flash['msg']) ?>
  </div>
</div>
<?php endif; ?>
