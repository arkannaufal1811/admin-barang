<?php
/**
 * Endpoint upload gambar produk.
 * Menerima file lewat form-data (field "gambar"), menyimpan ke
 * /uploads/barang/, dan mengembalikan nama file yang tersimpan.
 */

session_start();
header('Content-Type: application/json');

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi login berakhir.']);
    exit;
}

if (empty($_FILES['gambar']) || $_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'File gambar tidak ditemukan atau gagal diunggah.']);
    exit;
}

$file = $_FILES['gambar'];
$allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$maxSize = 2 * 1024 * 1024; // 2 MB

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!isset($allowedTypes[$mime])) {
    echo json_encode(['success' => false, 'message' => 'Format gambar harus JPG, PNG, atau WEBP.']);
    exit;
}
if ($file['size'] > $maxSize) {
    echo json_encode(['success' => false, 'message' => 'Ukuran gambar maksimal 2MB.']);
    exit;
}

$ext = $allowedTypes[$mime];
$namaFile = 'brg_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$targetDir = __DIR__ . '/../uploads/barang/';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

if (move_uploaded_file($file['tmp_name'], $targetDir . $namaFile)) {
    echo json_encode(['success' => true, 'filename' => $namaFile]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file ke server.']);
}
