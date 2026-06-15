<?php
require_once __DIR__ . '/config.php';
requireLogin();

$pdo  = getDB();
$uid  = $_SESSION['user_id'];
$user = getCurrentUser();

$errors = [];
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email']     ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }

    // Handle avatar upload
    $avatarPath = $user['avatar'];
    if (!empty($_FILES['avatar']['name'])) {
        $file     = $_FILES['avatar'];
        $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed  = ['jpg','jpeg','png','webp','gif'];

        if (!in_array($ext, $allowed)) {
            $errors[] = 'Format file tidak didukung. Gunakan JPG, PNG, atau WEBP.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran file maksimal 2MB.';
        } else {
            $uploadDir = __DIR__ . '/uploads/avatars/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $filename   = 'avatar_' . $uid . '_' . time() . '.' . $ext;
            $destPath   = $uploadDir . $filename;
            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                $avatarPath = SITE_URL . '/uploads/avatars/' . $filename;
            } else {
                $errors[] = 'Gagal mengupload gambar.';
            }
        }
    }

    if (empty($errors)) {
        // Cek email duplikat
        $check = $pdo->prepare("SELECT user_id FROM `user` WHERE email=? AND user_id!=?");
        $check->execute([$email, $uid]);
        if ($check->fetch()) {
            $errors[] = 'Email sudah digunakan akun lain.';
        } else {
            $pdo->prepare("UPDATE `user` SET full_name=?,email=?,avatar=?,updated_at=NOW() WHERE user_id=?")
                ->execute([$fullName, $email, $avatarPath, $uid]);
            setFlash('success', 'Profil berhasil diperbarui!');
            redirect(SITE_URL . '/profile.php');
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($current, $user['password'])) {
        $errors[] = 'Password lama tidak sesuai.';
    } elseif (strlen($new) < 6) {
        $errors[] = 'Password baru minimal 6 karakter.';
    } elseif ($new !== $confirm) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    } else {
        $pdo->prepare("UPDATE `user` SET password=? WHERE user_id=?")
            ->execute([password_hash($new, PASSWORD_BCRYPT), $uid]);
        setFlash('success', 'Password berhasil diubah!');
        redirect(SITE_URL . '/profile.php');
    }
}

// Stats
$stats = $pdo->prepare("SELECT * FROM vw_user_stats WHERE user_id=?");
$stats->execute([$uid]);
$stats = $stats->fetch();

$pageTitle  = 'Profil Saya';
$activePage = '';
require_once __DIR__ . '/php/header.php';
?>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>

<div class="page-wrapper">
  <div class="container" style="max-width:860px;">
    <h1 class="section-title" style="margin-bottom:1.5rem;">👤 <span>Profil</span> Saya</h1>

    <?php if (!empty($errors)): ?>
    <div class="alert alert-error">
      ❌ <?= implode('<br>', array_map('h', $errors)) ?>
    </div>
    <?php endif; ?>

    <!-- Stats cards -->
    <?php if ($stats): ?>
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:2rem;">
      <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1.1rem;text-align:center;">
        <div style="font-size:1.5rem;font-weight:700;font-family:'Rajdhani';color:var(--accent-l);"><?= $stats['total_games_owned'] ?></div>
        <div style="font-size:.78rem;color:var(--text-400);">Game Dimiliki</div>
      </div>
      <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1.1rem;text-align:center;">
        <div style="font-size:1.5rem;font-weight:700;font-family:'Rajdhani';color:var(--neon);"><?= $stats['total_orders'] ?></div>
        <div style="font-size:.78rem;color:var(--text-400);">Total Order</div>
      </div>
      <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1.1rem;text-align:center;">
        <div style="font-size:1.5rem;font-weight:700;font-family:'Rajdhani';color:var(--gold);"><?= $stats['review_count'] ?></div>
        <div style="font-size:.78rem;color:var(--text-400);">Ulasan Dibuat</div>
      </div>
      <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1.1rem;text-align:center;">
        <div style="font-size:1.1rem;font-weight:700;font-family:'Rajdhani';color:var(--green);"><?= formatRupiah($stats['total_spent']) ?></div>
        <div style="font-size:.78rem;color:var(--text-400);">Total Belanja</div>
      </div>
    </div>
    <?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
      <!-- Update profile -->
      <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1.5rem;">
        <h3 style="margin-bottom:1.25rem;">Edit Profil</h3>
        <form method="POST" enctype="multipart/form-data">
          <!-- Avatar preview -->
          <div style="text-align:center;margin-bottom:1.25rem;">
            <?php if ($user['avatar']): ?>
            <img id="avatarPreview" src="<?= h($user['avatar']) ?>" alt="Avatar"
                 style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--accent);margin:0 auto .75rem;">
            <?php else: ?>
            <div id="avatarPlaceholder" style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--neon));display:flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:700;margin:0 auto .75rem;font-family:'Rajdhani';">
              <?= strtoupper(substr($user['username'],0,1)) ?>
            </div>
            <img id="avatarPreview" src="" alt="Preview" style="display:none;width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid var(--accent);margin:0 auto .75rem;">
            <?php endif; ?>
            <label style="cursor:pointer;">
              <span class="btn btn-outline btn-sm">📷 Upload Foto</span>
              <input type="file" name="avatar" accept="image/*" style="display:none;"
                     onchange="previewImage(this,'avatarPreview')">
            </label>
            <div class="form-hint">Max 2MB · JPG, PNG, WEBP</div>
          </div>

          <div class="form-group">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="full_name" class="form-control" value="<?= h($user['full_name'] ?? '') ?>" placeholder="Nama lengkap">
          </div>
          <div class="form-group">
            <label class="form-label">Username</label>
            <input type="text" class="form-control" value="<?= h($user['username']) ?>" disabled style="opacity:.6;">
            <div class="form-hint">Username tidak bisa diubah.</div>
          </div>
          <div class="form-group">
            <label class="form-label">Email *</label>
            <input type="email" name="email" class="form-control" value="<?= h($user['email']) ?>" required>
          </div>
          <button type="submit" name="update_profile" class="btn btn-primary" style="width:100%;">💾 Simpan Perubahan</button>
        </form>
      </div>

      <!-- Change password -->
      <div style="background:var(--bg-800);border:1px solid var(--bg-600);border-radius:var(--radius);padding:1.5rem;">
        <h3 style="margin-bottom:1.25rem;">Ganti Password</h3>
        <form method="POST">
          <div class="form-group">
            <label class="form-label">Password Lama *</label>
            <input type="password" name="current_password" class="form-control" placeholder="Password saat ini" required>
          </div>
          <div class="form-group">
            <label class="form-label">Password Baru *</label>
            <input type="password" name="new_password" class="form-control" placeholder="Min. 6 karakter" required>
          </div>
          <div class="form-group">
            <label class="form-label">Konfirmasi Password Baru *</label>
            <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password baru" required>
          </div>
          <button type="submit" name="change_password" class="btn btn-outline" style="width:100%;">🔐 Ganti Password</button>
        </form>

        <!-- Info akun -->
        <div style="margin-top:1.5rem;padding:1rem;background:var(--bg-700);border-radius:8px;font-size:.85rem;color:var(--text-400);">
          <div style="margin-bottom:.3rem;">📅 Bergabung: <span style="color:var(--text-200);"><?= date('d M Y', strtotime($user['created_at'])) ?></span></div>
          <div>✅ Status: <span style="color:var(--green);">Aktif <?= $user['is_verified'] ? '& Terverifikasi' : '' ?></span></div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/php/footer.php'; ?>
