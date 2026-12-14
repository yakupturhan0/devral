<?php
/** Tek konuşma ekranı: mesaj geçmişi, cevap yazma, kendi mesajını silme */
require_once __DIR__ . '/includes/functions.php';
giris_gerekli();

$uid = kullanici_id();
$id = (int)($_GET['id'] ?? 0);

$st = db()->prepare(
    'SELECT k.*, i.baslik, i.fiyat, i.yayin_durumu, i.id AS ilan_id,
            (SELECT f.dosya FROM ilan_fotograflari f WHERE f.ilan_id = i.id ORDER BY f.kapak DESC, f.sira LIMIT 1) AS kapak,
            a.ad_soyad AS alici_ad, s.ad_soyad AS satici_ad
     FROM konusmalar k
     JOIN ilanlar i ON i.id = k.ilan_id
     JOIN kullanicilar a ON a.id = k.alici_id
     JOIN kullanicilar s ON s.id = k.satici_id
     WHERE k.id = :id AND (k.alici_id = :u1 OR k.satici_id = :u2)'
);
$st->execute([':id' => $id, ':u1' => $uid, ':u2' => $uid]);
$konusma = $st->fetch();

if (!$konusma) {
    flash('hata', 'Konuşma bulunamadı.');
    yonlendir(url('mesajlar.php'));
}

// Kendi mesajını silme (DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'mesaj_sil') {
    csrf_dogrula();
    $st = db()->prepare('DELETE FROM mesajlar WHERE id = :m AND konusma_id = :k AND gonderen_id = :u');
    $st->execute([':m' => (int)($_POST['mesaj_id'] ?? 0), ':k' => $id, ':u' => $uid]);
    flash($st->rowCount() ? 'bilgi' : 'hata', $st->rowCount() ? 'Mesaj silindi.' : 'Mesaj silinemedi.');
    yonlendir(url('sohbet.php?id=' . $id));
}

// Karşı tarafın mesajlarını okundu yap
db()->prepare('UPDATE mesajlar SET okundu = 1 WHERE konusma_id = :k AND gonderen_id <> :u AND okundu = 0')
    ->execute([':k' => $id, ':u' => $uid]);

$st = db()->prepare('SELECT * FROM mesajlar WHERE konusma_id = :k ORDER BY gonderim, id');
$st->execute([':k' => $id]);
$mesajlar = $st->fetchAll();

$ben_satici = (int)$konusma['satici_id'] === $uid;
$karsi_ad = $ben_satici ? $konusma['alici_ad'] : $konusma['satici_ad'];

$sayfa_basligi = 'Sohbet: ' . $karsi_ad;
require __DIR__ . '/includes/header.php';
?>
<div class="sohbet">
    <header class="sohbet-ust">
        <a href="<?= e(url('mesajlar.php')) ?>" class="geri">←</a>
        <div class="avatar"><?= e(mb_substr($karsi_ad, 0, 1)) ?></div>
        <div>
            <strong><?= e($karsi_ad) ?></strong>
            <span class="soluk"><?= $ben_satici ? 'Alıcı' : 'Satıcı' ?></span>
        </div>
        <a class="sohbet-ilan" href="<?= e(url('ilan.php?id=' . (int)$konusma['ilan_id'])) ?>">
            <img src="<?= e(foto_url($konusma['kapak'])) ?>" alt="">
            <span><?= e($konusma['baslik']) ?><br><b><?= e(fiyat($konusma['fiyat'])) ?></b>
                <?php if ($konusma['yayin_durumu'] !== 'yayinda'): ?> · <em><?= e(yayin_etiketi($konusma['yayin_durumu'])) ?></em><?php endif; ?>
            </span>
        </a>
    </header>

    <div class="mesaj-akisi" data-mesaj-akisi>
        <?php $onceki_gun = null; foreach ($mesajlar as $m):
            $gun = date('d.m.Y', strtotime($m['gonderim']));
            $benim = (int)$m['gonderen_id'] === $uid; ?>
            <?php if ($gun !== $onceki_gun): $onceki_gun = $gun; ?>
                <div class="gun-ayrac"><span><?= e($gun === date('d.m.Y') ? 'Bugün' : $gun) ?></span></div>
            <?php endif; ?>
            <div class="balon <?= $benim ? 'benim' : 'karsi' ?>">
                <p><?= nl2br(e($m['icerik'])) ?></p>
                <span class="balon-alt">
                    <?= e(date('H:i', strtotime($m['gonderim']))) ?>
                    <?php if ($benim): ?>
                        <?= $m['okundu'] ? '✓✓' : '✓' ?>
                        <form method="post" class="satir-ici">
                            <?= csrf_input() ?>
                            <input type="hidden" name="islem" value="mesaj_sil">
                            <input type="hidden" name="mesaj_id" value="<?= (int)$m['id'] ?>">
                            <button class="link-buton" data-onay="Bu mesaj silinsin mi?" title="Sil">sil</button>
                        </form>
                    <?php endif; ?>
                </span>
            </div>
        <?php endforeach; ?>
        <div id="son"></div>
    </div>

    <form method="post" action="<?= e(url('mesaj-gonder.php')) ?>" class="mesaj-yaz">
        <?= csrf_input() ?>
        <input type="hidden" name="konusma_id" value="<?= (int)$id ?>">
        <textarea name="icerik" rows="2" required maxlength="1000" placeholder="Mesaj yaz… (Enter gönderir, Shift+Enter alt satır)" data-enter-gonder></textarea>
        <button class="btn btn-vurgu">Gönder</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
