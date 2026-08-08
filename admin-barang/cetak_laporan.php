<?php
session_start();
require_once 'config/database.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$dariTanggal = $_GET['dari'] ?? date('Y-m-01');
$sampaiTanggal = $_GET['sampai'] ?? date('Y-m-d');

$stmt = $pdo->prepare('
    SELECT p.*, a.nama_lengkap AS nama_kasir
    FROM penjualan p
    LEFT JOIN admin a ON a.id = p.admin_id
    WHERE DATE(p.created_at) BETWEEN ? AND ?
    ORDER BY p.created_at ASC
');
$stmt->execute([$dariTanggal, $sampaiTanggal]);
$transaksiList = $stmt->fetchAll();
$totalOmzet = array_sum(array_column($transaksiList, 'total_bayar'));
$totalItem = array_sum(array_column($transaksiList, 'total_item'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Penjualan <?= htmlspecialchars($dariTanggal) ?> s.d. <?= htmlspecialchars($sampaiTanggal) ?></title>
<style>
  * { box-sizing: border-box; }
  body { font-family: Arial, Helvetica, sans-serif; color: #1E2A28; padding: 30px; max-width: 900px; margin: 0 auto; }
  .head { display:flex; justify-content:space-between; align-items:flex-start; border-bottom: 2px solid #2F6F62; padding-bottom: 14px; margin-bottom: 18px; }
  .head h1 { font-size: 19px; margin: 0 0 4px; color:#234F45; }
  .head p { margin: 0; font-size: 12px; color: #666; }
  .brand { font-weight: bold; font-size: 15px; color:#2F6F62; }
  table { width: 100%; border-collapse: collapse; margin-top: 8px; }
  th, td { padding: 7px 8px; font-size: 12px; border-bottom: 1px solid #ddd; text-align: left; }
  th { background: #F0EDE4; text-transform: uppercase; font-size: 10.5px; letter-spacing: .03em; color: #555; }
  tfoot td { font-weight: bold; border-top: 2px solid #234F45; background: #F7F4EE; }
  .summary { display:flex; gap: 24px; margin: 14px 0 20px; }
  .summary div { font-size: 12px; }
  .summary strong { display:block; font-size: 16px; color:#234F45; }
  .print-btn { margin-bottom: 16px; }
  @media print {
    .print-btn { display: none; }
    body { padding: 0; }
  }
</style>
</head>
<body>

  <button class="print-btn" onclick="window.print()">🖨️ Cetak / Simpan sebagai PDF</button>

  <div class="head">
    <div>
      <div class="brand">Gudang — Laporan Penjualan</div>
      <p>Periode: <?= date('d M Y', strtotime($dariTanggal)) ?> — <?= date('d M Y', strtotime($sampaiTanggal)) ?></p>
    </div>
    <p>Dicetak: <?= date('d M Y, H:i') ?></p>
  </div>

  <div class="summary">
    <div>Total Omzet<strong>Rp<?= number_format($totalOmzet, 0, ',', '.') ?></strong></div>
    <div>Jumlah Transaksi<strong><?= count($transaksiList) ?></strong></div>
    <div>Barang Terjual<strong><?= (int)$totalItem ?> unit</strong></div>
  </div>

  <table>
    <thead>
      <tr><th>Kode Transaksi</th><th>Tanggal</th><th>Kasir</th><th>Pembeli</th><th>Item</th><th>Total</th></tr>
    </thead>
    <tbody>
      <?php if (empty($transaksiList)): ?>
        <tr><td colspan="6" style="text-align:center;color:#888;">Tidak ada transaksi pada periode ini.</td></tr>
      <?php else: foreach ($transaksiList as $t): ?>
        <tr>
          <td><?= htmlspecialchars($t['kode_transaksi']) ?></td>
          <td><?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></td>
          <td><?= htmlspecialchars($t['nama_kasir'] ?? '-') ?></td>
          <td><?= htmlspecialchars($t['nama_pembeli'] ?: 'Umum') ?></td>
          <td><?= (int)$t['total_item'] ?></td>
          <td>Rp<?= number_format($t['total_bayar'], 0, ',', '.') ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="5">TOTAL OMZET</td><td>Rp<?= number_format($totalOmzet, 0, ',', '.') ?></td></tr>
    </tfoot>
  </table>

</body>
</html>
