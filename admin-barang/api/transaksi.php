<?php
/**
 * API transaksi penjualan.
 * POST { aksi: 'simpan', nama_pembeli, items: [{id, qty}] }
 * -> membuat 1 baris di `penjualan`, banyak baris di `detail_penjualan`,
 *    dan mengurangi stok barang terkait. Semua dibungkus transaction DB
 *    supaya konsisten (kalau ada kegagalan, semua dibatalkan).
 */

session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi login berakhir.']);
    exit;
}

require_once '../includes/auth_helpers.php';

$input = json_decode(file_get_contents('php://input'), true);
$aksi = $input['aksi'] ?? '';

if ($aksi !== 'simpan') {
    echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenali.']);
    exit;
}

$items = $input['items'] ?? [];
$namaPembeli = trim($input['nama_pembeli'] ?? '') ?: null;

if (empty($items)) {
    echo json_encode(['success' => false, 'message' => 'Keranjang masih kosong.']);
    exit;
}

try {
    $pdo->beginTransaction();

    $totalBayar = 0;
    $totalItem = 0;
    $detailRows = [];

    foreach ($items as $it) {
        $barangId = (int)($it['id'] ?? 0);
        $qty = (int)($it['qty'] ?? 0);

        if ($qty <= 0) continue;

        $stmt = $pdo->prepare('SELECT * FROM barang WHERE id = ? FOR UPDATE');
        $stmt->execute([$barangId]);
        $barang = $stmt->fetch();

        if (!$barang) {
            throw new Exception("Barang tidak ditemukan (ID: $barangId).");
        }
        if ($barang['stok'] < $qty) {
            throw new Exception("Stok \"{$barang['nama_barang']}\" tidak cukup (tersisa {$barang['stok']}).");
        }

        $subtotal = $barang['harga_jual'] * $qty;
        $totalBayar += $subtotal;
        $totalItem += $qty;

        $detailRows[] = [
            'barang_id'    => $barang['id'],
            'nama_barang'  => $barang['nama_barang'],
            'harga_satuan' => $barang['harga_jual'],
            'qty'          => $qty,
            'subtotal'     => $subtotal,
        ];

        // Kurangi stok
        $upd = $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id = ?');
        $upd->execute([$qty, $barang['id']]);
    }

    if (empty($detailRows)) {
        throw new Exception('Tidak ada barang valid dalam keranjang.');
    }

    $kodeTransaksi = 'TRX-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    $stmtPenjualan = $pdo->prepare('
        INSERT INTO penjualan (kode_transaksi, admin_id, nama_pembeli, total_item, total_bayar)
        VALUES (?, ?, ?, ?, ?)
    ');
    $stmtPenjualan->execute([$kodeTransaksi, $_SESSION['admin_id'], $namaPembeli, $totalItem, $totalBayar]);
    $penjualanId = $pdo->lastInsertId();

    $stmtDetail = $pdo->prepare('
        INSERT INTO detail_penjualan (penjualan_id, barang_id, nama_barang, harga_satuan, qty, subtotal)
        VALUES (?, ?, ?, ?, ?, ?)
    ');
    foreach ($detailRows as $d) {
        $stmtDetail->execute([$penjualanId, $d['barang_id'], $d['nama_barang'], $d['harga_satuan'], $d['qty'], $d['subtotal']]);
    }

    catatLog($pdo, "Transaksi penjualan $kodeTransaksi (Rp" . number_format($totalBayar, 0, ',', '.') . ")");

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Transaksi berhasil disimpan.',
        'kode_transaksi' => $kodeTransaksi,
        'total_bayar' => $totalBayar,
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
