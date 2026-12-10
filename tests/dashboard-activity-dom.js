'use strict';

// Integrasi DataTables asli dalam DOM simulasi tanpa MySQL atau SSO.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const root = path.join(__dirname, '..');
const read = file => fs.readFileSync(path.join(root, file), 'utf8');
const rows = Array.from({ length: 15 }, (_, i) => {
  const day = String(15 - i).padStart(2, '0');
  return `<tr><td data-order="2026-01-${day} 00:00:00">${day} Jan 2026 07:00</td><td>Kunjungan halaman</td><td>Halaman ${15 - i}</td><td>Mobile</td><td>2001:db8::1</td><td>Indonesia</td><td>—</td></tr>`;
}).join('');
function html(body, empty = '') {
  return `<!doctype html><html><head><style>${read('public/assets/css/admin.css')}</style></head><body><div class="dashboard"><div class="activity-table-wrap" tabindex="0"><table id="activity-table" class="activity-table"><thead><tr><th>Waktu</th><th>Aktivitas</th><th>Label</th><th>Perangkat</th><th>Alamat IP</th><th>Negara</th><th>Alamat</th></tr></thead><tbody>${body}</tbody></table>${empty}</div></div></body></html>`;
}
function windowFor(markup, libraries = true) {
  const dom = new JSDOM(markup, { runScripts: 'outside-only', url: 'http://localhost/' });
  if (libraries) {
    dom.window.eval(read('public/assets/vendor/jquery/jquery.min.js'));
    dom.window.eval(read('public/assets/vendor/datatables/dataTables.min.js'));
  }
  dom.window.eval(read('public/assets/js/dashboard-activity.js'));
  return dom;
}
const dom = windowFor(html(rows));
const { document, jQuery: $ } = dom.window;
const dt = $('#activity-table').DataTable();
assert.equal(dt.rows().count(), 15);
assert.equal(document.querySelectorAll('#activity-table tbody tr').length, 10);
assert.equal(document.querySelector('#activity-table tbody tr td').textContent, '15 Jan 2026 07:00', 'Urutan awal tetap terbaru dari server');
assert.equal(document.querySelector('.dt-search input').placeholder, 'Cari aktivitas...');
assert.equal(document.querySelector('.activity-table-wrap').classList.contains('is-enhanced'), true);
assert.equal(document.querySelector('.dt-layout-table').getAttribute('tabindex'), '0');
assert.equal(document.querySelector('.dt-layout-table').getAttribute('role'), 'region');
// Ketujuh kolom mendapat lebar sendiri, termasuk colgroup yang dibuat DataTables.
const headers = [...document.querySelectorAll('#activity-table thead th')];
const columns = [...document.querySelectorAll('#activity-table colgroup col')];
const expectedWidths = ['15%', '12%', '17%', '10%', '16%', '12%', '18%'];
assert.deepEqual(headers.map(cell => dom.window.getComputedStyle(cell).width), expectedWidths);
assert.deepEqual(columns.map(cell => dom.window.getComputedStyle(cell).width), expectedWidths);
assert.equal(expectedWidths.reduce((total, width) => total + parseInt(width, 10), 0), 100);
dt.order([0, 'asc']).draw();
assert.equal(document.querySelector('#activity-table tbody tr td').textContent, '01 Jan 2026 07:00', 'Urutan waktu harus memakai tanggal UTC');
dt.order([0, 'desc']).draw();
assert.equal(document.querySelector('#activity-table tbody tr td').textContent, '15 Jan 2026 07:00');
dt.search('Halaman 15').draw();
assert.equal(dt.rows({ search: 'applied' }).count(), 1);
assert.match(document.querySelector('#activity-table tbody').textContent, /Halaman 15/);
dt.search('2001:db8::1').draw();
assert.equal(dt.rows({ search: 'applied' }).count(), 15, 'Alamat IP dapat dicari');
dt.search('Kunjungan halaman').draw();
assert.equal(dt.rows({ search: 'applied' }).count(), 15, 'Jenis aktivitas terjemahan dapat dicari');
dt.search('Indonesia').draw();
assert.equal(dt.rows({ search: 'applied' }).count(), 15, 'Negara dapat dicari');
dt.search('tidak ada').draw();
assert.match(document.querySelector('#activity-table tbody').textContent, /Tidak ada aktivitas yang cocok/);
dt.search('').draw();dt.page(1).draw('page');
assert.equal(document.querySelectorAll('#activity-table tbody tr').length, 5);
dom.window.close();

// Pencarian dan pagination mencakup event di luar 50 baris terbaru.
const manyRows = Array.from({ length: 75 }, (_, i) => `<tr><td data-order="${String(75 - i).padStart(3, '0')}">${75 - i}</td><td>view</td><td>${i === 74 ? 'Aktivitas Paling Lama' : `Aktivitas ${75 - i}`}</td><td>Mobile</td><td>192.0.2.1</td><td>Indonesia</td><td>—</td></tr>`).join('');
const many = windowFor(html(manyRows));
const manyTable = many.window.jQuery('#activity-table').DataTable();
assert.equal(manyTable.rows().count(), 75);
manyTable.search('Aktivitas Paling Lama').draw();
assert.equal(manyTable.rows({ search: 'applied' }).count(), 1);
assert.match(many.window.document.querySelector('#activity-table tbody').textContent, /Aktivitas Paling Lama/);
manyTable.search('').draw();
manyTable.page(7).draw('page');
assert.equal(many.window.document.querySelectorAll('#activity-table tbody tr').length, 5);
assert.match(many.window.document.querySelector('#activity-table tbody').textContent, /Aktivitas Paling Lama/);
many.window.close();
const manyFallback = windowFor(html(manyRows), false);
assert.equal(manyFallback.window.document.querySelectorAll('#activity-table tbody tr').length, 75);
manyFallback.window.close();

// Tanggal yang melintasi tahun harus diurutkan menurut UTC, bukan label WIB.
const boundary = windowFor(html('<tr><td data-order="2025-12-31 16:59:59">31 Dec 2025 23:59</td><td>view</td><td>A</td><td>Mobile</td><td>v1</td><td>—</td><td>—</td></tr><tr><td data-order="2025-12-31 17:00:00">01 Jan 2026 00:00</td><td>view</td><td>B</td><td>Mobile</td><td>v2</td><td>Japan</td><td>—</td></tr>'));
const boundaryTable = boundary.window.jQuery('#activity-table').DataTable();
boundaryTable.order([0, 'asc']).draw();
assert.match(boundary.window.document.querySelector('#activity-table tbody tr td').textContent, /31 Dec 2025 23:59/);
boundaryTable.order([0, 'desc']).draw();
assert.match(boundary.window.document.querySelector('#activity-table tbody tr td').textContent, /01 Jan 2026 00:00/);
boundary.window.close();

const emptyMarkup = html('', '<p id="activity-empty">Belum ada aktivitas.</p>');
const empty = windowFor(emptyMarkup);
assert.equal(empty.window.document.querySelector('#activity-empty').hidden, true);
assert.match(empty.window.document.querySelector('#activity-table tbody').textContent, /Belum ada aktivitas/);
empty.window.close();
const fallback = windowFor(emptyMarkup, false);
assert.equal(fallback.window.document.querySelector('#activity-empty').hidden, false);
assert.equal(fallback.window.document.querySelector('.activity-table-wrap').getAttribute('tabindex'), '0');
fallback.window.close();
console.log('Tes DataTables aktivitas berhasil.');
