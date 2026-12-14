<?php
/**
 * İlan ekleme / düzenleme formlarının ortak doğrulama mantığı.
 * @return array{0: array, 1: string[]}  [temizlenmiş veri, hatalar]
 */
function ilan_verisini_dogrula(): array
{
    $v = [
        'baslik'      => metin('baslik', 120),
        'aciklama'    => metin('aciklama', 5000),
        'fiyat'       => str_replace([',', ' '], ['.', ''], metin('fiyat', 20)),
        'kategori_id' => (int)($_POST['kategori_id'] ?? 0),
        'durum'       => metin('durum', 30),
        'sehir'       => metin('sehir', 50),
        'pazarlik'    => isset($_POST['pazarlik']) ? 1 : 0,
    ];
    $h = [];

    if (mb_strlen($v['baslik']) < 5) {
        $h[] = 'Başlık en az 5 karakter olmalı.';
    }
    if (mb_strlen($v['aciklama']) < 20) {
        $h[] = 'Açıklama en az 20 karakter olmalı; ürünü biraz anlat.';
    }
    if (!is_numeric($v['fiyat']) || (float)$v['fiyat'] < 0 || (float)$v['fiyat'] > 10000000) {
        $h[] = 'Geçerli bir fiyat girin (0 - 10.000.000 ₺).';
    }
    $kat_idleri = array_map('intval', array_column(kategoriler(), 'id'));
    if (!in_array($v['kategori_id'], $kat_idleri, true)) {
        $h[] = 'Bir kategori seçin.';
    }
    if (!in_array($v['durum'], DURUMLAR, true)) {
        $h[] = 'Ürün durumunu seçin.';
    }
    if (!in_array($v['sehir'], SEHIRLER, true)) {
        $h[] = 'Şehir seçin.';
    }
    $v['fiyat'] = round((float)$v['fiyat'], 2);
    return [$v, $h];
}

/** Yeni yüklenen fotoğrafları ilana bağlar; ilanda kapak yoksa ilkini kapak yapar. */
function fotolari_ilana_ekle(int $ilan_id, array $dosyalar): void
{
    if (!$dosyalar) {
        return;
    }
    $pdo = db();
    $st = $pdo->prepare('SELECT COUNT(*) AS adet, COALESCE(MAX(kapak),0) AS kapak_var, COALESCE(MAX(sira),0) AS son FROM ilan_fotograflari WHERE ilan_id = :id');
    $st->execute([':id' => $ilan_id]);
    $durum = $st->fetch();
    $kapak_var = (int)$durum['kapak_var'];
    $sira = (int)$durum['son'];

    $ekle = $pdo->prepare('INSERT INTO ilan_fotograflari (ilan_id, dosya, kapak, sira) VALUES (:i, :d, :k, :s)');
    foreach ($dosyalar as $dosya) {
        $ekle->execute([':i' => $ilan_id, ':d' => $dosya, ':k' => $kapak_var ? 0 : 1, ':s' => ++$sira]);
        $kapak_var = 1;
    }
}
