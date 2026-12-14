<?php
/** İlan ekleme (CREATE) */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ilan_islem.php';
giris_gerekli();

$v = ['baslik' => '', 'aciklama' => '', 'fiyat' => '', 'kategori_id' => 0, 'durum' => 'iyi', 'sehir' => '', 'pazarlik' => 1];
$hatalar = [];

// Şehri kullanıcının profilinden önceden doldur
$st = db()->prepare('SELECT sehir FROM kullanicilar WHERE id = :id');
$st->execute([':id' => kullanici_id()]);
$v['sehir'] = (string)$st->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    [$v, $hatalar] = ilan_verisini_dogrula();

    if (!$hatalar) {
        [$yuklenen, $foto_hatalari] = fotolari_yukle($_FILES['fotolar'] ?? [], MAX_FOTO);
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare(
                'INSERT INTO ilanlar (kullanici_id, kategori_id, baslik, aciklama, fiyat, durum, sehir, pazarlik)
                 VALUES (:u, :k, :b, :a, :f, :d, :s, :p)'
            );
            $st->execute([
                ':u' => kullanici_id(), ':k' => $v['kategori_id'], ':b' => $v['baslik'], ':a' => $v['aciklama'],
                ':f' => $v['fiyat'], ':d' => $v['durum'], ':s' => $v['sehir'], ':p' => $v['pazarlik'],
            ]);
            $ilan_id = (int)$pdo->lastInsertId();
            fotolari_ilana_ekle($ilan_id, $yuklenen);
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            array_map('foto_dosyasini_sil', $yuklenen);
            throw $ex;
        }

        foreach ($foto_hatalari as $fh) {
            flash('uyari', $fh);
        }
        flash('basari', 'İlanın yayında! 🎉');
        yonlendir(url('ilan.php?id=' . $ilan_id));
    }
}

$sayfa_basligi = 'İlan Ver';
$buton_metni = 'İlanı yayınla';
require __DIR__ . '/includes/header.php';
?>
<div class="dar">
    <h1>Yeni ilan ver</h1>
    <p class="soluk">Net fotoğraflar ve dürüst bir açıklama ilanının daha hızlı satılmasını sağlar.</p>
    <?php include __DIR__ . '/includes/ilan_form.php'; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
