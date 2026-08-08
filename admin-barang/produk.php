<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$pageTitle = 'Data Barang';
$kategoriList = $pdo->query('SELECT * FROM kategori ORDER BY nama_kategori')->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="topbar">
  <div>
    <h1 class="page-title">Data Barang</h1>
    <p class="page-sub">Kelola seluruh barang yang dijual.</p>
  </div>
  <div style="display:flex;gap:8px;">
    <a class="btn btn-ghost" href="export_barang.php" target="_blank">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg>
      Export Excel
    </a>
    <button class="btn btn-primary" id="btn-add">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
      Tambah Barang
    </button>
  </div>
</div>

<div class="toolbar">
  <div class="search-wrap">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
    <input type="text" id="search-input" placeholder="Cari nama atau kode barang...">
  </div>
  <select id="filter-kategori">
    <option value="">Semua kategori</option>
    <?php foreach ($kategoriList as $k): ?>
      <option value="<?= (int)$k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
    <?php endforeach; ?>
  </select>
  <select id="filter-status">
    <option value="">Semua status stok</option>
    <option value="ok">Stok aman</option>
    <option value="low">Stok menipis</option>
    <option value="out">Stok habis</option>
  </select>
</div>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th></th><th>Barang</th><th>Kode</th><th>Kategori</th><th>Stok</th><th>Harga Jual</th><th style="text-align:right;">Aksi</th>
      </tr>
    </thead>
    <tbody id="barang-body">
      <tr><td colspan="6" style="text-align:center;padding:24px;color:var(--muted);">Memuat data...</td></tr>
    </tbody>
  </table>
  <div class="empty-state" id="empty-state" style="display:none;">
    <p>Belum ada barang yang cocok.</p>
    <button class="btn btn-primary btn-sm" id="btn-add-empty">Tambah Barang</button>
  </div>
</div>

<!-- MODAL FORM BARANG -->
<div class="overlay" id="overlay" style="display:none;">
  <div class="modal">
    <h2 id="modal-title">Tambah Barang</h2>
    <form id="item-form">
      <input type="hidden" id="f-id">
      <input type="hidden" id="f-gambar">
      <div class="field">
        <label for="f-gambar-file">Foto barang (opsional)</label>
        <div class="image-upload-row">
          <div class="image-preview" id="image-preview">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
          </div>
          <div>
            <input type="file" id="f-gambar-file" accept="image/jpeg,image/png,image/webp">
            <div class="hint" id="upload-status">JPG/PNG/WEBP, maks 2MB</div>
          </div>
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="f-kode">Kode barang</label>
          <input type="text" id="f-kode" required placeholder="Contoh: BRG-001">
        </div>
        <div class="field">
          <label for="f-kategori">Kategori</label>
          <select id="f-kategori">
            <option value="">— Tanpa kategori —</option>
            <?php foreach ($kategoriList as $k): ?>
              <option value="<?= (int)$k['id'] ?>"><?= htmlspecialchars($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="field">
        <label for="f-nama">Nama barang</label>
        <input type="text" id="f-nama" required placeholder="Contoh: Kabel HDMI 2m">
      </div>
      <div class="field-row">
        <div class="field">
          <label for="f-stok">Stok</label>
          <input type="number" id="f-stok" min="0" required value="0">
        </div>
        <div class="field">
          <label for="f-satuan">Satuan</label>
          <input type="text" id="f-satuan" value="pcs">
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="f-harga-beli">Harga beli (Rp)</label>
          <input type="number" id="f-harga-beli" min="0" value="0">
        </div>
        <div class="field">
          <label for="f-harga-jual">Harga jual (Rp)</label>
          <input type="number" id="f-harga-jual" min="0" value="0">
        </div>
      </div>
      <div class="field">
        <label for="f-minstok">Batas stok menipis</label>
        <input type="number" id="f-minstok" min="0" value="5">
      </div>
      <div class="field">
        <label for="f-deskripsi">Deskripsi (opsional)</label>
        <textarea id="f-deskripsi" rows="2"></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn btn-ghost" id="btn-cancel">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Barang</button>
      </div>
    </form>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
<script src="assets/js/produk.js"></script>
