(() => {
  const table = document.getElementById('activity-table');
  if (!window.jQuery || !window.jQuery.fn.DataTable) return;

  // Kedua tabel berada pada tab berbeda dan boleh tersedia secara terpisah.
  if (table) {
    // Waktu pengurutan berasal dari data-order UTC, bukan teks tanggal WIB.
    window.jQuery(table).DataTable({
      order: [], autoWidth: false, pageLength: 10, lengthMenu: [10, 25, 50], pagingType: 'simple_numbers',
      layout: { topStart: 'search', topEnd: 'pageLength', bottomStart: 'info', bottomEnd: 'paging' },
      columnDefs: [{ targets: 0, type: 'string' }],
      language: {
        search: 'Cari aktivitas _INPUT_', searchPlaceholder: 'Cari aktivitas...', lengthMenu: 'Tampilkan _MENU_ aktivitas',
        info: 'Menampilkan _START_–_END_ dari _TOTAL_ aktivitas',
        infoEmpty: 'Tidak ada aktivitas untuk ditampilkan', infoFiltered: '(disaring dari _MAX_ aktivitas)',
        zeroRecords: 'Tidak ada aktivitas yang cocok', emptyTable: 'Belum ada aktivitas',
        paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' },
        aria: { orderable: 'Urutkan kolom ini', orderableReverse: 'Balik urutan kolom ini' },
      },
    });
  }

  const ipTable = document.getElementById('ip-click-table');
  if (ipTable) {
    const history = ipTable.dataset.mode === 'history';
    const searchPlaceholder = history ? 'Cari riwayat...' : ipTable.dataset.mode === 'ips' ? 'Cari alamat IP...' : 'Cari tautan...';
    window.jQuery(ipTable).DataTable({
      order: [], autoWidth: false, pageLength: 10, lengthMenu: [10, 25, 50], pagingType: 'simple_numbers',
      search: { smart: false },
      layout: { topStart: 'search', topEnd: 'pageLength', bottomStart: 'info', bottomEnd: 'paging' },
      columnDefs: history ? [{ targets: 1, type: 'string' }, { targets: 3, orderable: false }] : [{ targets: ipTable.dataset.mode === 'links' ? 3 : 2, orderable: false }],
      language: {
        search: 'Cari _INPUT_', searchPlaceholder, lengthMenu: 'Tampilkan _MENU_ baris',
        info: 'Menampilkan _START_–_END_ dari _TOTAL_ baris', infoEmpty: 'Tidak ada data untuk ditampilkan',
        infoFiltered: '(disaring dari _MAX_ baris)', zeroRecords: 'Tidak ada data yang cocok', emptyTable: 'Belum ada data',
        paginate: { first: 'Pertama', last: 'Terakhir', next: 'Berikutnya', previous: 'Sebelumnya' },
        aria: { orderable: 'Urutkan kolom ini', orderableReverse: 'Balik urutan kolom ini' },
      },
    });
    const ipWrap = ipTable.closest('.ip-click-table-wrap');
    const ipScroll = ipWrap?.querySelector('.dt-layout-table');
    if (ipWrap && ipScroll) {
      ipWrap.classList.add('is-enhanced');
      ipWrap.removeAttribute('tabindex');
      ipScroll.setAttribute('tabindex', '0');
      ipScroll.setAttribute('role', 'region');
      ipScroll.setAttribute('aria-label', ipWrap.getAttribute('aria-label') || 'Tabel klik tautan per IP');
    }
  }

  if (!table) return;
  const empty = document.getElementById('activity-empty');
  if (empty) empty.hidden = true;
  const tableWrap = table.closest('.activity-table-wrap');
  if (tableWrap) {
    tableWrap.classList.add('is-enhanced');
    tableWrap.removeAttribute('tabindex');
    const scrollArea = tableWrap.querySelector('.dt-layout-table');
    if (scrollArea) {
      scrollArea.setAttribute('tabindex', '0');
      scrollArea.setAttribute('role', 'region');
      scrollArea.setAttribute('aria-label', 'Tabel log aktivitas pengunjung; geser ke samping untuk melihat seluruh kolom');
    }
  }
})();
