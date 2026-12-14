<?php
require_once __DIR__ . '/includes/functions.php';

if (giris_yapmis()) {
    yonlendir(url('index.php'));
}

$hata = '';
$email = '';
$donus = (string)($_GET['donus'] ?? $_POST['donus'] ?? '');

// Basit kaba kuvvet koruması: 5 hatalı denemede 5 dakika bekleme
$_SESSION['giris_deneme'] ??= ['sayi' => 0, 'zaman' => 0];
$kilitli = $_SESSION['giris_deneme']['sayi'] >= 5 && time() - $_SESSION['giris_deneme']['zaman'] < 300;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $email = mb_strtolower(metin('email', 150));
    $sifre = (string)($_POST['sifre'] ?? '');

    if ($kilitli) {
        $hata = 'Çok fazla hatalı deneme yapıldı. Lütfen birkaç dakika sonra tekrar deneyin.';
    } else {
        $st = db()->prepare('SELECT * FROM kullanicilar WHERE email = :e LIMIT 1');
        $st->execute([':e' => $email]);
        $k = $st->fetch();

        if ($k && password_verify($sifre, $k['sifre'])) {
            if (!$k['aktif']) {
                $hata = 'Hesabınız yönetici tarafından askıya alınmış.';
            } else {
                // Gerekirse hash'i güncel algoritmaya yükselt
                if (password_needs_rehash($k['sifre'], PASSWORD_DEFAULT)) {
                    db()->prepare('UPDATE kullanicilar SET sifre = :s WHERE id = :id')
                        ->execute([':s' => password_hash($sifre, PASSWORD_DEFAULT), ':id' => $k['id']]);
                }
                $_SESSION['giris_deneme'] = ['sayi' => 0, 'zaman' => 0];
                oturum_ac($k);
                flash('basari', 'Tekrar hoş geldin, ' . $k['ad_soyad'] . '!');
                $varsayilan = $k['rol'] === 'admin' ? url('admin/index.php') : url('index.php');
                yonlendir(guvenli_donus($donus, $varsayilan));
            }
        } else {
            $_SESSION['giris_deneme']['sayi']++;
            $_SESSION['giris_deneme']['zaman'] = time();
            $hata = 'E-posta veya şifre hatalı.';
        }
    }
}

$sayfa_basligi = 'Giriş Yap';
require __DIR__ . '/includes/header.php';
?>
<div class="form-kutu">
    <h1>Giriş yap</h1>
    <?php if ($hata): ?><div class="flash flash-hata"><?= e($hata) ?></div><?php endif; ?>

    <form method="post" novalidate>
        <?= csrf_input() ?>
        <input type="hidden" name="donus" value="<?= e($donus) ?>">
        <label>E-posta<input type="email" name="email" required value="<?= e($email) ?>" autocomplete="email"></label>
        <label>Şifre<input type="password" name="sifre" required autocomplete="current-password"></label>
        <button class="btn btn-vurgu tam">Giriş yap</button>
    </form>
    <p class="form-alt">Hesabın yok mu? <a href="<?= e(url('kayit.php')) ?>">Kayıt ol</a></p>

    <details class="demo-bilgi">
        <summary>Demo hesaplar</summary>
        <p>Admin: <code>admin@devral.com</code> / <code>Admin123!</code><br>
           Kullanıcı: <code>ayse@devral.com</code> / <code>Demo123!</code></p>
    </details>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
