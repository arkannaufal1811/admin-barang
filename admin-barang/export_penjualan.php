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
    SELECT p.kode_transaksi, p.created_at, a.nama_lengkap AS nama_kasir, p.nama_pembeli, p.total_item, p.total_bayar
    FROM penjualan p
    LEFT JOIN admin a ON a.id = p.admin_id
    WHERE DATE(p.created_at) BETWEEN ? AND ?
    ORDER BY p.created_at ASC
');
$stmt->execute([$dariTanggal, $sampaiTanggal]);
$rows = $stmt->fetchAll();

$filename = "laporan_penjualan_{$dariTanggal}_sd_{$sampaiTanggal}.csv";

header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"$filename\"");

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM supaya Excel baca UTF-8 dengan benar

fputcsv($out, ['Kode Transaksi', 'Tanggal', 'Kasir', 'Pembeli', 'Jumlah Item', 'Total Bayar (Rp)']);

foreach ($rows as $r) {
    fputcsv($out, [
        $r['kode_transaksi'],
        date('Y-m-d H:i', strtotime($r['created_at'])),
        $r['nama_kasir'] ?? '-',
        $r['nama_pembeli'] ?: 'Umum',
        $r['total_item'],
        number_format($r['total_bayar'], 0, '', ''),
    ]);
}

$totalOmzet = array_sum(array_column($rows, 'total_bayar'));
fputcsv($out, []);
fputcsv($out, ['', '', '', '', 'TOTAL OMZET', number_format($totalOmzet, 0, '', '')]);

fclose($out);
exit;
