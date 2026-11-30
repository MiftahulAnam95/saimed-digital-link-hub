<?php
$page_title = 'Login Admin | SAIMED';
$admin_page = true;
require __DIR__.'/includes/header.php';
?>
<main class="login-shell">
 <div class="login-container">
  <a class="back login-back" href="./">← Kembali ke halaman publik</a>
  <header class="login-profile"><?php avatar(); ?><p class="small-label">SENTRA ALKES INDONESIA</p><h1>Admin Analytics</h1><p>Kelola tautan dan pantau aktivitas digital SAIMED.</p></header>
  <div class="login-card">
   <div class="login-card-heading"><div><p class="small-label">SAIMED DIGITAL LINK HUB</p><h2>Login Admin</h2></div><span class="badge">Area admin</span></div>
   <p class="login-hint">Masuk menggunakan akun admin lokal.</p>
   <?php if ($notice): ?><p class="notice" role="alert"><?= h($notice) ?></p><?php endif; ?>
   <?php if (!$configured): ?><p class="notice" role="alert">Login admin belum dikonfigurasi. Ikuti petunjuk README.</p>
   <?php else: ?>
   <form method="post" action="?page=admin" class="add-link-form">
    <?php token_input(); ?><input type="hidden" name="action" value="local-login">
    <label for="local-username">Username</label><input id="local-username" name="username" autocomplete="username" maxlength="100" required>
    <label for="local-password">Password</label><input id="local-password" name="password" type="password" autocomplete="current-password" maxlength="72" required>
    <button class="button primary" type="submit">Masuk ke Dashboard</button>
   </form><?php endif; ?>
  </div><footer class="admin-footer"><span>© SAIMED <?= date('Y') ?></span><span>All Rights Reserved</span></footer>
 </div>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
