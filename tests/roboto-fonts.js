'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const read = p => fs.readFileSync(p, 'utf8');
const fontDir = 'public/assets/fonts/roboto';
const fontsCss = read(`${fontDir}/roboto.css`);
const urls = [...fontsCss.matchAll(/url\(([^)]+)\)/g)].map(m => m[1]);
assert.equal(urls.length, 18, 'Font normal dan italic beserta seluruh subset harus tersedia');
for (const url of urls) {
  assert.match(url, /^\.\/files\/roboto-[a-z-]+-wght-(normal|italic)\.woff2$/);
  assert.equal(fs.readFileSync(path.join(fontDir, url)).subarray(0, 4).toString(), 'wOF2');
}
assert.match(read(`${fontDir}/LICENSE`), /SIL OPEN FONT LICENSE Version 1\.1/);
assert.match(fontsCss, /font-weight:\s*100 900/);
assert.match(fontsCss, /font-display:\s*swap/);
const markup = `<!doctype html><html><head><style>${read('public/assets/css/style.css')}\n${read('public/assets/css/admin.css')}</style></head><body><div class="public-shell"><button>Tautan</button></div><div class="dashboard"><input><textarea></textarea><table><tbody><tr><td>Aktivitas</td></tr></tbody></table></div><div class="swal2-container"><div class="swal2-popup"><button>OK</button></div></div></body></html>`;
const dom = new JSDOM(markup);
for (const selector of ['body', '.public-shell', '.dashboard', '.swal2-container', '.swal2-popup', '.swal2-popup button']) {
  assert.match(dom.window.getComputedStyle(dom.window.document.querySelector(selector)).fontFamily, /Roboto, sans-serif/, `Roboto belum dipakai pada ${selector}`);
}
const header = read('resources/views/includes/header.php');
const bridge = read('resources/views/auth/sso-bridge.php');
assert.match(header, /assets\/fonts\/roboto\/roboto\.css/);
assert.match(bridge, /assets\/fonts\/roboto\/roboto\.css/);
assert.match(bridge, /class="sso-bridge-page"/);
const csp = read('app/Http/Controllers/SsoController.php');
assert.match(csp, /style-src 'self'; font-src 'self'/);
assert.match(csp, /default-src 'none'; script-src 'self'/);
dom.window.close();
console.log('Tes font Roboto lokal dan konfigurasi SSO berhasil.');
