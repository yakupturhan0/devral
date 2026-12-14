<?php
/**
 * PDO veritabanı bağlantısı (tekil örnek).
 * ERRMODE_EXCEPTION + gerçek prepared statement (EMULATE_PREPARES = false).
 */
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                // MySQL saatini PHP ile aynı yap (Türkiye, UTC+3) - 'x dk önce' hesapları doğru çıksın
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+03:00'",
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            error_log('DB bağlantı hatası: ' . $e->getMessage());
            exit('Veritabanına bağlanılamadı. config/config.php içindeki ayarları kontrol edin.');
        }
    }
    return $pdo;
}
