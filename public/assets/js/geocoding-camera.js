(() => {
  'use strict';
  const form = document.getElementById('geo-capture-form');
  if (!form) return;
  const el = id => document.getElementById('geo-' + id);
  const status = text => { el('status').textContent = text; };
  const locate = el('locate'), open = el('open'), snap = el('snap'), retake = el('retake'), save = el('save');
  const video = el('video'), preview = el('preview'), canvas = el('canvas'), upload = el('upload'), file = el('file');
  let position = null, captured = null, stream = null, previewUrl = null, serial = 0, saving = false;
  const maxAgeMs = 120000;

  function stopCamera() {
    if (stream) stream.getTracks().forEach(track => track.stop());
    stream = null;
    video.srcObject = null;
    video.hidden = true;
    snap.hidden = true;
  }
  function clearPreview() {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
    preview.removeAttribute('src');
    preview.hidden = true;
    captured = null;
    file.value = '';
    retake.hidden = true;
    save.hidden = true;
  }
  function reset() {
    serial++;
    position = null;
    stopCamera();
    clearPreview();
    open.hidden = true;
    upload.hidden = true;
    el('location').hidden = true;
    locate.hidden = false;
    locate.disabled = false;
  }
  function fresh() { return position && Date.now() - position.receivedAt < maxAgeMs && Date.now() >= position.receivedAt; }
  function requireFresh() {
    if (fresh()) return true;
    reset();
    status('Lokasi sudah terlalu lama atau belum tersedia. Minta lokasi kembali sebelum memilih foto.');
    return false;
  }

  locate.addEventListener('click', () => {
    if (saving) return;
    reset();
    el('result').hidden = true;
    if (!el('consent').checked) { status('Centang persetujuan terlebih dahulu.'); return; }
    if (!window.isSecureContext || !navigator.geolocation) {
      status('Lokasi memerlukan browser yang mendukung HTTPS atau localhost.'); return;
    }
    const token = ++serial;
    locate.disabled = true;
    status('Meminta izin lokasi dan menunggu lokasi perangkat…');
    navigator.geolocation.getCurrentPosition(p => {
      if (token !== serial) return;
      locate.disabled = false;
      const { latitude, longitude, accuracy } = p.coords;
      if (!Number.isFinite(latitude) || Math.abs(latitude) > 90 || !Number.isFinite(longitude) || Math.abs(longitude) > 180 || !Number.isFinite(accuracy) || accuracy < 0 || !Number.isFinite(p.timestamp) || Math.abs(Date.now() - p.timestamp) > 30000) {
        status('Lokasi tidak valid atau terlalu lama. Minta lokasi kembali.'); return;
      }
      position = { latitude, longitude, receivedAt: Date.now() };
      el('location').textContent = `Lokasi: ${latitude.toFixed(7)}, ${longitude.toFixed(7)} · perkiraan akurasi ±${Math.round(accuracy)} m`;
      el('location').hidden = false;
      open.hidden = false;
      upload.hidden = false;
      status('Lokasi didapat. Buka kamera atau unggah foto JPEG dari perangkat.');
    }, error => {
      if (token !== serial) return;
      locate.disabled = false;
      status(error.code === 1 ? 'Izin lokasi ditolak. Izinkan lokasi di browser dan perangkat, lalu coba lagi.' : 'Lokasi tidak tersedia atau waktu permintaan habis. Periksa layanan lokasi dan coba lagi.');
    }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
  });

  async function openCamera() {
    if (saving || !el('consent').checked || !requireFresh()) return;
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { status('Kamera tidak didukung browser. Anda dapat mengunggah foto JPEG.'); return; }
    stopCamera(); clearPreview();
    const token = ++serial;
    open.disabled = true;
    status('Meminta izin kamera…');
    try {
      const nextStream = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: { ideal: 'environment' } } });
      if (token !== serial || !fresh() || !el('consent').checked) {
        nextStream.getTracks().forEach(track => track.stop());
        if (token === serial) { reset(); status('Lokasi sudah terlalu lama. Minta lokasi kembali.'); }
        return;
      }
      stream = nextStream;
      video.srcObject = stream;
      video.hidden = false;
      open.hidden = true;
      snap.hidden = false;
      status('Kamera terbuka. Arahkan ke barang lalu ambil foto.');
      try { await video.play(); } catch (_) { status('Pratinjau kamera belum siap. Periksa izin kamera atau coba lagi.'); }
    } catch (_) {
      if (token === serial) status('Kamera tidak dapat dibuka. Periksa izin kamera dan pastikan kamera tidak dipakai aplikasi lain.');
    } finally { open.disabled = false; }
  }
  open.addEventListener('click', openCamera);
  retake.addEventListener('click', openCamera);
  upload.addEventListener('click', () => {
    if (saving || !el('consent').checked || !requireFresh()) return;
    // Batalkan permintaan kamera yang masih tertunda dan tutup kamera aktif.
    serial++; stopCamera(); clearPreview();
    open.hidden = false;
    file.click();
  });
  file.addEventListener('change', () => {
    if (saving || !el('consent').checked || !requireFresh()) return;
    const selected = file.files && file.files[0];
    if (!selected) return;
    if (!selected.size || selected.size > 8 * 1024 * 1024 ||
        (selected.type && selected.type !== 'image/jpeg') ||
        (!selected.type && !/\.jpe?g$/i.test(selected.name))) {
      clearPreview();
      status('Pilih foto JPEG yang valid dan tidak lebih dari 8 MB.');
      return;
    }
    captured = selected;
    previewUrl = URL.createObjectURL(selected);
    preview.src = previewUrl;
    preview.hidden = false;
    save.hidden = false;
    status('Foto unggahan siap. Lokasi yang disimpan adalah lokasi perangkat saat ini, bukan lokasi foto.');
  });
  snap.addEventListener('click', () => {
    if (!stream || saving || !requireFresh()) return;
    if (!video.videoWidth || !video.videoHeight) { status('Kamera belum siap. Tunggu sebentar lalu coba lagi.'); return; }
    const scale = Math.min(1, 2048 / Math.max(video.videoWidth, video.videoHeight));
    canvas.width = Math.max(1, Math.round(video.videoWidth * scale));
    canvas.height = Math.max(1, Math.round(video.videoHeight * scale));
    const context = canvas.getContext('2d');
    if (!context || typeof canvas.toBlob !== 'function') { status('Browser tidak mendukung pengambilan foto.'); return; }
    context.drawImage(video, 0, 0, canvas.width, canvas.height);
    const token = ++serial;
    snap.disabled = true;
    canvas.toBlob(blob => {
      snap.disabled = false;
      if (token !== serial) return;
      if (!blob || blob.type !== 'image/jpeg' || blob.size > 8 * 1024 * 1024) { status('Foto gagal dibuat. Coba ambil foto kembali.'); return; }
      if (!requireFresh()) return;
      captured = blob;
      stopCamera();
      previewUrl = URL.createObjectURL(blob);
      preview.src = previewUrl;
      preview.hidden = false;
      retake.hidden = false;
      save.hidden = false;
      status('Foto siap. Periksa foto, lalu simpan bersama lokasi perangkat.');
    }, 'image/jpeg', 0.85);
  });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (saving || !captured || !el('consent').checked || !requireFresh()) return;
    saving = true;
    save.disabled = true; retake.disabled = true; locate.disabled = true; open.disabled = true; upload.disabled = true;
    const data = new FormData(form);
    data.set('latitude', position.latitude.toFixed(7));
    data.set('longitude', position.longitude.toFixed(7));
    data.set('photo', captured, 'bukti-kirim.jpg');
    status('Menyimpan foto dan lokasi…');
    try {
      // Input bernama "action" dapat menutupi properti form.action pada browser.
      const actionUrl = form.getAttribute('action');
      if (!actionUrl) throw new Error('missing form action');
      const response = await fetch(actionUrl, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'Accept': 'application/json' }, cache: 'no-store' });
      let body;
      try { body = await response.json(); } catch (_) { throw new Error('uncertain'); }
      if (!response.ok || !body.ok) {
        if (response.status >= 500) throw new Error('uncertain');
        status(body.message || 'Data ditolak. Periksa sesi dan coba lagi.');
        saving = false; save.disabled = false; retake.disabled = false; locate.disabled = false; open.disabled = false; upload.disabled = false;
        return;
      }
      const result = body.result;
      clearPreview(); position = null;
      open.hidden = true; upload.hidden = true;
      locate.hidden = false; locate.disabled = false;
      el('result-coordinates').textContent = `Lokasi perangkat: ${result.latitude}, ${result.longitude}`;
      el('address-area').hidden = !result.address;
      el('address').textContent = result.address || '';
      el('warning').hidden = !result.warning;
      el('warning').textContent = result.warning || '';
      el('result').hidden = false;
      el('location').hidden = true;
      status('Bukti tes tersimpan.');
      saving = false; save.disabled = false; retake.disabled = false; open.disabled = false; upload.disabled = false;
    } catch (_) {
      // Respons bisa hilang setelah server menyimpan: jangan otomatis kirim ulang.
      clearPreview(); position = null; open.hidden = true; upload.hidden = true; el('location').hidden = true;
      status('Status penyimpanan tidak dapat dipastikan. Periksa riwayat sebelum mencoba lagi agar tidak membuat data ganda.');
      locate.hidden = false; locate.disabled = false; saving = false; save.disabled = false; retake.disabled = false; open.disabled = false; upload.disabled = false;
    }
  });
  el('consent').addEventListener('change', () => { if (!el('consent').checked && !saving) { reset(); status('Persetujuan dibatalkan.'); } });
  window.addEventListener('pagehide', () => { serial++; stopCamera(); });
  document.addEventListener('visibilitychange', () => {
    // Pemilih berkas sistem dapat menyembunyikan halaman; jangan buang lokasi/foto.
    // Kamera aktif atau permintaan kamera tertunda tetap dihentikan untuk privasi.
    if (document.hidden && !saving && (stream || open.disabled)) {
      serial++; stopCamera(); open.disabled = false; open.hidden = false;
      status('Kamera dihentikan. Buka kembali atau unggah foto.');
    }
  });
})();
