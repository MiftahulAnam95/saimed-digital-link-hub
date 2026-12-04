<section class="panel geo-panel" aria-labelledby="geo-title">
    <div class="activity-heading">
        <p class="activity-eyebrow">SIMULASI SUPER ADMIN</p>
        <h2 id="geo-title">Tes bukti kirim dengan foto</h2>
        <p>Berikan izin lokasi, lalu ambil foto dengan kamera atau unggah foto JPEG dari perangkat.</p>
    </div>
    <div class="geo-information">
        Lokasi diambil dari browser saat tes, bukan dari EXIF foto. Foto yang diunggah bisa diambil di tempat atau waktu lain; lokasi yang tersimpan tidak membuktikan lokasi foto maupun pengiriman.
    </div>
    <?php if ($geocodingUnavailable): ?>
        <p class="notice error">Tabel tes belum tersedia. Minta administrator menjalankan migrasi khusus setelah backup.</p>
    <?php endif; ?>
    <noscript><p class="notice error">JavaScript diperlukan untuk meminta lokasi dan memilih atau mengambil foto.</p></noscript>
    <form id="geo-capture-form" class="geo-form" method="post" action="?page=admin&amp;tab=geocoding" enctype="multipart/form-data">
        <?php token_input(); ?>
        <input type="hidden" name="action" value="geocoding_test">
        <label class="geo-consent"><input id="geo-consent" type="checkbox" name="consent" value="1" required><span>Saya berhak menggunakan foto dan lokasi ini. Koordinat dapat dikirim ke Google Geocoding untuk perkiraan alamat; foto dan koordinat disimpan secara privat.</span></label>
        <p id="geo-status" class="geo-status" role="status" aria-live="polite">Centang persetujuan dan minta lokasi untuk memulai.</p>
        <button class="button primary" type="button" id="geo-locate">1. Minta lokasi</button>
        <p id="geo-location" class="geo-location" hidden></p>
        <div class="geo-buttons">
            <button class="button primary" type="button" id="geo-open" hidden>2. Buka kamera</button>
            <button class="button" type="button" id="geo-upload" hidden>2. Unggah foto JPEG</button>
        </div>
        <input id="geo-file" type="file" accept="image/jpeg,.jpg,.jpeg" hidden>
        <p class="geo-status">Foto maksimal 8 MB. Foto unggahan tidak membuktikan lokasi atau waktu pengambilan.</p>
        <video id="geo-video" class="geo-camera" playsinline autoplay muted hidden aria-label="Pratinjau kamera"></video>
        <canvas id="geo-canvas" hidden></canvas>
        <img id="geo-preview" class="geo-camera" alt="Pratinjau foto bukti kirim" hidden>
        <div class="geo-buttons">
            <button class="button primary" type="button" id="geo-snap" hidden>Ambil foto</button>
            <button class="button" type="button" id="geo-retake" hidden>Foto ulang</button>
            <button class="button primary" type="submit" id="geo-save" hidden>Simpan bukti tes</button>
        </div>
        <section id="geo-result" class="geo-google-result" hidden aria-live="polite">
            <strong>Foto dan lokasi berhasil disimpan</strong>
            <p id="geo-result-coordinates"></p>
            <div id="geo-address-area" hidden><strong>Perkiraan alamat</strong><p id="geo-address"></p><p class="geo-attribution" translate="no">Google Maps</p></div>
            <p id="geo-warning" hidden></p>
            <a href="?page=admin&amp;tab=geocoding">Perbarui riwayat tes</a>
        </section>
    </form>
    <div class="geo-history">
        <h3>Riwayat tes</h3>
        <p>Menampilkan hingga 50 tes per halaman. Klik Lihat alamat untuk meminta perkiraan alamat dari Google. Alamat tidak disimpan dan dapat berbeda dari lokasi sebenarnya. Permintaan dapat menggunakan kuota Google. Data tes versi sebelumnya mungkin menggunakan lokasi EXIF foto.</p>
        <noscript><p>Lihat alamat memerlukan JavaScript.</p></noscript>
        <?php if (!$geocodingTests): ?>
            <p>Belum ada data tes.</p>
        <?php else: ?>
            <div class="geo-table-scroll" tabindex="0" role="region" aria-label="Riwayat tes lokasi foto; geser ke samping untuk melihat seluruh kolom">
                <table class="geo-table">
                    <thead><tr><th>Foto</th><th>Waktu (WIB)</th><th>Perkiraan alamat</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($geocodingTests as $test): ?>
                        <tr>
                            <td><a href="?page=admin&amp;tab=geocoding&amp;photo=<?= (int) $test['id'] ?>" target="_blank" rel="noopener">Lihat foto</a></td>
                            <td><?= h(dashboard_wib($test['created_at'] ?? null, 'd M Y H:i')) ?></td>
                            <td>
                                <form class="geo-address-form" method="post" action="?page=admin&amp;tab=geocoding">
                                    <?php token_input(); ?>
                                    <input type="hidden" name="action" value="geocoding_address">
                                    <input type="hidden" name="id" value="<?= (int) $test['id'] ?>">
                                    <button class="button" type="submit">Lihat alamat</button>
                                    <p class="geo-address-status" role="status" aria-live="polite"></p>
                                    <div class="geo-google-result geo-history-result" hidden><span class="geo-address-text"></span><p class="geo-attribution" translate="no">Google Maps</p></div>
                                </form>
                            </td>
                            <td><form method="post" action="?page=admin&amp;tab=geocoding"><?php token_input(); ?><input type="hidden" name="action" value="geocoding_delete"><input type="hidden" name="id" value="<?= (int) $test['id'] ?>"><button class="button danger" type="submit" onclick="return confirm('Hapus foto dan data tes ini?')">Hapus</button></form></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if ($geoPage > 1 || $geoHasNext): ?>
            <nav class="geo-pagination" aria-label="Halaman riwayat tes">
                <?php if ($geoPage > 1): ?><a href="?page=admin&amp;tab=geocoding&amp;geo_page=<?= $geoPage - 1 ?>">&larr; Sebelumnya</a><?php endif; ?>
                <span>Halaman <?= $geoPage ?></span>
                <?php if ($geoHasNext): ?><a href="?page=admin&amp;tab=geocoding&amp;geo_page=<?= $geoPage + 1 ?>">Berikutnya &rarr;</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
</section>
