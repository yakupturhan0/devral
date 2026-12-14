<?php
/** Kullanıcının kendi ilanları: durum sekmeleri, hızlı işlemler */
require_once __DIR__ . '/includes/functions.php';
giris_gerekli();

$sekme = (string)($_GET['durum'] ?? 'yayinda');
if (!in_array($sekme, ['yayinda', 'satildi', 'pasif'], true)) {
    $sekme = 'yayinda';
}

$st = db()->prepare('SELECT yayin_durumu, COUNT(*) AS adet FROM ilanlar WHERE kullanici_id = :u GROUP BY yayin_durumu');
$st->execute([':u' => kullanici_id()]);
$sayilar = array_column($st->fetchAll(), 'adet', 'yayin_durumu');

$st = db()->prepare(
    'SELECT i.*, k.ad AS kategori_ad,
            (SELECT f.dosya FROM ilan_fotograflari f WHERE f.ilan_id = i.id ORDER BY f.kapak DESC, f.sira LIMIT 1) AS kapak,
            (SELECT COUNT(*) FROM konusmalar c WHERE c.ilan_id = i.id) AS konusma_sayisi,
            (SELECT COUNT(*) FROM favoriler fv WHERE fv.ilan_id = i.id) AS favori_sayisi
     FROM ilanlar i JOIN kategoriler k ON k.id = i.kategori_id
     WHERE i.kullanici_id = :u AND i.yayin_durumu = :d
     ORDER BY i.olusturma DESC'
);
$st->execute([':u' => kullanici_id(), ':d' => $sekme]);
$ilanlar = $st->fetchAll();

$sayfa_basligi = 'İlanlarım';
require __DIR__ . '/includes/header.php';
?>
<div class="liste-baslik">
    <h1>İlanlarım</h1>
    <a class="btn btn-vurgu" href="<?= e(url('ilan-ekle.php')) ?>">+ Yeni ilan</a>
</div>

<nav class="sekmeler">
    <?php foreach (['yayinda', 'satildi', 'pasif'] as $d): ?>
        <a href="<?= e(url('ilanlarim.php?durum=' . $d)) ?>" class="<?= $sekme === $d ? 'aktif' : '' ?>">
            <?= e(yayin_etiketi($d)) ?> <span><?= (int)($sayilar[$d] ?? 0) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (!$ilanlar): ?>
    <div class="bos"><p>Bu sekmede ilan yok.</p></div>
<?php else: ?>
    <div class="tablo-sarmal">
        <table class="tablo">
            <thead><tr><th></th><th>İlan</th><th>Fiyat</th><th>İstatistik</th><th>İşlemler</th></tr></thead>
            <tbody>
            <?php foreach ($ilanlar as $i): ?>
                <tr>
                    <td><img class="kucuk-foto" src="<?= e(foto_url($i['kapak'])) ?>" alt=""></td>
                    <td>
                        <a href="<?= e(url('ilan.php?id=' . (int)$i['id'])) ?>"><strong><?= e($i['baslik']) ?></strong></a><br>
                        <span class="soluk"><?= e($i['kategori_ad']) ?> · <?= e(zaman_once($i['olusturma'])) ?></span>
                    </td>
                    <td><?= e(fiyat($i['fiyat'])) ?></td>
                    <td class="soluk">👁 <?= (int)$i['goruntulenme'] ?> · ♥ <?= (int)$i['favori_sayisi'] ?> · 💬 <?= (int)$i['konusma_sayisi'] ?></td>
                    <td>
                        <form method="post" action="<?= e(url('ilan-islem.php')) ?>" class="islem-satiri">
                            <?= csrf_input() ?>
                            <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                            <input type="hidden" name="donus" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                            <a class="btn btn-kucuk" href="<?= e(url('ilan-duzenle.php?id=' . (int)$i['id'])) ?>">Düzenle</a>
                            <?php if ($sekme === 'yayinda'): ?>
                                <button class="btn btn-kucuk" name="islem" value="satildi">Satıldı</button>
                                <button class="btn btn-kucuk" name="islem" value="pasif">Yayından kaldır</button>
                            <?php else: ?>
                                <button class="btn btn-kucuk" name="islem" value="yayinda">Yayına al</button>
                            <?php endif; ?>
                            <button class="btn btn-kucuk btn-tehlike" name="islem" value="sil" data-onay="İlan kalıcı olarak silinecek. Emin misin?">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
