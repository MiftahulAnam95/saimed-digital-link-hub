(() => {
  const root = document.getElementById('sso-bridge');
  const status = document.getElementById('sso-status');
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  if (!root || !status || !csrf) return;
  const loginButton = document.getElementById('sso-login');
  let starting = false;
  async function startLogin() {
    if (starting) return;
    starting = true;
    if (loginButton) loginButton.disabled = true;
    status.textContent = 'Menyiapkan halaman login SSO...';
    try {
      const result = await fetch(root.dataset.startUrl, {
        method: 'POST', credentials: 'same-origin', cache: 'no-store',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
      });
      if (!result.ok) throw new Error('SSO start');
      const data = await result.json();
      if (data.status !== 'ok' || typeof data.redirect !== 'string') throw new Error('SSO start');
      window.location.replace(data.redirect);
    } catch (_) {
      status.textContent = 'Tidak dapat menyiapkan login SSO. Periksa koneksi dan konfigurasi SSO.';
      starting = false;
      if (loginButton) loginButton.disabled = false;
    }
  }
  loginButton?.addEventListener('click', startLogin);
  (async () => {
    try {
      const response = await fetch(root.dataset.tokenUrl, { credentials: 'include', cache: 'no-store', redirect: 'error' });
      // send-jwt.php mengembalikan 400 jika cookie SSO belum ada.
      if (response.status === 400 || response.status === 401) {
        await startLogin();
        return;
      }
      if (response.status === 403) {
        status.textContent = 'Origin SAIMED tidak diizinkan oleh SSO. Periksa daftar origin dan CORS.';
        return;
      }
      if (!response.ok) throw new Error('SSO');
      const data = await response.json();
      const token = data?.data?.[root.dataset.tokenField];
      if (typeof token !== 'string' || !token) {
        // Respons sukses tanpa properti token menunjukkan kontrak/konfigurasi berbeda.
        status.textContent = 'Token tidak ditemukan dalam respons SSO. Periksa GET_JWT_NAME.';
        return;
      }
      const result = await fetch(root.dataset.acceptUrl, {
        method: 'POST', credentials: 'same-origin', cache: 'no-store',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({ token })
      });
      if (result.ok) {
        window.location.replace(root.dataset.adminUrl);
      } else if (result.status === 401 || result.status === 403) {
        // SAIMED hanya mengembalikan redirect yang sudah diperiksa terhadap allowlist SSO.
        const failure = await result.json();
        if (typeof failure.redirect === 'string') {
          window.location.replace(failure.redirect);
        } else if (failure.status === 'blocked') {
          status.textContent = 'Akun diblokir oleh SSO. Hubungi administrator SSO.';
        } else if (failure.status === 'denied') {
          status.textContent = 'Akun atau website tidak diizinkan oleh SSO.';
        } else if (failure.status === 'forbidden' || result.status === 403) {
          status.textContent = 'Akses ditolak. Halaman admin hanya untuk Super Admin.';
        } else {
          status.textContent = 'Sesi SSO tidak valid. Buka halaman SSO untuk masuk kembali.';
        }
      } else {
        status.textContent = 'Validasi SSO tidak tersedia. Periksa konfigurasi atau hubungi administrator.';
      }
    } catch (_) {
      status.textContent = 'Tidak dapat menghubungi SSO. Periksa koneksi, izin CORS dan cookie lintas situs pada browser.';
    }
  })();
})();
