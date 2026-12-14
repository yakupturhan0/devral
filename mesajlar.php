<?php
/** Gelen kutusu: kullanıcının dahil olduğu tüm konuşmalar (alıcı veya satıcı olarak) */
require_once __DIR__ . '/includes/functions.php';
giris_gerekli();

$uid = kullanici_id();
$filtre = (string)($_GET['f'] ?? 'tumu'); // tumu | aldigim | sattigim

// Not: EMULATE_PREPARES kapalı olduğu için aynı parametre adı sorguda iki kez kullanılamaz (:u1, :u2 ...)
$p = [':u1' => $uid];
if ($filtre === 'aldigim') {
    $kosul = 'k.alici_id = :u1';
} elseif ($filtre === 'sattigim') {
    $kosul = 'k.satici_id = :u1';
} else {
    $filtre = 'tumu';
    $kosul = '(k.alici_id = :u1 OR k.satici_id = :u2)';
    $p[':u2'] = $uid;
}

$sql = "SELECT k.id, k.son_mesaj, k.alici_id, k.satici_id,
               i.id AS ilan_id, i.baslik, i.fiyat, i.yayin_durumu,
               (SELECT f.dosya FROM ilan_fotograflari f WHERE f.ilan_id = i.id ORDER BY f.kapak DESC, f.sira LIMIT 1) AS kapak,
               karsi.ad_soyad AS karsi_ad,
               (SELECT m.icerik FROM mesajlar m WHERE m.konusma_id = k.id ORDER BY m.gonderim DESC, m.id DESC LIMIT 1) AS son_icerik,
               (SELECT COUNT(*) FROM mesajlar m WHERE m.konusma_id = k.id AND m.okundu = 0 AND m.gonderen_id <> :u3) AS okunmamis
        FROM konusmalar k
        JOIN ilanlar i ON i.id = k.ilan_id
        JOIN kullanicilar karsi ON karsi.id = IF(k.alici_id = :u4, k.satici_id, k.alici_id)
        WHERE $kosul
        ORDER BY k.son_mesaj DESC";
$p[':u3'] = $uid;
$p[':u4'] = $uid;
$st = db()->prepare($sql);
$st->execute($p);
$konusmalar = $st->fetchAll();

$sayfa_basligi = 'Mesajlar';
require __DIR__ . '/includes/header.php';
?>
<div class="liste-baslik"><h1>Mesajlar</h1></div>

<nav class="sekmeler">
    <a href="<?= e(url('mesajlar.php')) ?>" class="<?= $filtre === 'tumu' ? 'aktif' : '' ?>">Tümü</a>
    <a href="<?= e(url('mesajlar.php?f=aldigim')) ?>" class="<?= $filtre === 'aldigim' ? 'aktif' : '' ?>">Almak istediklerim</a>
    <a href="<?= e(url('mesajlar.php?f=sattigim')) ?>" class="<?= $filtre === 'sattigim' ? 'aktif' : '' ?>">İlanlarıma gelenler</a>
</nav>

<?php if (!$konusmalar): ?>
    <div class="bos"><p>Henüz bir konuşman yok. Beğendiğin bir ilanda satıcıya mesaj gönderebilirsin.</p></div>
<?php else: ?>
    <ul class="konusma-listesi">
        <?php foreach ($konusmalar as $c): ?>
            <li class="<?= $c['okunmamis'] ? 'okunmamis' : '' ?>">
                <a href="<?= e(url('sohbet.php?id=' . (int)$c['id'])) ?>#son">
                    <img src="<?= e(foto_url($c['kapak'])) ?>" alt="">
                    <div class="konusma-ozet">
                        <div class="ust-satir">
                            <strong><?= e($c['karsi_ad']) ?></strong>
                            <span class="soluk"><?= e(zaman_once($c['son_mesaj'])) ?></span>
                        </div>
                        <span class="ilan-ad">
                            <?= (int)$c['satici_id'] === $uid ? '📤 Satıyorsun' : '📥 Almak istiyorsun' ?> · <?= e($c['baslik']) ?> · <?= e(fiyat($c['fiyat'])) ?>
                        </span>
                        <span class="soluk son-mesaj"><?= e(mb_strimwidth((string)$c['son_icerik'], 0, 90, '…')) ?></span>
                    </div>
                    <?php if ($c['okunmamis']): ?><span class="rozet"><?= (int)$c['okunmamis'] ?></span><?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
