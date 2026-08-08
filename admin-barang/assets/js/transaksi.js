/**
 * Menangani halaman transaksi.php:
 * - Memuat daftar barang (yang stoknya > 0) sebagai pilihan
 * - Menambah ke keranjang, mengubah qty, menghapus item
 * - Checkout -> kirim ke api/transaksi.php
 */
(function () {
  const $ = (sel) => document.querySelector(sel);
  let produkList = [];
  let cart = {}; // { barangId: { id, nama, harga, stok, qty } }

  async function loadProduk() {
    const grid = $('#pos-product-grid');
    try {
      const res = await fetch('api/produk.php?search=&kategori=&status=');
      const json = await res.json();
      if (!json.success) {
        if (res.status === 401) { window.location.href = 'login.php'; return; }
        grid.innerHTML = '<p style="color:var(--danger);font-size:13px;">Gagal memuat barang.</p>';
        return;
      }
      produkList = json.data.filter(p => Number(p.stok) > 0);
      renderGrid(produkList);
    } catch (e) {
      grid.innerHTML = '<p style="color:var(--danger);font-size:13px;">Tidak dapat terhubung ke server.</p>';
    }
  }

  function renderGrid(list) {
    const grid = $('#pos-product-grid');
    if (list.length === 0) {
      grid.innerHTML = '<p style="color:var(--muted);font-size:13px;">Tidak ada barang dengan stok tersedia.</p>';
      return;
    }
    grid.innerHTML = list.map(p => `
      <button type="button" class="pos-card" data-id="${p.id}">
        <div class="pos-card-thumb">
          ${p.gambar ? `<img src="uploads/barang/${encodeURIComponent(p.gambar)}" alt="">` : `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>`}
        </div>
        <div class="pos-card-name">${escapeHtml(p.nama_barang)}</div>
        <div class="pos-card-price">${rupiah(p.harga_jual)}</div>
        <div class="pos-card-stock">Stok: ${p.stok} ${escapeHtml(p.satuan || '')}</div>
      </button>
    `).join('');
  }

  function addToCart(id) {
    const p = produkList.find(x => String(x.id) === String(id));
    if (!p) return;
    if (!cart[id]) {
      cart[id] = { id: p.id, nama: p.nama_barang, harga: Number(p.harga_jual), stokMax: Number(p.stok), qty: 0 };
    }
    if (cart[id].qty >= cart[id].stokMax) {
      showToast('Jumlah melebihi stok yang tersedia.');
      return;
    }
    cart[id].qty += 1;
    renderCart();
  }

  function changeQty(id, delta) {
    const item = cart[id];
    if (!item) return;
    const newQty = item.qty + delta;
    if (newQty <= 0) { delete cart[id]; }
    else if (newQty > item.stokMax) { showToast('Jumlah melebihi stok yang tersedia.'); return; }
    else { item.qty = newQty; }
    renderCart();
  }

  function removeFromCart(id) {
    delete cart[id];
    renderCart();
  }

  function renderCart() {
    const body = $('#cart-body');
    const ids = Object.keys(cart);

    if (ids.length === 0) {
      body.innerHTML = '<tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px;">Keranjang masih kosong.</td></tr>';
      $('#total-item').textContent = '0';
      $('#total-bayar').textContent = 'Rp0';
      $('#btn-checkout').disabled = true;
      return;
    }

    let totalItem = 0, totalBayar = 0;
    body.innerHTML = ids.map(id => {
      const item = cart[id];
      const subtotal = item.harga * item.qty;
      totalItem += item.qty;
      totalBayar += subtotal;
      return `
        <tr>
          <td><div class="item-name">${escapeHtml(item.nama)}</div><div style="font-size:11.5px;color:var(--muted);">${rupiah(item.harga)}/unit</div></td>
          <td>
            <div class="qty-control">
              <button type="button" class="icon-btn qty-minus" data-id="${id}">−</button>
              <span>${item.qty}</span>
              <button type="button" class="icon-btn qty-plus" data-id="${id}">+</button>
            </div>
          </td>
          <td>${rupiah(subtotal)}</td>
          <td><button type="button" class="icon-btn remove-item" data-id="${id}" title="Hapus">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 012-2h4a2 2 0 012 2v2m3 0-1 14a2 2 0 01-2 2H7a2 2 0 01-2-2L4 6"/></svg>
          </button></td>
        </tr>`;
    }).join('');

    $('#total-item').textContent = totalItem;
    $('#total-bayar').textContent = rupiah(totalBayar);
    $('#btn-checkout').disabled = false;
  }

  async function checkout() {
    const items = Object.values(cart).map(i => ({ id: i.id, qty: i.qty }));
    if (items.length === 0) return;

    const btn = $('#btn-checkout');
    btn.disabled = true;
    btn.textContent = 'Memproses...';

    try {
      const res = await fetch('api/transaksi.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          aksi: 'simpan',
          nama_pembeli: $('#nama-pembeli').value.trim(),
          items,
        }),
      });
      const json = await res.json();
      if (json.success) {
        showToast(`Transaksi ${json.kode_transaksi} berhasil disimpan.`);
        cart = {};
        renderCart();
        $('#nama-pembeli').value = '';
        loadProduk();
      } else {
        showToast(json.message || 'Transaksi gagal disimpan.');
      }
    } catch (e) {
      showToast('Tidak dapat terhubung ke server.');
    } finally {
      btn.textContent = 'Selesaikan Transaksi';
      btn.disabled = Object.keys(cart).length === 0;
    }
  }

  $('#pos-search').addEventListener('input', (e) => {
    const q = e.target.value.trim().toLowerCase();
    renderGrid(produkList.filter(p => p.nama_barang.toLowerCase().includes(q) || p.kode_barang.toLowerCase().includes(q)));
  });

  $('#pos-product-grid').addEventListener('click', (e) => {
    const card = e.target.closest('.pos-card');
    if (card) addToCart(card.dataset.id);
  });

  $('#cart-body').addEventListener('click', (e) => {
    const plus = e.target.closest('.qty-plus');
    const minus = e.target.closest('.qty-minus');
    const remove = e.target.closest('.remove-item');
    if (plus) changeQty(plus.dataset.id, 1);
    if (minus) changeQty(minus.dataset.id, -1);
    if (remove) removeFromCart(remove.dataset.id);
  });

  $('#btn-checkout').addEventListener('click', checkout);

  loadProduk();
})();
