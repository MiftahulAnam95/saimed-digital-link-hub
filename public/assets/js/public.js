(() => {
  let visitor;
  try {
    visitor = localStorage.getItem('saimed_visitor_id');
    if (!visitor) {
      visitor = crypto.randomUUID
        ? crypto.randomUUID()
        : `visitor-${Date.now()}-${Math.random()}`;
      localStorage.setItem('saimed_visitor_id', visitor);
    }
  } catch {
    visitor = 'anonymous';
  }
  // Koordinat adalah snapshot saat membuka halaman; tidak disimpan di localStorage.
  let sharedLocation = null;
  let locationRequest = 0;
  function track(eventType, extra = {}, confirm = false) {
    const locationData = sharedLocation
      ? { locationConsent: true, location: { latitude: sharedLocation.latitude, longitude: sharedLocation.longitude } }
      : {};
    const body = JSON.stringify({
      eventType,
      visitorId: visitor,
      path: location.pathname,
      referrer: document.referrer,
      ...extra,
      ...locationData,
    });
    if (confirm) {
      return fetch('?api=track', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body, keepalive: true })
        .then(async response => {
          const result = await response.json();
          if (!response.ok || result.tracked !== true) throw new Error('Lokasi tidak tersimpan');
        });
    }
    if (
      !navigator.sendBeacon ||
      !navigator.sendBeacon(
        '?api=track',
        new Blob([body], { type: 'application/json' }),
      )
    )
      fetch('?api=track', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body,
        keepalive: true,
      }).catch(() => {});
  }
  const notice = document.getElementById('location-notice');
  const shell = document.getElementById('public-shell');
  const retry = document.getElementById('location-retry');
  const status = document.getElementById('location-notice-text');
  const warning = document.getElementById('location-storage-warning');

  function recordView() {
    let shouldTrack = true;
    try {
      const last = Number(sessionStorage.getItem('saimed_last_view') || 0);
      shouldTrack = Date.now() - last > 1800000;
      if (shouldTrack) sessionStorage.setItem('saimed_last_view', Date.now());
    } catch { /* Tetap catat kunjungan jika sessionStorage tidak tersedia. */ }
    if (!shouldTrack) return;
    if (warning) warning.hidden = true;
    track('view', {}, true).catch(() => {
      if (warning) {
        warning.hidden = false;
        warning.textContent = 'Lokasi tersedia, tetapi penyimpanan kunjungan belum dapat dipastikan. Aktivitas mungkin tidak memiliki lokasi.';
      }
    });
  }
  function requestLocation() {
    if (!notice || !shell || !retry || !status || retry.disabled) return;
    const request = ++locationRequest;
    if (!window.isSecureContext || !navigator.geolocation) {
      notice.hidden = false;
      status.textContent = 'Lokasi diperlukan. Gunakan HTTPS atau localhost dan browser yang mendukung lokasi.';
      return;
    }
    retry.disabled = true;
    notice.hidden = false;
    status.textContent = 'Meminta izin lokasi. Pilih Izinkan pada browser.';
    try {
      navigator.geolocation.getCurrentPosition(position => {
        if (request !== locationRequest) return;
        const { latitude, longitude } = position.coords;
        if (!Number.isFinite(latitude) || Math.abs(latitude) > 90 || !Number.isFinite(longitude) || Math.abs(longitude) > 180 || !Number.isFinite(position.timestamp) || Math.abs(Date.now() - position.timestamp) > 30000) {
          retry.disabled = false;
          notice.hidden = false;
          status.textContent = 'Lokasi tidak valid atau terlalu lama. Coba lagi.';
          return;
        }
        sharedLocation = { latitude, longitude };
        // Menampilkan halaman tidak bergantung pada ketersediaan database. Jika penyimpanan
        // gagal, tampilkan peringatan dan jangan menyatakan data sudah tersimpan.
        notice.hidden = true;
        shell.removeAttribute('inert');
        recordView();
      }, error => {
        if (request !== locationRequest) return;
        retry.disabled = false;
        notice.hidden = false;
        status.textContent = error.code === 1
          ? 'Izin lokasi ditolak. Ubah izin lokasi di pengaturan browser dan perangkat, lalu coba lagi.'
          : 'Lokasi tidak tersedia atau waktu habis. Aktifkan layanan lokasi perangkat dan coba lagi.';
      }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    } catch (_) {
      retry.disabled = false;
      notice.hidden = false;
      status.textContent = 'Permintaan lokasi tidak dapat dijalankan. Periksa pengaturan browser lalu coba lagi.';
    }
  }
  if (notice && shell && retry && status) {
    retry.addEventListener('click', requestLocation);
    requestLocation();
    // Jika browser mendukung Permissions API, cabut snapshot saat izin dicabut.
    if (navigator.permissions && navigator.permissions.query) {
      navigator.permissions.query({ name: 'geolocation' }).then(permission => {
        permission.addEventListener('change', () => {
          if (permission.state === 'granted') return;
          locationRequest++;
          sharedLocation = null;
          shell.setAttribute('inert', '');
          notice.hidden = false;
          retry.disabled = false;
          status.textContent = 'Izin lokasi berubah. Izinkan kembali untuk membuka halaman.';
        });
      }).catch(() => {});
    }
  }
  // Fallback untuk browser lama tanpa dukungan inert; ini bukan kontrol keamanan server.
  document.addEventListener('click', event => {
    if (shell && !sharedLocation && shell.contains(event.target)) {
      event.preventDefault();
      event.stopImmediatePropagation();
    }
  }, true);
  document
    .querySelectorAll('.track-social')
    .forEach((link) =>
      link.addEventListener('click', () =>
        track('social_click', {
          linkKey: link.dataset.key,
          targetLabel: link.dataset.title,
        }),
      ),
    );
  let timer;
  function toast(message) {
    const el = document.querySelector('.public-toast');
    el.textContent = message;
    el.classList.add('public-toast--visible');
    clearTimeout(timer);
    timer = setTimeout(
      () => el.classList.remove('public-toast--visible'),
      2400,
    );
  }
  function closeMenus() {
    document.querySelectorAll('.link-card').forEach((card) => {
      card.classList.remove('link-card--menu-open');
      card.querySelector('.card-menu').setAttribute('aria-expanded', 'false');
      card.querySelector('.card-dropdown').hidden = true;
    });
  }
  document.querySelectorAll('.link-card').forEach((card) => {
    const data = { linkKey: card.dataset.key, targetLabel: card.dataset.title };
    card
      .querySelector('.card-link')
      .addEventListener('click', () => track('link_click', data));
    card.querySelector('.card-menu').addEventListener('click', (e) => {
      e.stopPropagation();
      const open = card.querySelector('.card-dropdown').hidden;
      closeMenus();
      card.querySelector('.card-dropdown').hidden = !open;
      card.classList.toggle('link-card--menu-open', open);
      e.currentTarget.setAttribute('aria-expanded', String(open));
    });
    card.querySelectorAll('[data-action]').forEach((button) =>
      button.addEventListener('click', async () => {
        const url = new URL(card.dataset.url, location.href).href,
          action = button.dataset.action;
        if (action === 'open') {
          track('link_click', data);
          window.open(url, '_blank', 'noopener,noreferrer');
        } else {
          try {
            if (action === 'share' && navigator.share)
              await navigator.share({ title: card.dataset.title, url });
            else await navigator.clipboard.writeText(url);
            toast(
              action === 'copy'
                ? 'Tautan berhasil disalin'
                : 'Tautan siap dibagikan',
            );
            track('link_action', {
              ...data,
              targetLabel:
                (action === 'copy' ? 'Salin: ' : 'Bagikan: ') +
                card.dataset.title,
            });
          } catch {
            toast('Tindakan dibatalkan atau tidak tersedia');
          }
        }
        closeMenus();
      }),
    );
  });
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.link-card')) closeMenus();
  });
})();
