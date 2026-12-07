<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= h(csrf_token()) ?>">
    <title>Verifikasi SSO | SAIMED</title>
</head>
<body>
    <main id="sso-bridge"
          data-token-url="<?= h($settings['base'].'/api/send-jwt.php') ?>"
          data-token-field="<?= h($settings['field']) ?>"
          data-start-url="<?= h(route('sso.start', [], false)) ?>"
          data-accept-url="<?= h(route('sso.accept', [], false)) ?>"
          data-admin-url="<?= h(url('/').'?page=admin') ?>">
        <p id="sso-status" role="status">Memeriksa sesi SSO...</p>
        <button id="sso-retry" type="button" hidden>Buka login SSO</button>
        <noscript>JavaScript diperlukan untuk memeriksa sesi SSO lintas domain.</noscript>
    </main>
    <?php $bridgeScript = public_path('assets/js/sso-bridge.js'); ?>
    <script src="<?= h(asset('assets/js/sso-bridge.js')) ?>?v=<?= h(is_readable($bridgeScript) ? substr(hash_file('sha256', $bridgeScript), 0, 12) : '') ?>" defer></script>
</body>
</html>
