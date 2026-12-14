<?php
/** Admin: tüm ilanlar - arama, durum filtresi, durum değiştirme, silme */
require_once __DIR__ . '/../includes/functions.php';
admin_gerekli();

$q = trim((string)($_GET['q'] ?? ''));
$durum = (string)($_GET['durum'] ?? '');

$kosullar = [];
$p = [];
if ($q !== '') {
    $kosullar[] = '(i.baslik LIKE :q1 OR u.ad_soyad LIKE :q2 OR u.email LIKE :q3)';
    $p[':q1'] = $p[':q2'] = $p[':q3'] = '%' . $q . '%';
}
if (in_array($durum, ['yayinda', 'satildi', 'pasif'], true)) {
    $kosullar[] = 'i.yayin_durumu = :d';
    $p[':d'] = $durum;
}
$where = $kosullar ? 'WHERE ' . implode(' AND ', $kosullar) : '';

$st = db()->prepare(
    "SELECT i.id, i.baslik, i.fiyat, i.yayin_durumu, i.olusturma, i.goruntulenme,
            u.ad_soyad, u.email, k.ad AS kategori_ad
     FROM ilanlar i
     JOIN kullanicilar u ON u.id = i.kullanici_id
     JOIN kategoriler k ON k.id = i.kategori_id
     $where ORDER BY i.olusturma DESC LIMIT 200"
);
$st->execute($p);
$ilanlar = $st->fetchAll();

$sayfa_basligi = 'İlan Yönetimi';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>
<form method="get" class="arac-cubugu">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Başlık, satıcı adı veya e-posta">
    <select name="durum">
        <option value="">Tüm durumlar</option>
        <?php foreach (['yayinda', 'satildi', 'pasif'] as $d): ?>
            <option value="<?= $d ?>" <?= $durum === $d ? 'selected' : '' ?>><?= e(yayin_etiketi($d)) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-vurgu">Filtrele</button>
    <span class="soluk"><?= count($ilanlar) ?> kayıt</span>
</form>

<div class="tablo-sarmal">
    <table class="tablo">
        <thead><tr><th>#</th><th>İlan</th><th>Satıcı</th><th>Fiyat</th><th>Durum</th><th>👁</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($ilanlar as $i): ?>
            <tr>
                <td><?= (int)$i['id'] ?></td>
                <td><a href="<?= e(url('ilan.php?id=' . (int)$i['id'])) ?>"><?= e($i['baslik']) ?></a><br><span class="soluk"><?= e($i['kategori_ad']) ?></span></td>
                <td><?= e($i['ad_soyad']) ?><br><span class="soluk"><?= e($i['email']) ?></span></td>
                <td><?= e(fiyat($i['fiyat'])) ?></td>
                <td><span class="durum durum-<?= e($i['yayin_durumu']) ?>"><?= e(yayin_etiketi($i['yayin_durumu'])) ?></span></td>
                <td><?= (int)$i['goruntulenme'] ?></td>
                <td>
                    <form method="post" action="<?= e(url('ilan-islem.php')) ?>" class="islem-satiri">
                        <?= csrf_input() ?>
                        <input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
                        <input type="hidden" name="donus" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                        <a class="btn btn-kucuk" href="<?= e(url('ilan-duzenle.php?id=' . (int)$i['id'])) ?>">Düzenle</a>
                        <?php if ($i['yayin_durumu'] === 'yayinda'): ?>
                            <button class="btn btn-kucuk" name="islem" value="pasif">Yayından kaldır</button>
                        <?php else: ?>
                            <button class="btn btn-kucuk" name="islem" value="yayinda">Yayına al</button>
                        <?php endif; ?>
                        <button class="btn btn-kucuk btn-tehlike" name="islem" value="sil" data-onay="İlan kalıcı olarak silinecek. Emin misiniz?">Sil</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
