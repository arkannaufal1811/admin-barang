<?php
/**
 * API sederhana untuk operasi CRUD data barang.
 * Dipanggil lewat fetch() dari assets/js/produk.js
 * Semua respons dalam format JSON.
 */

session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi login berakhir, silakan masuk kembali.']);
    exit;
}

require_once '../includes/auth_helpers.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Ambil daftar barang (dengan filter opsional)
        $search   = $_GET['search'] ?? '';
        $kategori = $_GET['kategori'] ?? '';
        $status   = $_GET['status'] ?? '';

        $sql = 'SELECT b.*, k.nama_kategori
                FROM barang b
                LEFT JOIN kategori k ON k.id = b.kategori_id
                WHERE 1=1';
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (b.nama_barang LIKE ? OR b.kode_barang LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($kategori !== '') {
            $sql .= ' AND b.kategori_id = ?';
            $params[] = $kategori;
        }
        if ($status === 'out') {
            $sql .= ' AND b.stok <= 0';
        } elseif ($status === 'low') {
            $sql .= ' AND b.stok > 0 AND b.stok <= b.stok_minimum';
        } elseif ($status === 'ok') {
            $sql .= ' AND b.stok > b.stok_minimum';
        }

        $sql .= ' ORDER BY b.created_at DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        $aksi = $input['aksi'] ?? '';

        if ($aksi === 'simpan') {
            $id          = $input['id'] ?? null;
            $kode        = trim($input['kode_barang'] ?? '');
            $nama        = trim($input['nama_barang'] ?? '');
            $kategoriId  = $input['kategori_id'] !== '' ? (int)$input['kategori_id'] : null;
            $deskripsi   = trim($input['deskripsi'] ?? '');
            $hargaBeli   = (float)($input['harga_beli'] ?? 0);
            $hargaJual   = (float)($input['harga_jual'] ?? 0);
            $stok        = (int)($input['stok'] ?? 0);
            $satuan      = trim($input['satuan'] ?? 'pcs');
            $stokMinimum = (int)($input['stok_minimum'] ?? 5);
            $gambar      = isset($input['gambar']) ? trim($input['gambar']) : null;

            if ($kode === '' || $nama === '') {
                echo json_encode(['success' => false, 'message' => 'Kode dan nama barang wajib diisi.']);
                exit;
            }

            if ($id) {
                if ($gambar !== null && $gambar !== '') {
                    $stmt = $pdo->prepare('
                        UPDATE barang SET kode_barang=?, nama_barang=?, kategori_id=?, deskripsi=?,
                            harga_beli=?, harga_jual=?, stok=?, satuan=?, stok_minimum=?, gambar=?
                        WHERE id=?
                    ');
                    $stmt->execute([$kode, $nama, $kategoriId, $deskripsi, $hargaBeli, $hargaJual, $stok, $satuan, $stokMinimum, $gambar, $id]);
                } else {
                    $stmt = $pdo->prepare('
                        UPDATE barang SET kode_barang=?, nama_barang=?, kategori_id=?, deskripsi=?,
                            harga_beli=?, harga_jual=?, stok=?, satuan=?, stok_minimum=?
                        WHERE id=?
                    ');
                    $stmt->execute([$kode, $nama, $kategoriId, $deskripsi, $hargaBeli, $hargaJual, $stok, $satuan, $stokMinimum, $id]);
                }
                catatLog($pdo, 'Mengubah barang: ' . $nama);
                echo json_encode(['success' => true, 'message' => 'Barang berhasil diperbarui.']);
            } else {
                $stmt = $pdo->prepare('
                    INSERT INTO barang (kode_barang, nama_barang, kategori_id, deskripsi, harga_beli, harga_jual, stok, satuan, stok_minimum, gambar, dibuat_oleh)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $stmt->execute([$kode, $nama, $kategoriId, $deskripsi, $hargaBeli, $hargaJual, $stok, $satuan, $stokMinimum, $gambar, $_SESSION['admin_id']]);
                catatLog($pdo, 'Menambah barang: ' . $nama);
                echo json_encode(['success' => true, 'message' => 'Barang berhasil ditambahkan.']);
            }
            exit;
        }

        if ($aksi === 'hapus') {
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM barang WHERE id = ?');
            $stmt->execute([$id]);
            catatLog($pdo, 'Menghapus barang #' . $id);
            echo json_encode(['success' => true, 'message' => 'Barang berhasil dihapus.']);
            exit;
        }

        echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenali.']);
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']);

} catch (PDOException $e) {
    http_response_code(500);
    // Kode barang duplikat akan memicu error unique constraint (1062)
    if ($e->getCode() === '23000') {
        echo json_encode(['success' => false, 'message' => 'Kode barang sudah digunakan, gunakan kode lain.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server.']);
    }
}
