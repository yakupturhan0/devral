<?php
/**
 * İlan formu (ekleme + düzenleme ortak).
 * Beklenen: $v (form verisi), $hatalar, $fotolar (düzenlemede mevcut fotoğraflar), $buton_metni
 */
$fotolar = $fotolar ?? [];
$kalan = MAX_FOTO - count($fotolar);
?>
<?php if ($hatalar): ?>
    <div class="flash flash-hata"><ul><?php foreach ($hatalar as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="ilan-form" novalidate>
    <?= csrf_input() ?>

    <fieldset>
        <legend>Ürün bilgileri</legend>
        <label>Başlık
            <input name="baslik" required minlength="5" maxlength="120" value="<?= e($v['baslik']) ?>"
                   placeholder="ör. Az kullanılmış 24&quot; monitör" data-sayac>
        </label>
        <label>Açıklama
            <textarea name="aciklama" rows="6" required minlength="20" maxlength="5000"
                      placeholder="Ürünün durumu, kullanım süresi, kutusu/faturası var mı, teslimat şekli..." data-sayac><?= e($v['aciklama']) ?></textarea>
        </label>
        <div class="uc-sutun">
            <label>Kategori
                <select name="kategori_id" required>
                    <option value="">Seçiniz</option>
                    <?php foreach (kategoriler() as $kat): ?>
                        <option value="<?= (int)$kat['id'] ?>" <?= (int)$v['kategori_id'] === (int)$kat['id'] ? 'selected' : '' ?>>
                            <?= e($kat['ikon'] . ' ' . $kat['ad']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Durum
                <select name="durum" required>
                    <?php foreach (DURUMLAR as $d): ?>
                        <option value="<?= e($d) ?>" <?= $v['durum'] === $d ? 'selected' : '' ?>><?= e(durum_etiketi($d)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Şehir
                <select name="sehir" required>
                    <option value="">Seçiniz</option>
                    <?php foreach (SEHIRLER as $s): ?><option <?= $v['sehir'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
            </label>
        </div>
        <div class="iki-sutun hizala-alt">
            <label>Fiyat (₺)
                <input type="number" name="fiyat" min="0" step="1" required value="<?= e($v['fiyat']) ?>">
            </label>
            <label class="onay">
                <input type="checkbox" name="pazarlik" value="1" <?= $v['pazarlik'] ? 'checked' : '' ?>> Pazarlık payı var
            </label>
        </div>
    </fieldset>

    <fieldset>
        <legend>Fotoğraflar <span class="soluk">(en fazla <?= MAX_FOTO ?>, JPG/PNG/WEBP, her biri ≤ 3 MB)</span></legend>

        <?php if ($fotolar): ?>
            <div class="mevcut-fotolar">
                <?php foreach ($fotolar as $f): ?>
                    <div class="mevcut-foto <?= $f['kapak'] ? 'kapak' : '' ?>">
                        <img src="<?= e(foto_url($f['dosya'])) ?>" alt="">
                        <label class="onay"><input type="radio" name="kapak_id" value="<?= (int)$f['id'] ?>" <?= $f['kapak'] ? 'checked' : '' ?>> Kapak</label>
                        <label class="onay sil"><input type="checkbox" name="sil_foto[]" value="<?= (int)$f['id'] ?>"> Sil</label>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($kalan > 0): ?>
            <label class="yukleme-alani">
                <input type="file" name="fotolar[]" accept="image/jpeg,image/png,image/webp" multiple data-onizleme data-max="<?= $kalan ?>">
                <span>📷 Fotoğraf seç veya buraya sürükle <small>(<?= $kalan ?> hak kaldı)</small></span>
            </label>
            <div class="onizleme" aria-live="polite"></div>
        <?php else: ?>
            <p class="soluk">Fotoğraf sınırına ulaştın. Yeni eklemek için önce birini sil.</p>
        <?php endif; ?>
    </fieldset>

    <button class="btn btn-vurgu btn-buyuk"><?= e($buton_metni) ?></button>
</form>
