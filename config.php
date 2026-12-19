<?php
// Konfigurasi koneksi database RESTOVIA
$host = 'sql313.infinityfree.com';
$dbname = 'if0_43734499_restovia_db';
$username = 'if0_43734499';
$password = 'moel12345';
try {
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan database restovia_db sudah diimpor melalui phpMyAdmin.');
}
