
<?php
// ==========================================
// CONTOH KONFIGURASI DATABASE
// Salin file ini menjadi db.php
// Sesuaikan dengan konfigurasi MySQL lokal
// ==========================================

$host = 'localhost';
$port = 3306;
$dbname = 'monitoring_qiroati_tahfidz';
$username = 'root';
$password = 'GANTI_DENGAN_PASSWORD_MYSQL';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal. Periksa konfigurasi database.');
}
