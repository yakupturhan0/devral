<?php
require_once __DIR__ . '/includes/functions.php';

if (giris_yapmis()) {
    yonlendir(url('index.php'));
}

$hatalar = [];
$veri = ['ad_soyad' => '', 'email' => '', 'telefon' => '', 'sehir' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();

    $veri['ad_soyad'] = metin('ad_soyad', 100);
    $veri['email']    = mb_strtolower(metin('email', 150));
    $veri['telefon']  = preg_replace('/\D/', '', metin('telefon', 20));
    $veri['sehir']    = metin('sehir', 50);
    $sifre            = (string)($_POST['sifre'] ?? '');
    $sifre2           = (string)($_POST['sifre2'] ?? '');

    if (mb_strlen($veri['ad_soyad']) < 3) {
        $hatalar[] = 'Ad soyad en az 3 karakter olmalı.';
    }
    if (!filter_var($veri['email'], FILTER_VALIDATE_EMAIL)) {
        $hatalar[] = 'Geçerli bir e-posta adresi girin.';
    }
    if ($veri['telefon'] !== '' && !preg_match('/^0?5\d{9}$/', $veri['telefon'])) {
        $hatalar[] = 'Telefon 05XX XXX XX XX biçiminde olmalı.';
    }
    if ($veri['sehir'] !== '' && !in_array($veri['sehir'], SEHIRLER, true)) {
        $hatalar[] = 'Listeden bir şehir seçin.';
    }
    if (strlen($sifre) < 8 || !preg_match('/[A-Za-z]/', $sifre) || !preg_match('/\d/', $sifre)) {
        $hatalar[] = 'Şifre en az 8 karakter olmalı ve harf + rakam içermeli.';
    }
    if ($sifre !== $sifre2) {
        $hatalar[] = 'Şifreler birbiriyle eşleşmiyor.';
    }

    if (!$hatalar) {
        $st = db()->prepare('SELECT id FROM kullanicilar WHERE email = :e');
        $st->execute([':e' => $veri['email']]);
        if ($st->fetch()) {
            $hatalar[] = 'Bu e-posta ile zaten bir hesap var.';
        }
    }

    if (!$hatalar) {
        $st = db()->prepare(
            'INSERT INTO kullanicilar (ad_soyad, email, sifre, telefon, sehir, rol)
             VALUES (:ad, :email, :sifre, :tel, :sehir, \'kullanici\')'
        );
        $st->execute([
            ':ad'    => $veri['ad_soyad'],
            ':email' => $veri['email'],
            ':sifre' => password_hash($sifre, PASSWORD_DEFAULT),
            ':tel'   => $veri['telefon'] ?: null,
            ':sehir' => $veri['sehir'] ?: null,
        ]);
        oturum_ac([
            'id' => db()->lastInsertId(), 'ad_soyad' => $veri['ad_soyad'],
            'email' => $veri['email'], 'rol' => 'kullanici',
        ]);
        flash('basari', 'Hoş geldin! Hesabın oluşturuldu.');
        yonlendir(url('index.php'));
    }
}

$sayfa_basligi = 'Kayıt Ol';
require __DIR__ . '/includes/header.php';
?>
<div class="form-kutu">
    <h1>Hesap oluştur</h1>
    <p class="soluk">İlan vermek ve satıcılarla mesajlaşmak için ücretsiz kayıt ol.</p>

    <?php if ($hatalar): ?>
        <div class="flash flash-hata"><ul><?php foreach ($hatalar as $h): ?><li><?= e($h) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <?= csrf_input() ?>
        <label>Ad Soyad<input name="ad_soyad" required minlength="3" maxlength="100" value="<?= e($veri['ad_soyad']) ?>"></label>
        <label>E-posta<input type="email" name="email" required maxlength="150" value="<?= e($veri['email']) ?>"></label>
        <div class="iki-sutun">
            <label>Telefon (isteğe bağlı)<input name="telefon" maxlength="20" placeholder="05XX..." value="<?= e($veri['telefon']) ?>"></label>
            <label>Şehir
                <select name="sehir">
                    <option value="">Seçiniz</option>
                    <?php foreach (SEHIRLER as $s): ?><option <?= $veri['sehir'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
            </label>
        </div>
        <label>Şifre<input type="password" name="sifre" required minlength="8" autocomplete="new-password"></label>
        <label>Şifre (tekrar)<input type="password" name="sifre2" required minlength="8" autocomplete="new-password"></label>
        <button class="btn btn-vurgu tam">Kayıt ol</button>
    </form>
    <p class="form-alt">Zaten hesabın var mı? <a href="<?= e(url('giris.php')) ?>">Giriş yap</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
