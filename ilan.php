<?php
/** İlan detayı: galeri, satıcı kartı, satıcıya mesaj, favori, sahibine yönetim butonları */
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare(
    'SELECT i.*, k.ad AS kategori_ad, k.ikon AS kategori_ikon,
            u.ad_soyad AS satici_ad, u.olusturma AS satici_uyelik, u.id AS satici_id,
            (SELECT COUNT(*) FROM ilanlar x WHERE x.kullanici_id = u.id AND x.yayin_durumu = \'yayinda\') AS satici_ilan_sayisi
     FROM ilanlar i
     JOIN kategoriler k ON k.id = i.kategori_id
     JOIN kullanicilar u ON u.id = i.kullanici_id
     WHERE i.id = :id'
);
$st->execute([':id' => $id]);
$ilan = $st->fetch();

$sahibi = $ilan && (int)$ilan['kullanici_id'] === kullanici_id();

// Pasif ilanları yalnızca sahibi ve admin görebilir
if (!$ilan || ($ilan['yayin_durumu'] === 'pasif' && !$sahibi && !admin_mi())) {
    http_response_code(404);
    $sayfa_basligi = 'İlan bulunamadı';
    require __DIR__ . '/includes/header.php';
    echo '<div class="bos"><h1>İlan bulunamadı</h1><p>Kaldırılmış ya da yayından alınmış olabilir.</p>'
       . '<a class="btn btn-hafif" href="' . e(url('index.php')) . '">Ana sayfaya dön</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Görüntülenme sayacı: oturum başına bir kez, sahibi hariç
if (!$sahibi && empty($_SESSION['goruldu'][$id])) {
    db()->prepare('UPDATE ilanlar SET goruntulenme = goruntulenme + 1 WHERE id = :id')->execute([':id' => $id]);
    $_SESSION['goruldu'][$id] = true;
    $ilan['goruntulenme']++;
}

$st = db()->prepare('SELECT dosya FROM ilan_fotograflari WHERE ilan_id = :id ORDER BY kapak DESC, sira');
$st->execute([':id' => $id]);
$fotolar = $st->fetchAll(PDO::FETCH_COLUMN);

$favoride = false;
$mevcut_konusma = null;
if (giris_yapmis()) {
    $st = db()->prepare('SELECT 1 FROM favoriler WHERE kullanici_id = :u AND ilan_id = :i');
    $st->execute([':u' => kullanici_id(), ':i' => $id]);
    $favoride = (bool)$st->fetchColumn();

    if (!$sahibi) {
        $st = db()->prepare('SELECT id FROM konusmalar WHERE ilan_id = :i AND alici_id = :u');
        $st->execute([':i' => $id, ':u' => kullanici_id()]);
        $mevcut_konusma = $st->fetchColumn() ?: null;
    }
}

// Benzer ilanlar (aynı kategori)
$st = db()->prepare(
    "SELECT i.id, i.baslik, i.fiyat, i.sehir, i.olusturma, i.yayin_durumu,
            (SELECT f.dosya FROM ilan_fotograflari f WHERE f.ilan_id = i.id ORDER BY f.kapak DESC, f.sira LIMIT 1) AS kapak
     FROM ilanlar i
     WHERE i.kategori_id = :k AND i.id <> :id AND i.yayin_durumu = 'yayinda'
     ORDER BY i.olusturma DESC LIMIT 4"
);
$st->execute([':k' => $ilan['kategori_id'], ':id' => $id]);
$benzerler = $st->fetchAll();

$sayfa_basligi = $ilan['baslik'];
require __DIR__ . '/includes/header.php';
?>
<nav class="kirinti">
    <a href="<?= e(url('index.php')) ?>">Ana sayfa</a> ›
    <a href="<?= e(url('index.php?kategori=' . (int)$ilan['kategori_id'])) ?>"><?= e($ilan['kategori_ad']) ?></a> ›
    <span><?= e($ilan['baslik']) ?></span>
</nav>

<div class="detay">
    <section class="galeri" data-galeri>
        <div class="galeri-ana">
            <img src="<?= e(foto_url($fotolar[0] ?? null)) ?>" alt="<?= e($ilan['baslik']) ?>" data-galeri-ana>
            <?php if ($ilan['yayin_durumu'] !== 'yayinda'): ?>
                <span class="etiket etiket-<?= e($ilan['yayin_durumu']) ?>"><?= e(yayin_etiketi($ilan['yayin_durumu'])) ?></span>
            <?php endif; ?>
        </div>
        <?php if (count($fotolar) > 1): ?>
            <div class="galeri-kucuk">
                <?php foreach ($fotolar as $i => $f): ?>
                    <button type="button" class="<?= $i === 0 ? 'aktif' : '' ?>" data-src="<?= e(foto_url($f)) ?>" aria-label="Fotoğraf <?= $i + 1 ?>">
                        <img src="<?= e(foto_url($f)) ?>" alt="">
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="aciklama-kutu">
            <h2>Açıklama</h2>
            <p><?= nl2br(e($ilan['aciklama'])) ?></p>
            <dl class="ozellikler">
                <div><dt>Kategori</dt><dd><?= e($ilan['kategori_ikon'] . ' ' . $ilan['kategori_ad']) ?></dd></div>
                <div><dt>Durum</dt><dd><?= e(durum_etiketi($ilan['durum'])) ?></dd></div>
                <div><dt>Şehir</dt><dd><?= e($ilan['sehir']) ?></dd></div>
                <div><dt>İlan no</dt><dd>#<?= (int)$ilan['id'] ?></dd></div>
                <div><dt>Yayın tarihi</dt><dd><?= e(date('d.m.Y', strtotime($ilan['olusturma']))) ?></dd></div>
                <div><dt>Görüntülenme</dt><dd><?= (int)$ilan['goruntulenme'] ?></dd></div>
            </dl>
        </div>
    </section>

    <aside class="detay-yan">
        <div class="kutu">
            <h1 class="detay-baslik"><?= e($ilan['baslik']) ?></h1>
            <div class="detay-fiyat"><?= e(fiyat($ilan['fiyat'])) ?></div>
            <?php if ($ilan['pazarlik']): ?><span class="cip">Pazarlık payı var</span><?php endif; ?>

            <?php if (giris_yapmis() && !$sahibi): ?>
                <form method="post" action="<?= e(url('favori.php')) ?>" class="satir-form">
                    <?= csrf_input() ?>
                    <input type="hidden" name="ilan_id" value="<?= (int)$id ?>">
                    <button class="btn btn-hafif tam"><?= $favoride ? '♥ Favorilerden çıkar' : '♡ Favorilere ekle' ?></button>
                </form>
            <?php endif; ?>
        </div>

        <div class="kutu satici">
            <div class="avatar"><?= e(mb_substr($ilan['satici_ad'], 0, 1)) ?></div>
            <div>
                <strong><?= e($ilan['satici_ad']) ?></strong>
                <span class="soluk">Üyelik: <?= e(date('m.Y', strtotime($ilan['satici_uyelik']))) ?> · <?= (int)$ilan['satici_ilan_sayisi'] ?> aktif ilan</span>
            </div>
        </div>

        <?php if ($sahibi || admin_mi()): ?>
            <div class="kutu">
                <h2><?= $sahibi ? 'İlanını yönet' : 'Yönetici işlemleri' ?></h2>
                <a class="btn btn-hafif tam" href="<?= e(url('ilan-duzenle.php?id=' . $id)) ?>">✏️ Düzenle</a>
                <form method="post" action="<?= e(url('ilan-islem.php')) ?>" class="satir-form">
                    <?= csrf_input() ?>
                    <input type="hidden" name="id" value="<?= (int)$id ?>">
                    <input type="hidden" name="donus" value="<?= e($_SERVER['REQUEST_URI']) ?>">
                    <?php if ($ilan['yayin_durumu'] !== 'satildi'): ?>
                        <button name="islem" value="satildi" class="btn btn-hafif tam">✅ Satıldı olarak işaretle</button>
                    <?php endif; ?>
                    <?php if ($ilan['yayin_durumu'] !== 'yayinda'): ?>
                        <button name="islem" value="yayinda" class="btn btn-hafif tam">↩️ Tekrar yayına al</button>
                    <?php endif; ?>
                    <button name="islem" value="sil" class="btn btn-tehlike tam" data-onay="Bu ilan kalıcı olarak silinecek. Emin misin?">🗑️ İlanı sil</button>
                </form>
            </div>
        <?php endif; ?>

        <?php if (!$sahibi && $ilan['yayin_durumu'] === 'yayinda'): ?>
            <div class="kutu">
                <h2>Satıcıya mesaj gönder</h2>
                <?php if (!giris_yapmis()): ?>
                    <p class="soluk">Mesaj göndermek için giriş yapmalısın.</p>
                    <a class="btn btn-vurgu tam" href="<?= e(url('giris.php?donus=' . urlencode($_SERVER['REQUEST_URI']))) ?>">Giriş yap</a>
                <?php elseif ($mevcut_konusma): ?>
                    <p class="soluk">Bu ilan için satıcıyla zaten konuşuyorsun.</p>
                    <a class="btn btn-vurgu tam" href="<?= e(url('sohbet.php?id=' . (int)$mevcut_konusma)) ?>">Konuşmaya git</a>
                <?php else: ?>
                    <form method="post" action="<?= e(url('mesaj-gonder.php')) ?>">
                        <?= csrf_input() ?>
                        <input type="hidden" name="ilan_id" value="<?= (int)$id ?>">
                        <div class="hazir-mesajlar">
                            <button type="button" data-hazir="Merhaba, ilan hâlâ güncel mi?">Hâlâ satılık mı?</button>
                            <button type="button" data-hazir="Merhaba, son fiyat ne olur?">Son fiyat?</button>
                            <button type="button" data-hazir="Merhaba, elden teslim mümkün mü?">Elden teslim?</button>
                        </div>
                        <textarea name="icerik" rows="4" required maxlength="1000" placeholder="Mesajını yaz..."></textarea>
                        <button class="btn btn-vurgu tam">Gönder</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <p class="guvenlik-not">🔒 Kapora göndermeyin, ürünü görmeden ödeme yapmayın.</p>
    </aside>
</div>

<?php if ($benzerler): ?>
    <section class="benzer">
        <h2>Benzer ilanlar</h2>
        <div class="izgara">
            <?php foreach ($benzerler as $ilan) { include __DIR__ . '/includes/ilan_kart.php'; } ?>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
