<?php
require_once __DIR__ . '/config.php';
if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$errors = [];
$values = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['username']  = trim($_POST['username']  ?? '');
    $values['email']     = trim($_POST['email']     ?? '');
    $values['full_name'] = trim($_POST['full_name'] ?? '');
    $password            = $_POST['password']       ?? '';
    $confirm             = $_POST['confirm']        ?? '';

    // Validasi
    if (strlen($values['username']) < 3)  $errors['username']  = 'Username minimal 3 karakter.';
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Format email tidak valid.';
    if (strlen($password) < 6)            $errors['password']  = 'Password minimal 6 karakter.';
    if ($password !== $confirm)           $errors['confirm']   = 'Konfirmasi password tidak cocok.';

    if (empty($errors)) {
        $pdo = getDB();
        // Cek duplikat
        $check = $pdo->prepare("SELECT user_id FROM `user` WHERE username=? OR email=?");
        $check->execute([$values['username'], $values['email']]);
        if ($check->fetch()) {
            $errors['general'] = 'Username atau email sudah digunakan.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $pdo->prepare("INSERT INTO `user` (username,email,password,full_name,is_verified) VALUES (?,?,?,?,1)")
                ->execute([$values['username'], $values['email'], $hash, $values['full_name']]);

            $userId = $pdo->lastInsertId();
            $_SESSION['user_id']  = $userId;
            $_SESSION['username'] = $values['username'];
            setFlash('success', 'Akun berhasil dibuat! Selamat datang di NexusPlay 🎮');
            redirect(SITE_URL . '/index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Daftar — <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<div class="auth-page">
  <div class="auth-card" style="max-width:460px;">
    <div class="auth-logo">
      <a href="<?= SITE_URL ?>" style="text-decoration:none;color:inherit;">
        <h2>⬡ Nexus<span>Play</span></h2>
      </a>
      <p style="color:var(--text-400);font-size:.9rem;margin-top:.3rem;">Buat akun baru gratis</p>
    </div>

    <?php if (isset($errors['general'])): ?>
    <div class="alert alert-error">❌ <?= h($errors['general']) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label" for="full_name">Nama Lengkap</label>
        <input type="text" id="full_name" name="full_name" class="form-control"
               placeholder="Nama lengkap kamu"
               value="<?= h($values['full_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label class="form-label" for="username">Username *</label>
        <input type="text" id="username" name="username" class="form-control"
               placeholder="username_kamu" required
               value="<?= h($values['username'] ?? '') ?>">
        <?php if (isset($errors['username'])): ?>
        <div class="form-error"><?= h($errors['username']) ?></div>
        <?php endif; ?>
      </div>
      <div class="form-group">
        <label class="form-label" for="email">Email *</label>
        <input type="email" id="email" name="email" class="form-control"
               placeholder="email@contoh.com" required
               value="<?= h($values['email'] ?? '') ?>">
        <?php if (isset($errors['email'])): ?>
        <div class="form-error"><?= h($errors['email']) ?></div>
        <?php endif; ?>
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password *</label>
        <div style="position:relative;">
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="Min. 6 karakter" required>
          <button type="button" onclick="togglePwd('password')" style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-400);">👁</button>
        </div>
        <?php if (isset($errors['password'])): ?>
        <div class="form-error"><?= h($errors['password']) ?></div>
        <?php endif; ?>
      </div>
      <div class="form-group">
        <label class="form-label" for="confirm">Konfirmasi Password *</label>
        <div style="position:relative;">
          <input type="password" id="confirm" name="confirm" class="form-control"
                 placeholder="Ulangi password" required>
          <button type="button" onclick="togglePwd('confirm')" style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-400);">👁</button>
        </div>
        <?php if (isset($errors['confirm'])): ?>
        <div class="form-error"><?= h($errors['confirm']) ?></div>
        <?php endif; ?>
      </div>

      <!-- Password strength -->
      <div style="margin-bottom:1rem;">
        <div style="display:flex;gap:4px;margin-bottom:.3rem;" id="strengthBar">
          <div style="height:4px;flex:1;border-radius:2px;background:var(--bg-500);" class="bar"></div>
          <div style="height:4px;flex:1;border-radius:2px;background:var(--bg-500);" class="bar"></div>
          <div style="height:4px;flex:1;border-radius:2px;background:var(--bg-500);" class="bar"></div>
          <div style="height:4px;flex:1;border-radius:2px;background:var(--bg-500);" class="bar"></div>
        </div>
        <div id="strengthText" style="font-size:.75rem;color:var(--text-400);"></div>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;padding:.75rem;">
        🎮 Buat Akun Sekarang
      </button>
    </form>

    <p style="text-align:center;margin-top:1.5rem;font-size:.875rem;color:var(--text-400);">
      Sudah punya akun? <a href="<?= SITE_URL ?>/login.php">Masuk di sini</a>
    </p>
  </div>
</div>

<script>
function togglePwd(id) {
  const el = document.getElementById(id);
  el.type = el.type === 'password' ? 'text' : 'password';
}

// Password strength meter
document.getElementById('password').addEventListener('input', function() {
  const v = this.value;
  let strength = 0;
  if (v.length >= 6)  strength++;
  if (v.length >= 10) strength++;
  if (/[A-Z]/.test(v) && /[0-9]/.test(v)) strength++;
  if (/[^A-Za-z0-9]/.test(v)) strength++;

  const bars = document.querySelectorAll('#strengthBar .bar');
  const colors = ['var(--red)','var(--gold)','var(--neon)','var(--green)'];
  const labels = ['Lemah','Cukup','Kuat','Sangat Kuat'];
  bars.forEach((b,i) => { b.style.background = i < strength ? colors[strength-1] : 'var(--bg-500)'; });
  document.getElementById('strengthText').textContent = v.length > 0 ? labels[strength-1] || '' : '';
  document.getElementById('strengthText').style.color = v.length > 0 ? colors[strength-1] : 'var(--text-400)';
});
</script>
</body>
</html>
