<?php
/**
 * Guard sesi login. Sertakan (require) file ini di halaman
 * mana pun yang hanya boleh diakses oleh admin yang sudah login.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/auth_helpers.php';
