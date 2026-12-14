<?php
/** Tek ilan kartı. Beklenen değişken: $ilan (id, baslik, fiyat, sehir, olusturma, kapak, kategori_ad, yayin_durumu) */
?>
<a class="kart" href="<?= e(url('ilan.php?id=' . (int)$ilan['id'])) ?>">
    <div class="kart-foto">
        <img src="<?= e(foto_url($ilan['kapak'] ?? null)) ?>" alt="<?= e($ilan['baslik']) ?>" loading="lazy">
        <?php if (($ilan['yayin_durumu'] ?? '') === 'satildi'): ?>
            <span class="etiket etiket-satildi">Satıldı</span>
        <?php endif; ?>
    </div>
    <div class="kart-govde">
        <span class="kart-fiyat"><?= e(fiyat($ilan['fiyat'])) ?></span>
        <h3><?= e($ilan['baslik']) ?></h3>
        <span class="kart-alt"><?= e($ilan['sehir']) ?> · <?= e(zaman_once($ilan['olusturma'])) ?></span>
    </div>
</a>
