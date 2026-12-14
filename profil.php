<?php
/** Profil: bilgileri güncelleme + şifre değiştirme */
require_once __DIR__ . '/includes/functions.php';
giris_gerekli();

$uid = kullanici_id();
$st = db()->prepare('SELECT * FROM kullanicilar WHERE id = :id');
$st->execute([':id' => $uid]);
$hesap = $st->fetch();
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $islem = $_POST['islem'] ?? '';

    if ($islem === 'bilgi') {
        $ad = metin('ad_soyad', 100);
        $tel = preg_replace('/\D/', '', metin('telefon', 20));
        $sehir = metin('sehir', 50);

        if (mb_strlen($ad) < 3) $hatalar[] = 'Ad soyad en az 3 karakter olmalı.';
        if ($tel !== '' && !preg_match('/^0?5\d{9}$/', $tel)) $hatalar[] = 'Telefon 05XX XXX XX XX biçiminde olmalı.';
        if ($sehir !== '' && !in_array($sehir, SEHIRLER, true)) $hatalar[] = 'Listeden bir şehir seçin.';

        if (!$hatalar) {
            db()->prepare('UPDATE kullanicilar SET ad_soyad = :a, telefon = :t, sehir = :s WHERE id = :id')
                ->execute([':a' => $ad, ':t' => $tel ?: null, ':s' => $sehir ?: null, ':id' => $uid]);
            $_SESSION['kullanici']['ad_soyad'] = $ad;
            flash('basari', 'Bilgilerin güncellendi.');
            yonlendir(url('profil.php'));
        }
    } elseif ($islem === 'sifre') {
        $eski = (string)($_POST['eski'] ?? '');
        $yeni = (string)($_POST['yeni'] ?? '');
        if (!password_verify($eski, $hesap['sifre'])) $hatalar[] = 'Mevcut şifren hatalı.';
        if (strlen($yeni) < 8 || !preg_match('/[A-Za-z]/', $yeni) || !preg_match('/\d/', $yeni)) $hatalar[] = 'Yeni şifre en az 8 karakter olmalı ve harf + rakam içermeli.';
        if ($yeni !== ($_POST['yeni2'] ?? '')) $hatalar[] = 'Yeni şifreler eşleşmiyor.';

        if (!$hatalar) {
            db()->prepare('UPDATE kullanicilar SET sifre = :s WHERE id = :id')
                ->execute([':s' => password_hash($yeni, PASSWORD_DEFAULT), ':id' => $uid]);
            session_regenerate_id(true);
            flash('basari', 'Şifren değiştirildi.');
            yonlendir(url('profil.php'));
        }
    }
}

$sayfa_basligi = 'Profilim';
require __DIR__ . '/includes/header.php';
?>
<div class="dar">
    <h1>Profilim</h1>
    <?php if ($hatalar): ?>
        <div class="flash flash-hata"><ul><?php foreach ($hatalar as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" class="kutu">
        <?= csrf_input() ?>
        <input type="hidden" name="islem" value="bilgi">
        <h2>Hesap bilgileri</h2>
        <label>E-posta<input value="<?= e($hesap['email']) ?>" disabled></label>
        <label>Ad Soyad<input name="ad_soyad" required value="<?= e($hesap['ad_soyad']) ?>"></label>
        <div class="iki-sutun">
            <label>Telefon<input name="telefon" value="<?= e($hesap['telefon']) ?>"></label>
            <label>Şehir
                <select name="sehir">
                    <option value="">Seçiniz</option>
                    <?php foreach (SEHIRLER as $s): ?><option <?= $hesap['sehir'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
            </label>
        </div>
        <button class="btn btn-vurgu">Kaydet</button>
    </form>

    <form method="post" class="kutu">
        <?= csrf_input() ?>
        <input type="hidden" name="islem" value="sifre">
        <h2>Şifre değiştir</h2>
        <label>Mevcut şifre<input type="password" name="eski" required autocomplete="current-password"></label>
        <label>Yeni şifre<input type="password" name="yeni" required minlength="8" autocomplete="new-password"></label>
        <label>Yeni şifre (tekrar)<input type="password" name="yeni2" required minlength="8" autocomplete="new-password"></label>
        <button class="btn btn-hafif">Şifreyi değiştir</button>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
