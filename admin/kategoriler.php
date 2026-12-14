<?php
/** Admin: kategori CRUD (ekle, listele, güncelle, sil) */
require_once __DIR__ . '/../includes/functions.php';
admin_gerekli();

$hatalar = [];
$duzenlenen = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $islem = (string)($_POST['islem'] ?? '');
    $id = (int)($_POST['id'] ?? 0);

    if ($islem === 'kaydet') {
        $ad = metin('ad', 60);
        $ikon = metin('ikon', 10) ?: '📦';
        $sira = (int)($_POST['sira'] ?? 0);

        if (mb_strlen($ad) < 2) {
            $hatalar[] = 'Kategori adı en az 2 karakter olmalı.';
        } else {
            $st = db()->prepare('SELECT id FROM kategoriler WHERE ad = :ad AND id <> :id');
            $st->execute([':ad' => $ad, ':id' => $id]);
            if ($st->fetch()) {
                $hatalar[] = 'Bu isimde bir kategori zaten var.';
            }
        }

        if (!$hatalar) {
            if ($id) {
                db()->prepare('UPDATE kategoriler SET ad = :ad, ikon = :ikon, sira = :sira WHERE id = :id')
                    ->execute([':ad' => $ad, ':ikon' => $ikon, ':sira' => $sira, ':id' => $id]);
                flash('basari', 'Kategori güncellendi.');
            } else {
                db()->prepare('INSERT INTO kategoriler (ad, ikon, sira) VALUES (:ad, :ikon, :sira)')
                    ->execute([':ad' => $ad, ':ikon' => $ikon, ':sira' => $sira]);
                flash('basari', 'Kategori eklendi.');
            }
            yonlendir(url('admin/kategoriler.php'));
        }
        $duzenlenen = ['id' => $id, 'ad' => $ad, 'ikon' => $ikon, 'sira' => $sira];
    } elseif ($islem === 'sil') {
        $st = db()->prepare('SELECT COUNT(*) FROM ilanlar WHERE kategori_id = :id');
        $st->execute([':id' => $id]);
        if ((int)$st->fetchColumn() > 0) {
            flash('hata', 'Bu kategoride ilanlar var. Önce ilanları başka kategoriye taşıyın veya silin.');
        } else {
            db()->prepare('DELETE FROM kategoriler WHERE id = :id')->execute([':id' => $id]);
            flash('basari', 'Kategori silindi.');
        }
        yonlendir(url('admin/kategoriler.php'));
    }
}

if (!$duzenlenen && isset($_GET['duzenle'])) {
    $st = db()->prepare('SELECT * FROM kategoriler WHERE id = :id');
    $st->execute([':id' => (int)$_GET['duzenle']]);
    $duzenlenen = $st->fetch() ?: null;
}
$duzenlenen ??= ['id' => 0, 'ad' => '', 'ikon' => '📦', 'sira' => 0];

$kategoriler = db()->query(
    'SELECT k.*, COUNT(i.id) AS ilan_sayisi
     FROM kategoriler k LEFT JOIN ilanlar i ON i.kategori_id = k.id
     GROUP BY k.id ORDER BY k.sira, k.ad'
)->fetchAll();

$sayfa_basligi = 'Kategori Yönetimi';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>
<div class="admin-iki">
    <section class="kutu">
        <h2>Kategoriler</h2>
        <table class="tablo">
            <thead><tr><th>Sıra</th><th>Kategori</th><th>İlan</th><th>İşlem</th></tr></thead>
            <tbody>
            <?php foreach ($kategoriler as $k): ?>
                <tr>
                    <td><?= (int)$k['sira'] ?></td>
                    <td><?= e($k['ikon'] . ' ' . $k['ad']) ?></td>
                    <td><?= (int)$k['ilan_sayisi'] ?></td>
                    <td>
                        <form method="post" class="islem-satiri">
                            <?= csrf_input() ?>
                            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                            <a class="btn btn-kucuk" href="<?= e(url('admin/kategoriler.php?duzenle=' . (int)$k['id'])) ?>">Düzenle</a>
                            <button class="btn btn-kucuk btn-tehlike" name="islem" value="sil" data-onay="Kategori silinsin mi?">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="kutu">
        <h2><?= $duzenlenen['id'] ? 'Kategoriyi düzenle' : 'Yeni kategori' ?></h2>
        <?php if ($hatalar): ?>
            <div class="flash flash-hata"><ul><?php foreach ($hatalar as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post">
            <?= csrf_input() ?>
            <input type="hidden" name="islem" value="kaydet">
            <input type="hidden" name="id" value="<?= (int)$duzenlenen['id'] ?>">
            <label>Ad<input name="ad" required maxlength="60" value="<?= e($duzenlenen['ad']) ?>"></label>
            <div class="iki-sutun">
                <label>İkon (emoji)<input name="ikon" maxlength="10" value="<?= e($duzenlenen['ikon']) ?>"></label>
                <label>Sıra<input type="number" name="sira" value="<?= (int)$duzenlenen['sira'] ?>"></label>
            </div>
            <button class="btn btn-vurgu"><?= $duzenlenen['id'] ? 'Güncelle' : 'Ekle' ?></button>
            <?php if ($duzenlenen['id']): ?>
                <a class="btn btn-hafif" href="<?= e(url('admin/kategoriler.php')) ?>">Vazgeç</a>
            <?php endif; ?>
        </form>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
