<?php
session_start();
require_once 'config/database.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$rows = $pdo->query('
    SELECT b.kode_barang, b.nama_barang, k.nama_kategori, b.stok, b.satuan, b.harga_beli, b.harga_jual, b.stok_minimum, b.status
    FROM barang b
    LEFT JOIN kategori k ON k.id = b.kategori_id
    ORDER BY b.nama_barang
')->fetchAll();

$filename = 'data_barang_' . date('Y-m-d') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"$filename\"");

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($out, ['Kode Barang', 'Nama Barang', 'Kategori', 'Stok', 'Satuan', 'Harga Beli', 'Harga Jual', 'Stok Minimum', 'Status']);

foreach ($rows as $r) {
    fputcsv($out, [
        $r['kode_barang'],
        $r['nama_barang'],
        $r['nama_kategori'] ?? '-',
        $r['stok'],
        $r['satuan'],
        number_format($r['harga_beli'], 0, '', ''),
        number_format($r['harga_jual'], 0, '', ''),
        $r['stok_minimum'],
        $r['status'],
    ]);
}

fclose($out);
exit;
