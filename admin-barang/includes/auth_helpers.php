<?php
/**
 * Fungsi bantuan yang dipakai bersama oleh halaman admin (includes/auth.php)
 * maupun endpoint API (api/*.php). Dipisah agar tidak terjadi
 * "cannot redeclare function" saat kedua sisi meng-include-nya.
 */

if (!function_exists('isSuperAdmin')) {
    /** Cek apakah admin yang login adalah super_admin */
    function isSuperAdmin(): bool
    {
        return ($_SESSION['admin_level'] ?? '') === 'super_admin';
    }
}

if (!function_exists('catatLog')) {
    /** Catat aktivitas admin ke tabel log_aktivitas */
    function catatLog(PDO $pdo, string $aktivitas): void
    {
        $stmt = $pdo->prepare('INSERT INTO log_aktivitas (admin_id, aktivitas) VALUES (?, ?)');
        $stmt->execute([$_SESSION['admin_id'] ?? null, $aktivitas]);
    }
}
