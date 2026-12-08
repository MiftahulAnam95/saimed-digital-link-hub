'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { JSDOM } = require('jsdom');
const read = file => fs.readFileSync(file, 'utf8');
const rows = Array.from({ length: 15 }, (_, i) => `<tr><td>192.0.2.${i + 1}</td><td data-order="${15 - i}"><span class="ip-count-badge">${15 - i} klik</span></td><td><a href="?page=admin&tab=activity&click_ip=${i}">Detail IP</a></td></tr>`).join('');
const markup = `<!doctype html><body><div class="ip-click-table-wrap" tabindex="0" aria-label="Daftar IP"><table id="ip-click-table" data-mode="ips"><thead><tr><th>Alamat IP</th><th>Total Klik</th><th>Detail</th></tr></thead><tbody>${rows}</tbody></table></div><div class="activity-table-wrap"><table id="activity-table"><thead><tr><th>Waktu</th></tr></thead><tbody></tbody></table></div></body>`;
function makeDom(html, libs) {
  const dom = new JSDOM(html, { runScripts: 'outside-only', url: 'https://example.test/' });
  if (libs) {
    dom.window.eval(read('public/assets/vendor/jquery/jquery.min.js'));
    dom.window.eval(read('public/assets/vendor/datatables/dataTables.min.js'));
  }
  dom.window.eval(read('public/assets/js/dashboard-activity.js'));
  return dom;
}
const dom = makeDom(markup, true);
const { document, jQuery } = dom.window;
const table = jQuery('#ip-click-table').DataTable();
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
const fallback = makeDom(markup, false);
assert.equal(fallback.window.document.querySelectorAll('#ip-click-table tbody tr').length, 15);
assert.match(fallback.window.document.querySelector('#ip-click-table a').href, /click_ip=0/);
fallback.window.close();
const history = makeDom(markup.replace('data-mode="ips"', 'data-mode="history"').replace('<th>Total Klik</th><th>Detail</th>', '').replace(rows, '<tr><td data-order="2026-01-01 00:00:00">01 Jan 2026</td></tr>'), true);
assert.equal(history.window.jQuery('#ip-click-table').DataTable().rows().count(), 1);
history.window.close();
console.log('Tes navigasi klik per IP berhasil (DataTables dan fallback).');
