'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { JSDOM } = require('jsdom');
const read = file => fs.readFileSync(file, 'utf8');
const rows = Array.from({ length: 15 }, (_, i) => `<tr><td>192.0.2.${i + 1}</td><td data-order="${15 - i}"><span class="ip-count-badge">${15 - i} klik</span></td><td><a href="?page=admin&tab=activity&click_ip=${i}">Detail IP</a></td></tr>`).join('');
const markup = `<!doctype html><body><div class="ip-click-table-wrap" tabindex="0" aria-label="Daftar IP"><table id="ip-click-table" class="ip-click-table" data-mode="ips"><thead><tr><th>Alamat IP</th><th>Total Klik</th><th>Detail</th></tr></thead><tbody>${rows}</tbody></table></div><div class="activity-table-wrap"><table id="activity-table"><thead><tr><th>Waktu</th></tr></thead><tbody></tbody></table></div></body>`;
function makeDom(html, libs) {
  const dom = new JSDOM(html, { runScripts: 'outside-only', url: 'https://example.test/' });
  if (libs) {
    dom.window.eval(read('public/assets/vendor/jquery/jquery.min.js'));
    dom.window.eval(read('public/assets/vendor/datatables/dataTables.min.js'));
  }
  dom.window.eval(read('public/assets/js/dashboard-activity.js'));
  return dom;
}
const styledMarkup = markup.replace('<body>', `<head><style>${read('public/assets/css/style.css')}
${read('public/assets/vendor/datatables/dataTables.dataTables.min.css')}
${read('public/assets/css/admin.css')}</style></head><body class="dashboard">`);
function checkIpAlignment(win, enhanced) {
  for (const column of [2, 3]) {
    assert.equal(win.getComputedStyle(win.document.querySelector(`#ip-click-table thead th:nth-child(${column})`)).textAlign, 'center');
    assert.equal(win.getComputedStyle(win.document.querySelector(`#ip-click-table tbody td:nth-child(${column})`)).textAlign, 'center');
    if (enhanced) assert.equal(win.getComputedStyle(win.document.querySelector(`#ip-click-table thead th:nth-child(${column}) .dt-column-header`)).justifyContent, 'center');
  }
  assert.equal(win.getComputedStyle(win.document.querySelector('#ip-click-table thead th:nth-child(1)')).textAlign, 'left', 'Kolom IP tetap rata kiri');
}
const dom = makeDom(styledMarkup, true);
const { document, jQuery } = dom.window;
const table = jQuery('#ip-click-table').DataTable();
checkIpAlignment(dom.window, true);
assert.equal(document.querySelector('.ip-click-table-wrap .dt-search input').placeholder, 'Cari alamat IP...');
assert.equal(table.rows().count(), 15);
assert.equal(document.querySelectorAll('#ip-click-table tbody tr').length, 10);
assert.match(document.querySelector('#ip-click-table a').href, /click_ip=0/);
table.order([1, 'asc']).draw();
assert.match(document.querySelector('#ip-click-table tbody tr td').textContent, /192\.0\.2\.15/, 'Pengurutan jumlah klik tetap numerik');
table.search('192.0.2.15').draw();
assert.equal(table.rows({ search: 'applied' }).count(), 1);
assert.equal(document.querySelector('.ip-click-table-wrap .dt-layout-table').getAttribute('aria-label'), 'Daftar IP');
dom.window.close();
const fallback = makeDom(styledMarkup, false);
checkIpAlignment(fallback.window, false);
assert.equal(fallback.window.document.querySelectorAll('#ip-click-table tbody tr').length, 15);
assert.match(fallback.window.document.querySelector('#ip-click-table a').href, /click_ip=0/);
fallback.window.close();
const historyRows = '<tr><td>Desktop</td><td data-order="2026-01-01 00:00:00">01 Jan 2026</td><td>Indonesia</td><td>—</td></tr><tr><td>Mobile</td><td data-order="2025-12-31 17:00:00">01 Jan 2026</td><td>Indonesia</td><td>—</td></tr>';
const historyMarkup = markup.replace('data-mode="ips"', 'data-mode="history"').replace('<th>Alamat IP</th><th>Total Klik</th><th>Detail</th>', '<th>Jenis Perangkat</th><th>Waktu klik (WIB)</th><th>Negara</th><th>Alamat</th>').replace(rows, historyRows);
const history = makeDom(historyMarkup, true);
const historyTable = history.window.jQuery('#ip-click-table').DataTable();
assert.equal(historyTable.rows().count(), 2);
assert.equal(historyTable.column(3).orderable(), false);
historyTable.order([1, 'asc']).draw();
assert.equal(history.window.document.querySelector('#ip-click-table tbody tr td').textContent, 'Mobile', 'Urutkan waktu berdasarkan UTC, bukan perangkat atau label WIB');
historyTable.search('Desktop').draw();
assert.equal(historyTable.rows({search: 'applied'}).count(), 1, 'Perangkat dapat dicari');
historyTable.search('Indonesia').draw();
assert.equal(historyTable.rows({search: 'applied'}).count(), 2, 'Negara dapat dicari');
history.window.close();
const historyFallback = makeDom(historyMarkup, false);
assert.equal(historyFallback.window.document.querySelectorAll('#ip-click-table tbody tr').length, 2);
historyFallback.window.close();
console.log('Tes navigasi klik per IP berhasil (DataTables dan fallback).');
// Kolom URL ditambahkan hanya pada daftar tautan; hitungan tetap dapat diurutkan.
const longUrl = 'https://wa.me/6281113310040?text=' + 'panjang%20'.repeat(30);
const linkRows = [
  `<tr><td>Shopee</td><td><span class="ip-target-url" title="${longUrl}">${longUrl}</span></td><td data-order="10"><span>10 klik</span></td><td><a href="?click_link=a">Lihat IP</a></td></tr>`,
  '<tr><td>Tokopedia</td><td><span class="ip-target-url">https://example.test/tokopedia</span></td><td data-order="2"><span>2 klik</span></td><td><a href="?click_link=b">Lihat IP</a></td></tr>',
].join('');
const linkMarkup = markup.replace('data-mode="ips"', 'data-mode="links"').replace('<th>Alamat IP</th><th>Total Klik</th><th>Detail</th>', '<th>Nama Tautan</th><th>URL Tujuan</th><th>Total Klik</th><th>Detail</th>').replace(rows, linkRows);
const linkDom = makeDom(linkMarkup.replace('<body>', `<head><style>${read('public/assets/css/style.css')}\n${read('public/assets/css/admin.css')}</style></head><body class="dashboard">`), true);
const linkTable = linkDom.window.jQuery('#ip-click-table').DataTable();
assert.equal(linkDom.window.document.querySelector('.ip-click-table-wrap .dt-search input').placeholder, 'Cari tautan...');
assert.equal(linkTable.column(2).orderable(), true);
assert.equal(linkTable.column(3).orderable(), false);
assert.equal(linkDom.window.getComputedStyle(linkDom.window.document.querySelector('#ip-click-table thead th:nth-child(3)')).textAlign, 'center');
assert.equal(linkDom.window.getComputedStyle(linkDom.window.document.querySelector('#ip-click-table tbody td:nth-child(3)')).textAlign, 'center');
const url = linkDom.window.document.querySelector('.ip-target-url');
const urlStyle = linkDom.window.getComputedStyle(url);
assert.equal(urlStyle.whiteSpace, 'normal', 'URL harus dapat turun baris meskipun style global td nowrap');
assert.equal(urlStyle.overflowWrap, 'anywhere');
assert.equal(urlStyle.wordBreak, 'break-word');
assert.equal(url.textContent, longUrl, 'URL penuh tetap tersedia');
assert.equal(url.title, longUrl);
linkTable.order([2, 'asc']).draw();
assert.equal(linkDom.window.document.querySelector('#ip-click-table tbody tr td').textContent, 'Tokopedia');
linkTable.search('6281113310040').draw();
assert.equal(linkTable.rows({search:'applied'}).count(), 1);
linkDom.window.close();
const linkFallback = makeDom(linkMarkup.replace('<body>', `<head><style>${read('public/assets/css/style.css')}\n${read('public/assets/css/admin.css')}</style></head><body class="dashboard">`), false);
assert.equal(linkFallback.window.getComputedStyle(linkFallback.window.document.querySelector('.ip-target-url')).whiteSpace, 'normal');
assert.equal(linkFallback.window.document.querySelector('.ip-target-url').textContent, longUrl);
linkFallback.window.close();

// Warna header ketiga tahap harus sama dengan Log Aktivitas, dengan maupun tanpa DataTables.
for (const mode of [markup, historyMarkup, linkMarkup]) {
  for (const libraries of [true, false]) {
    const themed = mode.replace('id="activity-table"', 'id="activity-table" class="activity-table"')
      .replace('<body>', `<head><style>${read('public/assets/css/style.css')}
${read('public/assets/vendor/datatables/dataTables.dataTables.min.css')}
${read('public/assets/css/admin.css')}</style></head><body class="dashboard">`);
    const instance = makeDom(themed, libraries);
    const headers = instance.window.document.querySelectorAll('#ip-click-table thead th');
    const reference = instance.window.getComputedStyle(instance.window.document.querySelector('#activity-table thead th'));
    assert.equal(reference.backgroundColor, 'rgb(227, 241, 253)');
    assert.equal(reference.fontSize, '12px');
    for (const header of headers) {
      const style = instance.window.getComputedStyle(header);
      assert.equal(style.backgroundColor, reference.backgroundColor, 'Latar header harus sama dengan log aktivitas');
      assert.equal(style.color, reference.color, 'Warna teks header harus sama dengan log aktivitas');
      assert.equal(style.fontSize, reference.fontSize, 'Ukuran font header harus sama dengan log aktivitas');
    }
    instance.window.close();
  }
}

// Tab Aktivitas kini memuat analisis tanpa tabel Log Aktivitas.
const onlyAnalysis = markup.replace(/<div class="activity-table-wrap">.*?<\/div>/, '');
const standalone = makeDom(onlyAnalysis, true);
assert.equal(standalone.window.document.querySelector('#activity-table'), null);
const standaloneDt = standalone.window.jQuery('#ip-click-table').DataTable();
assert.equal(standaloneDt.rows().count(), 15);
assert.equal(standalone.window.document.querySelectorAll('#ip-click-table tbody tr').length, 10);
standaloneDt.search('192.0.2.15').draw();
assert.equal(standaloneDt.rows({search: 'applied'}).count(), 1);
standalone.window.close();
const standaloneFallback = makeDom(onlyAnalysis, false);
assert.equal(standaloneFallback.window.document.querySelectorAll('#ip-click-table tbody tr').length, 15);
standaloneFallback.window.close();
