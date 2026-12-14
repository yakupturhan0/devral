<?php
/** İlan düzenleme (UPDATE) - yalnızca ilan sahibi veya admin */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ilan_islem.php';
giris_gerekli();

$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM ilanlar WHERE id = :id');
$st->execute([':id' => $id]);
$ilan = $st->fetch();

if (!$ilan || ((int)$ilan['kullanici_id'] !== kullanici_id() && !admin_mi())) {
    flash('hata', 'İlan bulunamadı veya düzenleme yetkin yok.');
    yonlendir(url('ilanlarim.php'));
}

$fotolari_getir = function () use ($id): array {
    $st = db()->prepare('SELECT * FROM ilan_fotograflari WHERE ilan_id = :id ORDER BY kapak DESC, sira');
    $st->execute([':id' => $id]);
    return $st->fetchAll();
};
$fotolar = $fotolari_getir();
$v = $ilan;
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    [$v, $hatalar] = ilan_verisini_dogrula();

    if (!$hatalar) {
        $pdo = db();
        $foto_idleri = array_map('intval', array_column($fotolar, 'id'));

        // 1) İşaretlenen fotoğrafları sil (yalnızca bu ilana ait olanlar)
        $silinecek = array_values(array_intersect($foto_idleri, array_map('intval', (array)($_POST['sil_foto'] ?? []))));
        $silinen_dosyalar = [];
        foreach ($fotolar as $f) {
            if (in_array((int)$f['id'], $silinecek, true)) {
                $silinen_dosyalar[] = $f['dosya'];
            }
        }

        // 2) Yeni fotoğrafları yükle (kalan hak kadar)
        $kalan_hak = MAX_FOTO - (count($fotolar) - count($silinecek));
        [$yuklenen, $foto_hatalari] = fotolari_yukle($_FILES['fotolar'] ?? [], $kalan_hak);

        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare(
                'UPDATE ilanlar SET kategori_id = :k, baslik = :b, aciklama = :a, fiyat = :f,
                        durum = :d, sehir = :s, pazarlik = :p
                 WHERE id = :id'
            );
            $st->execute([
                ':k' => $v['kategori_id'], ':b' => $v['baslik'], ':a' => $v['aciklama'], ':f' => $v['fiyat'],
                ':d' => $v['durum'], ':s' => $v['sehir'], ':p' => $v['pazarlik'], ':id' => $id,
            ]);

            if ($silinecek) {
                $yer = implode(',', array_fill(0, count($silinecek), '?'));
                $pdo->prepare("DELETE FROM ilan_fotograflari WHERE ilan_id = ? AND id IN ($yer)")
                    ->execute(array_merge([$id], $silinecek));
            }

            // 3) Kapak seçimi
            $kapak_id = (int)($_POST['kapak_id'] ?? 0);
            if ($kapak_id && in_array($kapak_id, $foto_idleri, true) && !in_array($kapak_id, $silinecek, true)) {
                $pdo->prepare('UPDATE ilan_fotograflari SET kapak = (id = :k) WHERE ilan_id = :i')
                    ->execute([':k' => $kapak_id, ':i' => $id]);
            } else {
                // Kapak silindiyse kalanlardan ilkini kapak yap
                $pdo->prepare('UPDATE ilan_fotograflari SET kapak = 0 WHERE ilan_id = :i')->execute([':i' => $id]);
                $pdo->prepare('UPDATE ilan_fotograflari SET kapak = 1 WHERE ilan_id = :i ORDER BY sira LIMIT 1')->execute([':i' => $id]);
            }
            fotolari_ilana_ekle($id, $yuklenen);
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            array_map('foto_dosyasini_sil', $yuklenen);
            throw $ex;
        }
        array_map('foto_dosyasini_sil', $silinen_dosyalar);

        foreach ($foto_hatalari as $fh) {
            flash('uyari', $fh);
        }
        flash('basari', 'İlan güncellendi.');
        yonlendir(url('ilan.php?id=' . $id));
    }
}

$sayfa_basligi = 'İlanı Düzenle';
$buton_metni = 'Değişiklikleri kaydet';
require __DIR__ . '/includes/header.php';
?>
<div class="dar">
    <a class="geri" href="<?= e(url('ilan.php?id=' . $id)) ?>">← İlana dön</a>
    <h1>İlanı düzenle</h1>
    <?php include __DIR__ . '/includes/ilan_form.php'; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
