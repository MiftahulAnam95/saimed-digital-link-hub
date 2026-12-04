(() => {
  'use strict';
  document.querySelectorAll('.geo-address-form').forEach(form => {
    const button = form.querySelector('button[type="submit"]');
    const status = form.querySelector('.geo-address-status');
    const result = form.querySelector('.geo-history-result');
    const address = form.querySelector('.geo-address-text');
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (button.disabled) return;
      button.disabled = true;
      result.hidden = true;
      address.textContent = '';
      status.textContent = 'Meminta alamat dari Google…';
      try {
        // Jangan gunakan form.action: input bernama action menutupi properti tersebut.
        const url = form.getAttribute('action');
        if (!url) throw new Error('missing action');
        const response = await fetch(url, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store' });
        let data;
        try { data = await response.json(); } catch (_) { throw new Error('invalid response'); }
        if (!response.ok || !data.ok || typeof data.address !== 'string' || !data.address.trim()) {
          status.textContent = typeof data.message === 'string' ? data.message : 'Alamat tidak tersedia. Periksa sesi dan coba lagi.';
          return;
        }
        address.textContent = data.address;
        result.hidden = false;
        status.textContent = 'Alamat perkiraan ditampilkan sementara.';
      } catch (_) {
        status.textContent = 'Alamat tidak dapat dimuat. Periksa koneksi dan sesi, lalu coba lagi.';
      } finally {
        button.disabled = false;
      }
    });
  });
})();
