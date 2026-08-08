<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$pageTitle = 'Transaksi Penjualan';

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="topbar">
  <div>
    <h1 class="page-title">Transaksi Penjualan</h1>
    <p class="page-sub">Catat penjualan barang — stok akan otomatis berkurang.</p>
  </div>
</div>

<div class="pos-layout">
  <div class="pos-left">
    <div class="search-wrap" style="margin-bottom:14px;">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
      <input type="text" id="pos-search" placeholder="Cari barang untuk ditambahkan...">
    </div>
    <div class="pos-product-grid" id="pos-product-grid">
      <p style="color:var(--muted);font-size:13px;">Memuat barang...</p>
    </div>
  </div>

  <div class="pos-right">
    <div class="table-wrap" style="margin-bottom:14px;">
      <table>
        <thead><tr><th>Barang</th><th>Qty</th><th>Subtotal</th><th></th></tr></thead>
        <tbody id="cart-body">
          <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:20px;">Keranjang masih kosong.</td></tr>
        </tbody>
      </table>
    </div>

    <div class="field">
      <label for="nama-pembeli">Nama pembeli (opsional)</label>
      <input type="text" id="nama-pembeli" placeholder="Contoh: Pelanggan umum">
    </div>

    <div class="pos-total-row">
      <span>Total item</span>
      <strong id="total-item">0</strong>
    </div>
    <div class="pos-total-row pos-total-main">
      <span>Total bayar</span>
      <strong id="total-bayar">Rp0</strong>
    </div>

    <button class="btn btn-primary btn-block" id="btn-checkout" disabled>Selesaikan Transaksi</button>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
<script src="assets/js/transaksi.js"></script>
