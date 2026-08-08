<?php
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesi login berakhir.']);
    exit;
}

$data = $pdo->query('SELECT * FROM kategori ORDER BY nama_kategori')->fetchAll();
echo json_encode(['success' => true, 'data' => $data]);
