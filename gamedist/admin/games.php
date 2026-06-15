<?php
require_once __DIR__ . '/../config.php';
requireLogin();

$pdo    = getDB();
$action = $_GET['action'] ?? 'list';
$gameId = (int)($_GET['id'] ?? 0);

// ── DELETE ──────────────────────────────────────────────────
if ($action === 'delete' && $gameId) {
    $pdo->prepare("UPDATE game SET is_active=0 WHERE game_id=?")->execute([$gameId]);
    setFlash('success', 'Game berhasil dihapus (dinonaktifkan).');
    redirect(SITE_URL . '/admin/games.php');
}

// ── SAVE (add/edit) ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_game'])) {
    $title     = trim($_POST['game_title']   ?? '');
    $price     = (float)($_POST['price']     ?? 0);
    $discount  = (float)($_POST['discount']  ?? 0);
    $discEnd   = $_POST['discount_end_date'] ?? '';
    $developer = trim($_POST['developer']    ?? '');
    $publisher = trim($_POST['publisher']    ?? '');
    $desc      = trim($_POST['description']  ?? '');
    $platform  = trim($_POST['platform']     ?? '');
    $releaseD  = $_POST['release_date']      ?? '';
    $genres    = $_POST['genres']            ?? [];
    $editId    = (int)($_POST['game_id']     ?? 0);

    if ($title) {
        $discEndVal = $discEnd ? $discEnd : null;
        $relVal     = $releaseD ? $releaseD : null;

        if ($editId) {
            $pdo->prepare("UPDATE game SET game_title=?,price=?,discount=?,discount_end_date=?,developer=?,publisher=?,description=?,platform=?,release_date=? WHERE game_id=?")
                ->execute([$title,$price,$discount,$discEndVal,$developer,$publisher,$desc,$platform,$relVal,$editId]);
            $savedId = $editId;
        } else {
            $pdo->prepare("INSERT INTO game (game_title,price,discount,discount_end_date,developer,publisher,description,platform,release_date) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$title,$price,$discount,$discEndVal,$developer,$publisher,$desc,$platform,$relVal]);
            $savedId = $pdo->lastInsertId();
        }

        // Update genres
        $pdo->prepare("DELETE FROM game_genres WHERE game_id=?")->execute([$savedId]);
        foreach ($genres as $gid) {
            $pdo->prepare("INSERT IGNORE INTO game_genres (game_id,genre_id) VALUES (?,?)")->execute([$savedId,(int)$gid]);
        }

        // Upload cover image
        if (!empty($_FILES['cover_image']['name'])) {
            $file    = $_FILES['cover_image'];
            $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp'];
            if (in_array($ext,$allowed) && $file['size'] <= 5*1024*1024) {
                $uploadDir = __DIR__ . '/../uploads/games/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                $filename = 'game_' . $savedId . '_cover.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir.$filename)) {
                    $imgUrl = SITE_URL . '/uploads/games/' . $filename;
                    // Upsert cover image
                    $chk = $pdo->prepare("SELECT image_id FROM game_images WHERE game_id=? AND image_type='cover'");
                    $chk->execute([$savedId]);
                    if ($chk->fetch()) {
                        $pdo->prepare("UPDATE game_images SET image_url=? WHERE game_id=? AND image_type='cover'")->execute([$imgUrl,$savedId]);
                    } else {
                        $pdo->prepare("INSERT INTO game_images (game_id,image_url,image_type,sort_order) VALUES (?,?,'cover',0)")->execute([$savedId,$imgUrl]);
                    }
                }
            }
        }

        setFlash('success', $editId ? 'Game berhasil diperbarui!' : 'Game baru berhasil ditambahkan!');
        redirect(SITE_URL . '/admin/games.php');
    }
}

// ── LOAD GAME FOR EDIT ───────────────────────────────────────
$editGame      = null;
$editGameGenres= [];
if ($action === 'edit' && $gameId) {
    $s = $pdo->prepare("SELECT * FROM game WHERE game_id=?"); $s->execute([$gameId]); $editGame = $s->fetch();
    $s = $pdo->prepare("SELECT genre_id FROM game_genres WHERE game_id=?"); $s->execute([$gameId]);
    $editGameGenres = array_column($s->fetchAll(), 'genre_id');
    // Get cover
    $s = $pdo->prepare("SELECT image_url FROM game_images WHERE game_id=? AND image_type='cover'"); $s->execute([$gameId]);
    $editCover = $s->fetchColumn();
}

// ── LIST ─────────────────────────────────────────────────────
$games = $pdo->query("
    SELECT g.game_id, g.game_title, g.price, g.discount, g.is_active, g.developer,
           gi.image_url AS cover,
           COUNT(DISTINCT oi.order_item_id) AS sold,
           ROUND(AVG(r.rating),1) AS avg_rating,
           GROUP_CONCAT(DISTINCT ge.genre_name SEPARATOR ', ') AS genres
    FROM game g
    LEFT JOIN game_images gi ON gi.game_id=g.game_id AND gi.image_type='cover'
    LEFT JOIN order_items oi ON oi.game_id=g.game_id
    LEFT JOIN reviews r      ON r.game_id=g.game_id
    LEFT JOIN game_genres gg ON gg.game_id=g.game_id
    LEFT JOIN genres ge      ON ge.genre_id=gg.genre_id
    GROUP BY g.game_id, gi.image_url
    ORDER BY g.game_id DESC
")->fetchAll();

$allGenres = $pdo->query("SELECT * FROM genres ORDER BY genre_name")->fetchAll();

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Kelola Game — Admin</title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<div id="toast-container"></div>
<script>const SITE_URL='<?= SITE_URL ?>';</script>

<div class="admin-layout">
  <aside class="admin-sidebar">
    <div class="admin-sidebar-logo">⬡ Nexus<span>Play</span></div>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/index.php">📊 Dashboard</a>
    <a class="admin-nav-item active" href="<?= SITE_URL ?>/admin/games.php">🎮 Kelola Game</a>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/users.php">👥 Kelola User</a>
    <a class="admin-nav-item" href="<?= SITE_URL ?>/admin/orders.php">📋 Kelola Order</a>
    <div style="padding:1rem 1.25rem;border-top:1px solid var(--bg-500);margin-top:2rem;">
      <a href="<?= SITE_URL ?>/index.php" class="admin-nav-item" style="padding:.5rem 0;font-size:.85rem;">← Kembali ke Toko</a>
    </div>
  </aside>

  <main class="admin-content">
    <?php if ($flash): ?>
    <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['msg']) ?></div>
    <?php endif; ?>

    <?php if ($action === 'add' || $action === 'edit'): ?>
    <!-- ── FORM ADD/EDIT ── -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;">
      <h1 style="font-size:1.4rem;"><?= $action==='edit' ? '✏️ Edit Game' : '➕ Tambah Game Baru' ?></h1>
      <a href="<?= SITE_URL ?>/admin/games.php" class="btn btn-outline btn-sm">← Kembali</a>
    </div>

    <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:2rem;">
      <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="game_id" value="<?= $editGame['game_id'] ?? '' ?>">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem;">
          <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Judul Game *</label>
            <input type="text" name="game_title" class="form-control" required
                   value="<?= h($editGame['game_title'] ?? '') ?>" placeholder="Nama game">
          </div>
          <div class="form-group">
            <label class="form-label">Developer</label>
            <input type="text" name="developer" class="form-control" value="<?= h($editGame['developer'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Publisher</label>
            <input type="text" name="publisher" class="form-control" value="<?= h($editGame['publisher'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Harga (Rp)</label>
            <input type="number" name="price" class="form-control" min="0" step="1000"
                   value="<?= $editGame['price'] ?? 0 ?>" placeholder="0 = Gratis">
          </div>
          <div class="form-group">
            <label class="form-label">Diskon (%)</label>
            <input type="number" name="discount" class="form-control" min="0" max="100"
                   value="<?= $editGame['discount'] ?? 0 ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Diskon Berakhir</label>
            <input type="datetime-local" name="discount_end_date" class="form-control"
                   value="<?= $editGame['discount_end_date'] ? date('Y-m-d\TH:i', strtotime($editGame['discount_end_date'])) : '' ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Tanggal Rilis</label>
            <input type="date" name="release_date" class="form-control"
                   value="<?= $editGame['release_date'] ? date('Y-m-d', strtotime($editGame['release_date'])) : '' ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Platform</label>
            <input type="text" name="platform" class="form-control" value="<?= h($editGame['platform'] ?? '') ?>" placeholder="Windows, Linux, Mac">
          </div>
          <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Deskripsi</label>
            <textarea name="description" class="form-control" rows="5"><?= h($editGame['description'] ?? '') ?></textarea>
          </div>

          <!-- Cover upload -->
          <div class="form-group">
            <label class="form-label">Cover Image</label>
            <?php if (!empty($editCover)): ?>
            <img src="<?= h($editCover) ?>" id="coverPreview" alt="Cover" style="width:100%;border-radius:6px;margin-bottom:.6rem;">
            <?php else: ?>
            <img id="coverPreview" src="" alt="" style="display:none;width:100%;border-radius:6px;margin-bottom:.6rem;">
            <?php endif; ?>
            <input type="file" name="cover_image" class="form-control" accept="image/*"
                   onchange="previewImage(this,'coverPreview')">
            <div class="form-hint">Max 5MB · JPG, PNG, WEBP</div>
          </div>

          <!-- Genre checkboxes -->
          <div class="form-group">
            <label class="form-label">Genre</label>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;">
              <?php foreach ($allGenres as $g): ?>
              <label style="display:flex;align-items:center;gap:.3rem;background:var(--bg-700);padding:.35rem .6rem;border-radius:6px;cursor:pointer;font-size:.85rem;">
                <input type="checkbox" name="genres[]" value="<?= $g['genre_id'] ?>"
                  <?= in_array($g['genre_id'], $editGameGenres) ? 'checked' : '' ?>>
                <?= h($g['genre_name']) ?>
              </label>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <div style="margin-top:1.5rem;display:flex;gap:.75rem;">
          <button type="submit" name="save_game" class="btn btn-primary">
            <?= $action==='edit' ? '💾 Simpan Perubahan' : '➕ Tambah Game' ?>
          </button>
          <a href="<?= SITE_URL ?>/admin/games.php" class="btn btn-outline">Batal</a>
        </div>
      </form>
    </div>

    <?php else: ?>
    <!-- ── LIST ── -->
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;">
      <h1 style="font-size:1.4rem;">🎮 Kelola Game</h1>
      <a href="?action=add" class="btn btn-primary">+ Tambah Game</a>
    </div>

    <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);overflow:hidden;">
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>Cover</th><th>Judul</th><th>Developer</th><th>Harga</th><th>Diskon</th><th>Terjual</th><th>Rating</th><th>Status</th><th>Aksi</th></tr>
          </thead>
          <tbody>
            <?php foreach ($games as $g): ?>
            <tr>
              <td>
                <img src="<?= h($g['cover'] ?? '') ?>" alt="" style="width:60px;border-radius:4px;"
                     onerror="this.style.display='none'">
              </td>
              <td>
                <div style="font-weight:600;font-size:.9rem;"><?= h($g['game_title']) ?></div>
                <?php if ($g['genres']): ?>
                <div style="font-size:.75rem;color:var(--text-400);"><?= h(implode(', ', array_slice(explode(', ',$g['genres']),0,2))) ?></div>
                <?php endif; ?>
              </td>
              <td style="font-size:.85rem;"><?= h($g['developer'] ?? '') ?></td>
              <td style="font-size:.85rem;color:var(--neon);"><?= $g['price']==0 ? 'Gratis' : formatRupiah($g['price']) ?></td>
              <td style="font-size:.85rem;"><?= $g['discount'] > 0 ? $g['discount'].'%' : '-' ?></td>
              <td style="font-size:.85rem;"><?= $g['sold'] ?></td>
              <td style="color:var(--gold);"><?= $g['avg_rating'] ? '★ '.$g['avg_rating'] : '-' ?></td>
              <td>
                <span class="status-badge <?= $g['is_active'] ? 'status-paid' : 'status-cancelled' ?>">
                  <?= $g['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                </span>
              </td>
              <td>
                <div style="display:flex;gap:.4rem;">
                  <a href="?action=edit&id=<?= $g['game_id'] ?>" class="btn btn-outline btn-sm">✏️</a>
                  <a href="?action=delete&id=<?= $g['game_id'] ?>" class="btn btn-danger btn-sm"
                     onclick="return confirmDelete('Nonaktifkan game ini?')">🗑</a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>
  </main>
</div>

<script src="<?= SITE_URL ?>/js/main.js"></script>
</body>
</html>
