<?php
/**
 * Mesaj gönderme.
 *  - ilan_id gelirse: alıcı satıcıya ilk mesajı yazar (konuşma yoksa açılır)
 *  - konusma_id gelirse: var olan konuşmaya cevap yazılır (yalnızca taraflar)
 */
require_once __DIR__ . '/includes/functions.php';
giris_gerekli();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    yonlendir(url('mesajlar.php'));
}
csrf_dogrula();

$uid = kullanici_id();
$icerik = metin('icerik', 1000);
$pdo = db();

$konusma_id = (int)($_POST['konusma_id'] ?? 0);
$geri = $konusma_id ? url('sohbet.php?id=' . $konusma_id) : url('ilan.php?id=' . (int)($_POST['ilan_id'] ?? 0));

if ($icerik === '') {
    flash('hata', 'Boş mesaj gönderilemez.');
    yonlendir($geri);
}

// Basit flood koruması: 3 saniyede en fazla bir mesaj
if (isset($_SESSION['son_mesaj']) && time() - $_SESSION['son_mesaj'] < 3) {
    flash('uyari', 'Biraz yavaş :) Birkaç saniye sonra tekrar dene.');
    yonlendir($geri);
}

if ($konusma_id) {
    $st = $pdo->prepare('SELECT * FROM konusmalar WHERE id = :id AND (alici_id = :u1 OR satici_id = :u2)');
    $st->execute([':id' => $konusma_id, ':u1' => $uid, ':u2' => $uid]);
    if (!$st->fetch()) {
        flash('hata', 'Konuşma bulunamadı.');
        yonlendir(url('mesajlar.php'));
    }
} else {
    $ilan_id = (int)($_POST['ilan_id'] ?? 0);
    $st = $pdo->prepare("SELECT id, kullanici_id FROM ilanlar WHERE id = :id AND yayin_durumu = 'yayinda'");
    $st->execute([':id' => $ilan_id]);
    $ilan = $st->fetch();

    if (!$ilan) {
        flash('hata', 'İlan bulunamadı veya artık yayında değil.');
        yonlendir(url('index.php'));
    }
    if ((int)$ilan['kullanici_id'] === $uid) {
        flash('hata', 'Kendi ilanına mesaj gönderemezsin.');
        yonlendir(url('ilan.php?id=' . $ilan_id));
    }

    // Aynı alıcı + ilan için tek konuşma (UNIQUE KEY ile de garanti altında)
    $pdo->prepare('INSERT IGNORE INTO konusmalar (ilan_id, alici_id, satici_id) VALUES (:i, :a, :s)')
        ->execute([':i' => $ilan_id, ':a' => $uid, ':s' => $ilan['kullanici_id']]);
    $st = $pdo->prepare('SELECT id FROM konusmalar WHERE ilan_id = :i AND alici_id = :a');
    $st->execute([':i' => $ilan_id, ':a' => $uid]);
    $konusma_id = (int)$st->fetchColumn();
}

$pdo->prepare('INSERT INTO mesajlar (konusma_id, gonderen_id, icerik) VALUES (:k, :g, :i)')
    ->execute([':k' => $konusma_id, ':g' => $uid, ':i' => $icerik]);
$pdo->prepare('UPDATE konusmalar SET son_mesaj = NOW() WHERE id = :id')->execute([':id' => $konusma_id]);
$_SESSION['son_mesaj'] = time();

yonlendir(url('sohbet.php?id=' . $konusma_id) . '#son');
