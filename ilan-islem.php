<?php
/**
 * İlan üzerinde POST ile yapılan işlemler: sil (DELETE), satıldı / yayında / pasif durum değişikliği.
 * Silme işlemi GET ile değil, CSRF token'lı POST ile yapılır.
 */
require_once __DIR__ . '/includes/functions.php';
giris_gerekli();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Yalnızca POST.');
}
csrf_dogrula();

$id = (int)($_POST['id'] ?? 0);
$islem = (string)($_POST['islem'] ?? '');

$st = db()->prepare('SELECT id, kullanici_id FROM ilanlar WHERE id = :id');
$st->execute([':id' => $id]);
$ilan = $st->fetch();

if (!$ilan || ((int)$ilan['kullanici_id'] !== kullanici_id() && !admin_mi())) {
    flash('hata', 'Bu ilan üzerinde işlem yetkin yok.');
    yonlendir(url('ilanlarim.php'));
}

$donus = guvenli_donus($_POST['donus'] ?? null, url('ilanlarim.php'));

switch ($islem) {
    case 'sil':
        $st = db()->prepare('SELECT dosya FROM ilan_fotograflari WHERE ilan_id = :id');
        $st->execute([':id' => $id]);
        $dosyalar = $st->fetchAll(PDO::FETCH_COLUMN);

        // FK ON DELETE CASCADE: fotoğraf kayıtları, konuşmalar, mesajlar ve favoriler de silinir
        db()->prepare('DELETE FROM ilanlar WHERE id = :id')->execute([':id' => $id]);
        array_map('foto_dosyasini_sil', $dosyalar);
        flash('basari', 'İlan silindi.');
        // İlan sayfasından silindiyse oraya dönülemez
        if (str_contains($donus, 'ilan.php')) {
            $donus = url('ilanlarim.php');
        }
        break;

    case 'satildi':
    case 'yayinda':
    case 'pasif':
        db()->prepare('UPDATE ilanlar SET yayin_durumu = :d WHERE id = :id')->execute([':d' => $islem, ':id' => $id]);
        flash('basari', 'İlan durumu "' . yayin_etiketi($islem) . '" olarak güncellendi.');
        break;

    default:
        flash('hata', 'Geçersiz işlem.');
}

yonlendir($donus);
