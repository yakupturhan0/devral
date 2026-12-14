<?php
require_once __DIR__ . '/includes/functions.php';
giris_gerekli();

$st = db()->prepare(
    'SELECT i.id, i.baslik, i.fiyat, i.sehir, i.olusturma, i.yayin_durumu,
            (SELECT f.dosya FROM ilan_fotograflari f WHERE f.ilan_id = i.id ORDER BY f.kapak DESC, f.sira LIMIT 1) AS kapak
     FROM favoriler fv
     JOIN ilanlar i ON i.id = fv.ilan_id
     WHERE fv.kullanici_id = :u AND i.yayin_durumu <> \'pasif\'
     ORDER BY fv.eklenme DESC'
);
$st->execute([':u' => kullanici_id()]);
$ilanlar = $st->fetchAll();

$sayfa_basligi = 'Favorilerim';
require __DIR__ . '/includes/header.php';
?>
<div class="liste-baslik"><h1>Favorilerim</h1><span class="soluk"><?= count($ilanlar) ?> ilan</span></div>

<?php if (!$ilanlar): ?>
    <div class="bos"><p>Henüz favori ilanın yok. Beğendiğin ilanlarda ♡ butonuna bas.</p>
        <a class="btn btn-hafif" href="<?= e(url('index.php')) ?>">İlanlara göz at</a></div>
<?php else: ?>
    <div class="izgara">
        <?php foreach ($ilanlar as $ilan) { include __DIR__ . '/includes/ilan_kart.php'; } ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
