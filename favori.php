<?php
/** Favori ekle / çıkar (toggle) */
require_once __DIR__ . '/includes/functions.php';
giris_gerekli();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    yonlendir(url('favoriler.php'));
}
csrf_dogrula();

$ilan_id = (int)($_POST['ilan_id'] ?? 0);
$uid = kullanici_id();

$st = db()->prepare('SELECT kullanici_id FROM ilanlar WHERE id = :id');
$st->execute([':id' => $ilan_id]);
$sahip = $st->fetchColumn();

if ($sahip === false || (int)$sahip === $uid) {
    flash('hata', 'Bu ilan favorilere eklenemez.');
    yonlendir(url('index.php'));
}

$st = db()->prepare('DELETE FROM favoriler WHERE kullanici_id = :u AND ilan_id = :i');
$st->execute([':u' => $uid, ':i' => $ilan_id]);
if ($st->rowCount() === 0) {
    db()->prepare('INSERT INTO favoriler (kullanici_id, ilan_id) VALUES (:u, :i)')->execute([':u' => $uid, ':i' => $ilan_id]);
    flash('basari', 'Favorilere eklendi.');
} else {
    flash('bilgi', 'Favorilerden çıkarıldı.');
}

yonlendir(guvenli_donus($_POST['donus'] ?? null, url('ilan.php?id=' . $ilan_id)));
