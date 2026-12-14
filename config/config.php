<?php
/**
 * Devral - Genel ayarlar
 * Kendi ortamınıza göre DB_* değerlerini düzenleyin (XAMPP varsayılanı: root / boş şifre).
 */

define('DB_HOST', getenv('DEVRAL_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DEVRAL_DB_NAME') ?: 'devral');
define('DB_USER', getenv('DEVRAL_DB_USER') ?: 'root');
define('DB_PASS', getenv('DEVRAL_DB_PASS') !== false ? getenv('DEVRAL_DB_PASS') : '');

define('SITE_ADI', 'Devral');
define('SITE_SLOGAN', 'Kullanmadığını devret, ihtiyacını devral.');

// Proje kök dizini ve yükleme klasörü
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/uploads/ilanlar/');
define('UPLOAD_URL', 'uploads/ilanlar/');

define('MAX_FOTO', 6);                 // ilan başına foto sınırı
define('MAX_FOTO_BOYUT', 3 * 1024 * 1024); // 3 MB
define('SAYFA_BASINA_ILAN', 12);

date_default_timezone_set('Europe/Istanbul');
