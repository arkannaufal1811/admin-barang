<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$pageTitle = 'Laporan Penjualan';

$dariTanggal = $_GET['dari'] ?? date('Y-m-01');
$sampaiTanggal = $_GET['sampai'] ?? date('Y-m-d');

$stmt = $pdo->prepare('
    SELECT p.*, a.nama_lengkap AS nama_kasir
    FROM penjualan p
    LEFT JOIN admin a ON a.id = p.admin_id
    WHERE DATE(p.created_at) BETWEEN ? AND ?
    ORDER BY p.created_at DESC
');
$stmt->execute([$dariTanggal, $sampaiTanggal]);
$transaksiList = $stmt->fetchAll();

$totalOmzet = array_sum(array_column($transaksiList, 'total_bayar'));
$totalTransaksi = count($transaksiList);
$totalItemTerjual = array_sum(array_column($transaksiList, 'total_item'));

// Barang terlaris pada rentang tanggal ini
$stmtTerlaris = $pdo->prepare('
    SELECT dp.nama_barang, SUM(dp.qty) AS total_qty, SUM(dp.subtotal) AS total_omzet
    FROM detail_penjualan dp
    JOIN penjualan p ON p.id = dp.penjualan_id
    WHERE DATE(p.created_at) BETWEEN ? AND ?
    GROUP BY dp.nama_barang
    ORDER BY total_qty DESC
    LIMIT 5
');
$stmtTerlaris->execute([$dariTanggal, $sampaiTanggal]);
$barangTerlaris = $stmtTerlaris->fetchAll();

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="topbar">
  <div>
    <h1 class="page-title">Laporan Penjualan</h1>
    <p class="page-sub">Ringkasan transaksi pada rentang tanggal terpilih.</p>
  </div>
  <div style="display:flex;gap:8px;">
    <a class="btn btn-ghost" target="_blank"
       href="export_penjualan.php?dari=<?= urlencode($dariTanggal) ?>&sampai=<?= urlencode($sampaiTanggal) ?>">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v12m0 0l-4-4m4 4l4-4M4 21h16"/></svg>
      Export Excel (CSV)
    </a>
    <a class="btn btn-ghost" target="_blank"
       href="cetak_laporan.php?dari=<?= urlencode($dariTanggal) ?>&sampai=<?= urlencode($sampaiTanggal) ?>">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z"/></svg>
      Cetak / Simpan PDF
    </a>
  </div>
</div>

<form method="GET" class="toolbar">
  <div class="field" style="margin:0;">
    <label for="dari" style="font-size:11.5px;">Dari tanggal</label>
    <input type="date" id="dari" name="dari" value="<?= htmlspecialchars($dariTanggal) ?>">
  </div>
  <div class="field" style="margin:0;">
    <label for="sampai" style="font-size:11.5px;">Sampai tanggal</label>
    <input type="date" id="sampai" name="sampai" value="<?= htmlspecialchars($sampaiTanggal) ?>">
  </div>
  <button type="submit" class="btn btn-primary" style="align-self:flex-end;">Tampilkan</button>
</form>

<div class="stats">
  <div class="ticket" style="--tag-color:var(--primary)">
    <div class="ticket-label">Total Omzet</div>
    <div class="ticket-value" style="font-size:20px;">Rp<?= number_format($totalOmzet, 0, ',', '.') ?></div>
  </div>
  <div class="ticket" style="--tag-color:var(--primary)">
    <div class="ticket-label">Jumlah Transaksi</div>
    <div class="ticket-value"><?= (int)$totalTransaksi ?></div>
  </div>
  <div class="ticket" style="--tag-color:var(--accent)">
    <div class="ticket-label">Barang Terjual</div>
    <div class="ticket-value"><?= (int)$totalItemTerjual ?></div>
  </div>
</div>

<?php if (!empty($barangTerlaris)): ?>
<div class="page-sub" style="margin-bottom:10px;font-weight:600;color:var(--ink);font-size:13.5px;">Barang terlaris pada periode ini</div>
<div class="table-wrap" style="margin-bottom:26px;">
  <table>
    <thead><tr><th>Barang</th><th>Terjual</th><th>Omzet</th></tr></thead>
    <tbody>
      <?php foreach ($barangTerlaris as $b): ?>
        <tr>
          <td class="item-name"><?= htmlspecialchars($b['nama_barang']) ?></td>
          <td><?= (int)$b['total_qty'] ?> unit</td>
          <td>Rp<?= number_format($b['total_omzet'], 0, ',', '.') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<div class="page-sub" style="margin-bottom:10px;font-weight:600;color:var(--ink);font-size:13.5px;">Daftar transaksi</div>
<div class="table-wrap">
  <table>
    <thead>
      <tr><th>Kode Transaksi</th><th>Tanggal</th><th>Kasir</th><th>Pembeli</th><th>Item</th><th>Total</th></tr>
    </thead>
    <tbody>
      <?php if (empty($transaksiList)): ?>
        <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:24px;">Belum ada transaksi pada rentang tanggal ini.</td></tr>
      <?php else: foreach ($transaksiList as $t): ?>
        <tr>
          <td><span class="item-code"><?= htmlspecialchars($t['kode_transaksi']) ?></span></td>
          <td><?= date('d M Y, H:i', strtotime($t['created_at'])) ?></td>
          <td><?= htmlspecialchars($t['nama_kasir'] ?? '—') ?></td>
          <td><?= htmlspecialchars($t['nama_pembeli'] ?: 'Umum') ?></td>
          <td><?= (int)$t['total_item'] ?></td>
          <td class="item-name">Rp<?= number_format($t['total_bayar'], 0, ',', '.') ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php include 'includes/footer.php'; ?>
