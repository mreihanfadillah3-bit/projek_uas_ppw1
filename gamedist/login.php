<?php
// login.php
require_once __DIR__ . '/config.php';
if (isLoggedIn()) redirect(SITE_URL . '/index.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login']    ?? '');
    $password = $_POST['password']      ?? '';

    if ($login && $password) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM `user` WHERE (email=? OR username=?) AND is_active=1 LIMIT 1");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            setFlash('success', 'Selamat datang kembali, ' . ($user['full_name'] ?: $user['username']) . '!');
            $redirect = $_SESSION['redirect_after_login'] ?? SITE_URL . '/index.php';
            unset($_SESSION['redirect_after_login']);
            redirect($redirect);
        } else {
            $error = 'Email/username atau password salah.';
        }
    } else {
        $error = 'Mohon isi semua field.';
    }
}

$pageTitle = 'Masuk';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk — <?= SITE_NAME ?></title>
  <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>
<div id="toast-container"></div>
<div class="auth-page">
  <div class="auth-card">
    <div class="auth-logo">
      <a href="<?= SITE_URL ?>" style="text-decoration:none;color:inherit;">
        <h2>⬡ Nexus<span>Play</span></h2>
      </a>
      <p style="color:var(--text-400);font-size:.9rem;margin-top:.3rem;">Masuk ke akunmu</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error">❌ <?= h($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
      <div class="form-group">
        <label class="form-label" for="login">Email atau Username</label>
        <input type="text" id="login" name="login" class="form-control"
               placeholder="email@contoh.com atau username"
               value="<?= h($_POST['login'] ?? '') ?>" required>
      </div>
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <div style="position:relative;">
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="••••••••" required>
          <button type="button" onclick="togglePwd()" style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-400);">👁</button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;margin-top:.5rem;padding:.75rem;">
        Masuk ke NexusPlay
      </button>
    </form>

    <p style="text-align:center;margin-top:1.5rem;font-size:.875rem;color:var(--text-400);">
      Belum punya akun? <a href="<?= SITE_URL ?>/register.php">Daftar gratis</a>
    </p>

    <!-- Demo credentials -->
    <div style="margin-top:1.5rem;padding:1rem;background:rgba(124,58,237,.08);border:1px solid rgba(124,58,237,.2);border-radius:8px;font-size:.82rem;">
      <div style="font-weight:600;margin-bottom:.4rem;color:var(--accent-l);">Demo Login:</div>
      <div style="color:var(--text-400);">Username: <strong style="color:var(--text-200);">reihan_dev</strong></div>
      <div style="color:var(--text-400);">Password: <strong style="color:var(--text-200);">password123</strong></div>
    </div>
  </div>
</div>
<script>
function togglePwd() {
  const pwd = document.getElementById('password');
  pwd.type = pwd.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
