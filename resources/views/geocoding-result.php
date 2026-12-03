<?php
$page_title = 'Hasil Tes Lokasi | SAIMED';
$admin_page = true;
require __DIR__.'/includes/header.php';
?>
<main class="geo-result-page">
    <section class="panel geo-result-card" aria-labelledby="result-title">
        <p class="geo-result-eyebrow">TES GEOCODING</p>
        <h1 id="result-title">Foto dan koordinat tersimpan</h1>
        <p>Alamat Google hanya ditampilkan pada halaman ini dan tidak disimpan ke database. Jangan muat ulang halaman ini karena dapat mengirim ulang foto dan membuat data baru.</p>
        <dl class="geo-result-values">
            <div><dt>Latitude perangkat</dt><dd><?= h($geoResult['latitude']) ?></dd></div>
            <div><dt>Longitude perangkat</dt><dd><?= h($geoResult['longitude']) ?></dd></div>
        </dl>
        <?php if (!empty($geoResult['address'])): ?>
        <div class="geo-google-result">
            <strong>Perkiraan alamat</strong>
            <p><?= h($geoResult['address']) ?></p>
            <?php if ($geoResult['location_type'] !== ''): ?><small>Tipe hasil: <?= h($geoResult['location_type']) ?></small><?php endif; ?>
            <p class="geo-attribution" translate="no">Google Maps</p>
        </div>
        <?php else: ?><p><?= h($geoResult['warning'] ?? 'Alamat Google belum tersedia.') ?></p><?php endif; ?>
        <p>Periksa alamat secara manual. Lokasi perangkat dan hasil geocoding tidak menjamin lokasi yang tepat atau keaslian foto.</p>
        <a class="button primary" href="?page=admin&amp;tab=geocoding">Kembali ke tes lokasi</a>
    </section>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
