/**
 * Menangani interaksi halaman produk.php:
 * - Memuat data barang lewat AJAX (fetch) ke api/produk.php
 * - Tambah / ubah / hapus barang tanpa reload halaman
 * - Pencarian & filter kategori/status secara langsung
 */
(function () {
  const $ = (sel) => document.querySelector(sel);
  const API_URL = 'api/produk.php';

  let editingId = null;
  let debounceTimer = null;

  function stockBadgeHtml(item) {
    const stok = Number(item.stok) || 0;
    const min = Number(item.stok_minimum) || 0;
    let dot = 'dot-ok', label = 'Aman';
    if (stok <= 0) { dot = 'dot-out'; label = 'Habis'; }
    else if (stok <= min) { dot = 'dot-low'; label = 'Menipis'; }
    return `<span class="stock-badge"><span class="stock-dot ${dot}"></span>${stok} ${escapeHtml(item.satuan || '')} <span style="color:var(--muted);font-weight:400;">· ${label}</span></span>`;
  }

  function thumbHtml(item) {
    if (item.gambar) {
      return `<img src="uploads/barang/${encodeURIComponent(item.gambar)}" alt="" class="thumb-img">`;
    }
    return `<div class="thumb-placeholder"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg></div>`;
  }

  function rowHtml(item) {
    return `
      <tr data-id="${item.id}">
        <td>${thumbHtml(item)}</td>
        <td>
          <div class="item-name">${escapeHtml(item.nama_barang)}</div>
          ${item.deskripsi ? `<div style="font-size:11.5px;color:var(--muted);margin-top:2px;">${escapeHtml(item.deskripsi)}</div>` : ''}
        </td>
        <td><span class="item-code">${escapeHtml(item.kode_barang)}</span></td>
        <td>${item.nama_kategori ? `<span class="cat-pill">${escapeHtml(item.nama_kategori)}</span>` : '<span style="color:var(--muted);">—</span>'}</td>
        <td>${stockBadgeHtml(item)}</td>
        <td>${rupiah(item.harga_jual)}</td>
        <td>
          <div class="row-actions">
            <button class="icon-btn edit-btn" data-id="${item.id}" title="Ubah">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
            </button>
            <button class="icon-btn delete-btn" data-id="${item.id}" title="Hapus">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2m3 0-1 14a2 2 0 01-2 2H7a2 2 0 01-2-2L4 6"/></svg>
            </button>
          </div>
        </td>
      </tr>`;
  }

  async function fetchBarang() {
    const body = $('#barang-body');
    const params = new URLSearchParams({
      search: $('#search-input').value.trim(),
      kategori: $('#filter-kategori').value,
      status: $('#filter-status').value,
    });

    try {
      const res = await fetch(`${API_URL}?${params.toString()}`);
      const json = await res.json();

      if (!json.success) {
        if (res.status === 401) { window.location.href = 'login.php'; return; }
        body.innerHTML = `<tr><td colspan="7" style="text-align:center;color:var(--danger);padding:24px;">${escapeHtml(json.message || 'Gagal memuat data.')}</td></tr>`;
        return;
      }

      const list = json.data;
      $('#empty-state').style.display = list.length === 0 ? '' : 'none';
      body.innerHTML = list.length === 0 ? '' : list.map(rowHtml).join('');
    } catch (err) {
      body.innerHTML = `<tr><td colspan="7" style="text-align:center;color:var(--danger);padding:24px;">Tidak dapat terhubung ke server.</td></tr>`;
    }
  }

  function setPreview(gambar) {
    const preview = $('#image-preview');
    if (gambar) {
      preview.innerHTML = `<img src="uploads/barang/${encodeURIComponent(gambar)}" alt="">`;
    } else {
      preview.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>`;
    }
  }

  async function handleFileSelect(e) {
    const file = e.target.files[0];
    if (!file) return;
    const status = $('#upload-status');
    status.textContent = 'Mengunggah...';

    const formData = new FormData();
    formData.append('gambar', file);

    try {
      const res = await fetch('api/upload_gambar.php', { method: 'POST', body: formData });
      const json = await res.json();
      if (json.success) {
        $('#f-gambar').value = json.filename;
        setPreview(json.filename);
        status.textContent = 'Foto berhasil diunggah.';
      } else {
        status.textContent = json.message || 'Gagal mengunggah foto.';
      }
    } catch (err) {
      status.textContent = 'Tidak dapat terhubung ke server.';
    }
  }
  $('#f-gambar-file').addEventListener('change', handleFileSelect);

  function openModal(item) {
    editingId = item ? item.id : null;
    $('#modal-title').textContent = item ? 'Ubah Barang' : 'Tambah Barang';
    $('#f-id').value = item ? item.id : '';
    $('#f-gambar').value = item && item.gambar ? item.gambar : '';
    $('#f-gambar-file').value = '';
    $('#upload-status').textContent = 'JPG/PNG/WEBP, maks 2MB';
    setPreview(item ? item.gambar : null);
    $('#f-kode').value = item ? item.kode_barang : '';
    $('#f-kategori').value = item ? (item.kategori_id || '') : '';
    $('#f-nama').value = item ? item.nama_barang : '';
    $('#f-stok').value = item ? item.stok : 0;
    $('#f-satuan').value = item ? item.satuan : 'pcs';
    $('#f-harga-beli').value = item ? item.harga_beli : 0;
    $('#f-harga-jual').value = item ? item.harga_jual : 0;
    $('#f-minstok').value = item ? item.stok_minimum : 5;
    $('#f-deskripsi').value = item ? (item.deskripsi || '') : '';
    $('#overlay').style.display = 'flex';
    setTimeout(() => $('#f-kode').focus(), 30);
  }

  function closeModal() {
    $('#overlay').style.display = 'none';
    editingId = null;
    $('#item-form').reset();
  }

  async function handleSubmit(e) {
    e.preventDefault();
    const payload = {
      aksi: 'simpan',
      id: $('#f-id').value || null,
      kode_barang: $('#f-kode').value.trim(),
      kategori_id: $('#f-kategori').value,
      nama_barang: $('#f-nama').value.trim(),
      stok: $('#f-stok').value,
      satuan: $('#f-satuan').value.trim(),
      harga_beli: $('#f-harga-beli').value,
      harga_jual: $('#f-harga-jual').value,
      stok_minimum: $('#f-minstok').value,
      deskripsi: $('#f-deskripsi').value.trim(),
      gambar: $('#f-gambar').value,
    };

    const res = await fetch(API_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const json = await res.json();

    if (json.success) {
      showToast(json.message);
      closeModal();
      fetchBarang();
    } else {
      showToast(json.message || 'Gagal menyimpan barang.');
    }
  }

  async function deleteBarang(id, nama) {
    if (!confirm(`Hapus "${nama}" dari data barang?`)) return;
    const res = await fetch(API_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ aksi: 'hapus', id }),
    });
    const json = await res.json();
    showToast(json.message || (json.success ? 'Barang dihapus.' : 'Gagal menghapus barang.'));
    if (json.success) fetchBarang();
  }

  // Event bindings
  $('#btn-add').addEventListener('click', () => openModal(null));
  const btnAddEmpty = $('#btn-add-empty');
  if (btnAddEmpty) btnAddEmpty.addEventListener('click', () => openModal(null));
  $('#btn-cancel').addEventListener('click', closeModal);
  $('#overlay').addEventListener('click', (e) => { if (e.target.id === 'overlay') closeModal(); });
  $('#item-form').addEventListener('submit', handleSubmit);

  $('#search-input').addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(fetchBarang, 300);
  });
  $('#filter-kategori').addEventListener('change', fetchBarang);
  $('#filter-status').addEventListener('change', fetchBarang);

  document.body.addEventListener('click', (e) => {
    const editBtn = e.target.closest('.edit-btn');
    const delBtn = e.target.closest('.delete-btn');
    if (editBtn) {
      const row = editBtn.closest('tr');
      fetch(`${API_URL}?search=&kategori=&status=`)
        .then(r => r.json())
        .then(json => {
          const item = json.data.find(i => String(i.id) === editBtn.dataset.id);
          if (item) openModal(item);
        });
    }
    if (delBtn) {
      const row = delBtn.closest('tr');
      const nama = row.querySelector('.item-name').textContent;
      deleteBarang(delBtn.dataset.id, nama);
    }
  });

  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });

  fetchBarang();
})();
