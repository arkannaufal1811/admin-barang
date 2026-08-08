<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$pageTitle = 'Dashboard';

$totalBarang = $pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn();
$totalKategori = $pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn();
$nilaiPersediaan = $pdo->query('SELECT COALESCE(SUM(stok * harga_beli),0) FROM barang')->fetchColumn();
$stokMenipis = $pdo->query('SELECT COUNT(*) FROM barang WHERE stok > 0 AND stok <= stok_minimum')->fetchColumn();
$stokHabis = $pdo->query('SELECT COUNT(*) FROM barang WHERE stok <= 0')->fetchColumn();

$omzetHariIni = $pdo->query("SELECT COALESCE(SUM(total_bayar),0) FROM penjualan WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$transaksiHariIni = $pdo->query("SELECT COUNT(*) FROM penjualan WHERE DATE(created_at) = CURDATE()")->fetchColumn();

$perluPerhatian = $pdo->query('
    SELECT b.*, k.nama_kategori
    FROM barang b
    LEFT JOIN kategori k ON k.id = b.kategori_id
    WHERE b.stok <= b.stok_minimum
    ORDER BY b.stok ASC
    LIMIT 8
')->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="topbar">
  <div>
    <h1 class="page-title">Dashboard</h1>
    <p class="page-sub">Ringkasan kondisi stok dan penjualan barang.</p>
  </div>
  <a href="produk.php" class="btn btn-primary">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
    Tambah Barang
  </a>
</div>

<div class="stats">
  <div class="ticket" style="--tag-color:var(--primary)">
    <div class="ticket-label">Total Barang</div>
    <div class="ticket-value"><?= (int)$totalBarang ?></div>
  </div>
  <div class="ticket" style="--tag-color:var(--primary)">
    <div class="ticket-label">Total Kategori</div>
    <div class="ticket-value"><?= (int)$totalKategori ?></div>
  </div>
  <div class="ticket" style="--tag-color:var(--primary)">
    <div class="ticket-label">Omzet Hari Ini</div>
    <div class="ticket-value" style="font-size:20px;">Rp<?= number_format($omzetHariIni, 0, ',', '.') ?></div>
  </div>
  <div class="ticket" style="--tag-color:var(--primary)">
    <div class="ticket-label">Transaksi Hari Ini</div>
    <div class="ticket-value"><?= (int)$transaksiHariIni ?></div>
  </div>
  <div class="ticket" style="--tag-color:var(--accent)">
    <div class="ticket-label">Nilai Persediaan</div>
    <div class="ticket-value" style="font-size:20px;">Rp<?= number_format($nilaiPersediaan, 0, ',', '.') ?></div>
  </div>
  <div class="ticket" style="--tag-color:var(--accent)">
    <div class="ticket-label">Stok Menipis</div>
    <div class="ticket-value"><?= (int)$stokMenipis ?></div>
  </div>
  <div class="ticket" style="--tag-color:var(--danger)">
    <div class="ticket-label">Stok Habis</div>
    <div class="ticket-value"><?= (int)$stokHabis ?></div>
  </div>
</div>

<div class="page-sub" style="margin-bottom:10px;font-weight:600;color:var(--ink);font-size:13.5px;">Barang perlu perhatian</div>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Barang</th><th>Kode</th><th>Kategori</th><th>Stok</th></tr>
    </thead>
    <tbody>
      <?php if (empty($perluPerhatian)): ?>
        <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px;">Semua stok dalam kondisi aman.</td></tr>
      <?php else: foreach ($perluPerhatian as $b):
          $status = $b['stok'] <= 0 ? 'out' : 'low';
          $dot = $status === 'out' ? 'dot-out' : 'dot-low';
          $label = $status === 'out' ? 'Habis' : 'Menipis';
      ?>
        <tr>
          <td><div class="item-name"><?= htmlspecialchars($b['nama_barang']) ?></div></td>
          <td><span class="item-code"><?= htmlspecialchars($b['kode_barang']) ?></span></td>
          <td><?= $b['nama_kategori'] ? '<span class="cat-pill">' . htmlspecialchars($b['nama_kategori']) . '</span>' : '—' ?></td>
          <td><span class="stock-badge"><span class="stock-dot <?= $dot ?>"></span><?= (int)$b['stok'] ?> <?= htmlspecialchars($b['satuan']) ?> <span style="color:var(--muted);font-weight:400;">· <?= $label ?></span></span></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php include 'includes/footer.php'; ?>
