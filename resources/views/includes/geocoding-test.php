<section class="panel geo-panel" aria-labelledby="geo-title">
    <div class="activity-heading">
        <p class="activity-eyebrow">FITUR SEMENTARA</p>
        <h2 id="geo-title">Tes lokasi dari foto</h2>
        <p>Ambil koordinat GPS dari foto JPEG asli dan periksa perkiraan alamatnya.</p>
    </div>
    <div class="geo-information">
        Foto harus memiliki metadata GPS. Foto dari aplikasi pesan atau hasil screenshot sering tidak menyimpan GPS. Lokasi dan alamat adalah perkiraan, bukan bukti pasti posisi pengiriman.
    </div>
    <?php if ($geocodingUnavailable): ?>
        <p class="notice error">Tabel tes belum tersedia. Minta administrator menjalankan migrasi khusus setelah backup.</p>
    <?php endif; ?>
    <form class="geo-form" method="post" action="?page=admin&amp;tab=geocoding" enctype="multipart/form-data">
        <?php token_input(); ?>
        <input type="hidden" name="action" value="geocoding_test">
        <label for="geo-photo">Foto bukti kirim (JPEG, maksimal 8 MB)</label>
        <input id="geo-photo" name="photo" type="file" accept="image/jpeg,.jpg,.jpeg" required>
        <label class="geo-consent"><input type="checkbox" name="consent" value="1" required><span>Saya berhak menggunakan foto ini dan memahami bahwa koordinat GPS akan dikirim ke Google Geocoding. Foto asli dan koordinat disimpan secara privat; alamat Google hanya ditampilkan sementara.</span></label>
        <button class="button primary" type="submit">Tes dan simpan foto</button>
    </form>
    <div class="geo-history">
        <h3>Riwayat tes</h3>
        <p>Menampilkan hingga 50 tes per halaman. Hapus data tes yang tidak lagi diperlukan.</p>
        <?php if (!$geocodingTests): ?>
            <p>Belum ada data tes.</p>
        <?php else: ?>
            <div class="geo-table-scroll" tabindex="0" role="region" aria-label="Riwayat tes lokasi foto; geser ke samping untuk melihat seluruh kolom">
                <table class="geo-table">
                    <thead><tr><th>Foto</th><th>Waktu (WIB)</th><th>Latitude</th><th>Longitude</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($geocodingTests as $test): ?>
                        <tr>
                            <td><a href="?page=admin&amp;tab=geocoding&amp;photo=<?= (int) $test['id'] ?>" target="_blank" rel="noopener">Lihat foto</a></td>
                            <td><?= h(dashboard_wib($test['created_at'] ?? null, 'd M Y H:i')) ?></td>
                            <td><?= h($test['latitude']) ?></td><td><?= h($test['longitude']) ?></td>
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
