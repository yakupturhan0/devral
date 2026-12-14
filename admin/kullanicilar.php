<?php
/** Admin: kullanıcı yönetimi - rol değiştirme, askıya alma, silme */
require_once __DIR__ . '/../includes/functions.php';
admin_gerekli();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $hedef = (int)($_POST['id'] ?? 0);
    $islem = (string)($_POST['islem'] ?? '');

    if ($hedef === kullanici_id()) {
        flash('hata', 'Kendi hesabınız üzerinde bu işlemi yapamazsınız.');
    } else {
        switch ($islem) {
            case 'aktif':
                db()->prepare('UPDATE kullanicilar SET aktif = 1 - aktif WHERE id = :id')->execute([':id' => $hedef]);
                flash('basari', 'Hesap durumu güncellendi.');
                break;
            case 'rol':
                db()->prepare("UPDATE kullanicilar SET rol = IF(rol = 'admin', 'kullanici', 'admin') WHERE id = :id")->execute([':id' => $hedef]);
                flash('basari', 'Kullanıcı rolü güncellendi.');
                break;
            case 'sil':
                $st = db()->prepare('SELECT f.dosya FROM ilan_fotograflari f JOIN ilanlar i ON i.id = f.ilan_id WHERE i.kullanici_id = :id');
                $st->execute([':id' => $hedef]);
                $dosyalar = $st->fetchAll(PDO::FETCH_COLUMN);
                db()->prepare('DELETE FROM kullanicilar WHERE id = :id')->execute([':id' => $hedef]);
                array_map('foto_dosyasini_sil', $dosyalar);
                flash('basari', 'Kullanıcı ve tüm ilanları silindi.');
                break;
        }
    }
    yonlendir(url('admin/kullanicilar.php'));
}

$q = trim((string)($_GET['q'] ?? ''));
$p = [];
$where = '';
if ($q !== '') {
    $where = 'WHERE u.ad_soyad LIKE :q1 OR u.email LIKE :q2';
    $p[':q1'] = $p[':q2'] = '%' . $q . '%';
}
$st = db()->prepare(
    "SELECT u.*,
            (SELECT COUNT(*) FROM ilanlar i WHERE i.kullanici_id = u.id) AS ilan_sayisi,
            (SELECT COUNT(*) FROM mesajlar m WHERE m.gonderen_id = u.id) AS mesaj_sayisi
     FROM kullanicilar u $where ORDER BY u.olusturma DESC"
);
$st->execute($p);
$kullanicilar = $st->fetchAll();

$sayfa_basligi = 'Kullanıcı Yönetimi';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>
<form method="get" class="arac-cubugu">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Ad veya e-posta ara">
    <button class="btn btn-vurgu">Ara</button>
    <span class="soluk"><?= count($kullanicilar) ?> kullanıcı</span>
</form>

<div class="tablo-sarmal">
    <table class="tablo">
        <thead><tr><th>#</th><th>Kullanıcı</th><th>Şehir</th><th>Rol</th><th>Durum</th><th>İlan / Mesaj</th><th>Kayıt</th><th>İşlem</th></tr></thead>
        <tbody>
        <?php foreach ($kullanicilar as $u): $ben = (int)$u['id'] === kullanici_id(); ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><strong><?= e($u['ad_soyad']) ?></strong><br><span class="soluk"><?= e($u['email']) ?></span></td>
                <td><?= e($u['sehir'] ?? '-') ?></td>
                <td><span class="durum <?= $u['rol'] === 'admin' ? 'durum-admin' : '' ?>"><?= $u['rol'] === 'admin' ? 'Admin' : 'Kullanıcı' ?></span></td>
                <td><span class="durum <?= $u['aktif'] ? 'durum-yayinda' : 'durum-pasif' ?>"><?= $u['aktif'] ? 'Aktif' : 'Askıda' ?></span></td>
                <td><?= (int)$u['ilan_sayisi'] ?> / <?= (int)$u['mesaj_sayisi'] ?></td>
                <td class="soluk"><?= e(date('d.m.Y', strtotime($u['olusturma']))) ?></td>
                <td>
                    <?php if ($ben): ?>
                        <span class="soluk">(siz)</span>
                    <?php else: ?>
                        <form method="post" class="islem-satiri">
                            <?= csrf_input() ?>
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <button class="btn btn-kucuk" name="islem" value="aktif"><?= $u['aktif'] ? 'Askıya al' : 'Aktifleştir' ?></button>
                            <button class="btn btn-kucuk" name="islem" value="rol" data-onay="Kullanıcının rolü değiştirilecek. Emin misiniz?"><?= $u['rol'] === 'admin' ? 'Kullanıcı yap' : 'Admin yap' ?></button>
                            <button class="btn btn-kucuk btn-tehlike" name="islem" value="sil" data-onay="Kullanıcı, tüm ilanları ve mesajlarıyla birlikte silinecek. Emin misiniz?">Sil</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
