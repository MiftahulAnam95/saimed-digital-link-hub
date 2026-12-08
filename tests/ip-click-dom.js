'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const { JSDOM } = require('jsdom');
const read = file => fs.readFileSync(file, 'utf8');
const rows = Array.from({ length: 15 }, (_, i) => `<tr><td>192.0.2.${i + 1}</td><td>${15 - i}</td><td><details><summary>Detail tautan</summary><ul><li>Toko ${i + 1} <strong>${15 - i} klik</strong></li></ul></details></td></tr>`).join('');
const markup = `<!doctype html><body><div class="ip-click-table-wrap" tabindex="0"><table id="ip-click-table"><thead><tr><th>Alamat IP</th><th>Total Klik</th><th>Detail Tautan</th></tr></thead><tbody>${rows}</tbody></table></div><div class="activity-table-wrap"><table id="activity-table"><thead><tr><th>Waktu</th></tr></thead><tbody></tbody></table></div></body>`;
function makeDom(libs) {
  const dom = new JSDOM(markup, { runScripts: 'outside-only', url: 'https://example.test/' });
  if (libs) {
    dom.window.eval(read('public/assets/vendor/jquery/jquery.min.js'));
    dom.window.eval(read('public/assets/vendor/datatables/dataTables.min.js'));
  }
  dom.window.eval(read('public/assets/js/dashboard-activity.js'));
  return dom;
}
const dom = makeDom(true);
const { document, jQuery } = dom.window;
const table = jQuery('#ip-click-table').DataTable();
assert.equal(table.rows().count(), 15);
assert.equal(document.querySelectorAll('#ip-click-table tbody tr').length, 10);
const details = document.querySelector('#ip-click-table details');
details.querySelector('summary').click();
assert.equal(details.open, true);
assert.match(details.textContent, /Toko 1\s+15 klik/);
table.search('192.0.2.15').draw();
assert.equal(table.rows({ search: 'applied' }).count(), 1);
table.search('Toko 2').draw();
assert.equal(table.rows({ search: 'applied' }).count(), 1);
assert.equal(document.querySelector('.ip-click-table-wrap .dt-layout-table').getAttribute('role'), 'region');
dom.window.close();
const fallback = makeDom(false);
assert.equal(fallback.window.document.querySelectorAll('#ip-click-table tbody tr').length, 15);
fallback.window.document.querySelector('summary').click();
assert.equal(fallback.window.document.querySelector('details').open, true);
fallback.window.close();
console.log('Tes ringkasan klik per IP berhasil (DataTables dan fallback).');
