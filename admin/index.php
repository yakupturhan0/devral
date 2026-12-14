<?php
require_once __DIR__ . '/../includes/functions.php';
admin_gerekli();

$pdo = db();
$istatistik = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM kullanicilar) AS kullanici,
        (SELECT COUNT(*) FROM ilanlar WHERE yayin_durumu = 'yayinda') AS yayinda,
        (SELECT COUNT(*) FROM ilanlar WHERE yayin_durumu = 'satildi') AS satildi,
        (SELECT COUNT(*) FROM mesajlar) AS mesaj,
        (SELECT COUNT(*) FROM ilanlar WHERE olusturma >= NOW() - INTERVAL 7 DAY) AS hafta_ilan,
        (SELECT COALESCE(SUM(fiyat),0) FROM ilanlar WHERE yayin_durumu = 'satildi') AS satilan_hacim"
)->fetch();

$kategori_dagilim = $pdo->query(
    "SELECT k.ikon, k.ad, COUNT(i.id) AS adet
     FROM kategoriler k LEFT JOIN ilanlar i ON i.kategori_id = k.id AND i.yayin_durumu = 'yayinda'
     GROUP BY k.id ORDER BY adet DESC, k.sira"
)->fetchAll();
$en_cok = max(1, (int)max(array_column($kategori_dagilim, 'adet') ?: [1]));

$son_ilanlar = $pdo->query(
    'SELECT i.id, i.baslik, i.fiyat, i.yayin_durumu, i.olusturma, u.ad_soyad
     FROM ilanlar i JOIN kullanicilar u ON u.id = i.kullanici_id
     ORDER BY i.olusturma DESC LIMIT 6'
)->fetchAll();

$son_uyeler = $pdo->query('SELECT ad_soyad, email, olusturma FROM kullanicilar ORDER BY olusturma DESC LIMIT 5')->fetchAll();

$sayfa_basligi = 'Yönetim Paneli';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="kartlar">
    <div class="sayi-kart"><span>Kullanıcı</span><strong><?= (int)$istatistik['kullanici'] ?></strong></div>
    <div class="sayi-kart"><span>Yayındaki ilan</span><strong><?= (int)$istatistik['yayinda'] ?></strong></div>
    <div class="sayi-kart"><span>Satılan ilan</span><strong><?= (int)$istatistik['satildi'] ?></strong></div>
    <div class="sayi-kart"><span>Toplam mesaj</span><strong><?= (int)$istatistik['mesaj'] ?></strong></div>
    <div class="sayi-kart"><span>Son 7 gün yeni ilan</span><strong><?= (int)$istatistik['hafta_ilan'] ?></strong></div>
    <div class="sayi-kart"><span>Satılan hacim</span><strong><?= e(fiyat($istatistik['satilan_hacim'])) ?></strong></div>
</div>

<div class="admin-iki">
    <section class="kutu">
        <h2>Kategorilere göre yayındaki ilanlar</h2>
        <ul class="cubuk-liste">
            <?php foreach ($kategori_dagilim as $kd): ?>
                <li>
                    <span><?= e($kd['ikon'] . ' ' . $kd['ad']) ?></span>
                    <span class="cubuk"><i style="width: <?= round($kd['adet'] / $en_cok * 100) ?>%"></i></span>
                    <b><?= (int)$kd['adet'] ?></b>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="kutu">
        <h2>Son üyeler</h2>
        <ul class="basit-liste">
            <?php foreach ($son_uyeler as $u): ?>
                <li><strong><?= e($u['ad_soyad']) ?></strong> <span class="soluk"><?= e($u['email']) ?> · <?= e(zaman_once($u['olusturma'])) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<section class="kutu">
    <h2>Son ilanlar</h2>
    <div class="tablo-sarmal">
        <table class="tablo">
            <thead><tr><th>#</th><th>Başlık</th><th>Satıcı</th><th>Fiyat</th><th>Durum</th><th>Tarih</th></tr></thead>
            <tbody>
            <?php foreach ($son_ilanlar as $i): ?>
                <tr>
                    <td><?= (int)$i['id'] ?></td>
                    <td><a href="<?= e(url('ilan.php?id=' . (int)$i['id'])) ?>"><?= e($i['baslik']) ?></a></td>
                    <td><?= e($i['ad_soyad']) ?></td>
                    <td><?= e(fiyat($i['fiyat'])) ?></td>
                    <td><span class="durum durum-<?= e($i['yayin_durumu']) ?>"><?= e(yayin_etiketi($i['yayin_durumu'])) ?></span></td>
                    <td class="soluk"><?= e(zaman_once($i['olusturma'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
