(() => {
  const table = document.getElementById('activity-table');
  if (!table || !window.jQuery || !window.jQuery.fn.DataTable) return;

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

  const ipTable = document.getElementById('ip-click-table');
  if (ipTable) {
    window.jQuery(ipTable).DataTable({
      order: [], autoWidth: false, pageLength: 10, lengthMenu: [10, 25, 50], pagingType: 'simple_numbers',
      search: { smart: false },
      layout: { topStart: 'search', topEnd: 'pageLength', bottomStart: 'info', bottomEnd: 'paging' },
      columnDefs: [{ targets: 2, orderable: false }],
      language: {
        search: 'Cari IP atau tautan _INPUT_', searchPlaceholder: 'Cari IP atau tautan...', lengthMenu: 'Tampilkan _MENU_ IP',
        info: 'Menampilkan _START_–_END_ dari _TOTAL_ IP', infoEmpty: 'Tidak ada IP untuk ditampilkan',
        infoFiltered: '(disaring dari _MAX_ IP)', zeroRecords: 'Tidak ada IP atau tautan yang cocok', emptyTable: 'Belum ada klik dengan IP',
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
      ipScroll.setAttribute('aria-label', 'Tabel klik tautan per IP');
    }
  }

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
