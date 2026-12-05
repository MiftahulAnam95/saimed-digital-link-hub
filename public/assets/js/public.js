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
  // Izin hanya berlaku pada halaman ini; lokasi tidak disimpan di browser dan tidak ditebak dari IP.
  let sharedLocation = null;
  let locationRequest = 0;
  function track(eventType, extra = {}, confirm = false) {
    const locationData = sharedLocation && Date.now() >= sharedLocation.receivedAt && Date.now() - sharedLocation.receivedAt < 120000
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
      return fetch('?api=track', { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, body })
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
  try {
    const last = Number(sessionStorage.getItem('saimed_last_view') || 0);
    if (Date.now() - last > 1800000) {
      track('view');
      sessionStorage.setItem('saimed_last_view', Date.now());
    }
  } catch {
    track('view');
  }
  const shareLocation = document.getElementById('visitor-location-share');
  const stopLocation = document.getElementById('visitor-location-stop');
  const locationStatus = document.getElementById('visitor-location-status');
  if (shareLocation && stopLocation && locationStatus) {
    shareLocation.addEventListener('click', () => {
      sharedLocation = null;
      stopLocation.hidden = false;
      const request = ++locationRequest;
      if (!window.isSecureContext || !navigator.geolocation) {
        locationStatus.textContent = 'Lokasi tidak tersedia. Gunakan HTTPS atau localhost dan browser yang mendukung lokasi.';
        return;
      }
      shareLocation.disabled = true;
      locationStatus.textContent = 'Meminta izin lokasi…';
      navigator.geolocation.getCurrentPosition(position => {
        if (request !== locationRequest) return;
        shareLocation.disabled = false;
        const { latitude, longitude } = position.coords;
        if (!Number.isFinite(latitude) || Math.abs(latitude) > 90 || !Number.isFinite(longitude) || Math.abs(longitude) > 180 || !Number.isFinite(position.timestamp) || Math.abs(Date.now() - position.timestamp) > 30000) {
          locationStatus.textContent = 'Lokasi tidak valid atau terlalu lama. Coba kembali.';
          return;
        }
        sharedLocation = { latitude, longitude, receivedAt: Date.now() };
        shareLocation.disabled = true;
        locationStatus.textContent = 'Mengirim lokasi…';
        track('location_shared', { targetLabel: 'Pengunjung membagikan lokasi' }, true).then(() => {
          if (request !== locationRequest) return;
          shareLocation.disabled = false;
          locationStatus.textContent = 'Lokasi tersimpan. Selama dua menit lokasi yang sama disertakan pada aktivitas berikutnya di halaman ini; Anda dapat menghentikannya.';
        }).catch(() => {
          if (request !== locationRequest) return;
          sharedLocation = null;
          shareLocation.disabled = false;
          locationStatus.textContent = 'Status penyimpanan lokasi tidak dapat dipastikan. Berbagi lokasi untuk aktivitas berikutnya dihentikan.';
        });
      }, error => {
        if (request !== locationRequest) return;
        shareLocation.disabled = false;
        locationStatus.textContent = error.code === 1 ? 'Izin lokasi ditolak; Anda tetap dapat menggunakan situs.' : 'Lokasi tidak tersedia. Anda tetap dapat menggunakan situs.';
      }, { enableHighAccuracy: true, timeout: 20000, maximumAge: 0 });
    });
    stopLocation.addEventListener('click', () => {
      locationRequest++;
      sharedLocation = null;
      shareLocation.disabled = false;
      stopLocation.hidden = true;
      locationStatus.textContent = 'Berbagi lokasi dihentikan untuk aktivitas berikutnya. Data yang sudah dikirim tidak otomatis dihapus.';
    });
  }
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
