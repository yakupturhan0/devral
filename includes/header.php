<?php
/** @var string $sayfa_basligi */
$sayfa_basligi = isset($sayfa_basligi) ? $sayfa_basligi . ' · ' . SITE_ADI : SITE_ADI . ' · ' . SITE_SLOGAN;
$_ust_kullanici = aktif_kullanici();
$okunmamis = okunmamis_mesaj_sayisi();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($sayfa_basligi) ?></title>
    <link rel="icon" href="<?= e(url('assets/img/logo.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="ust">
    <div class="kap ust-ic">
        <a href="<?= e(url('index.php')) ?>" class="logo">
            <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" width="30" height="30">
            <span>devr<b>al</b></span>
        </a>

        <form action="<?= e(url('index.php')) ?>" method="get" class="ust-arama" role="search">
            <input type="search" name="q" placeholder="Ne arıyorsun? (ör. bisiklet, monitör)"
                   value="<?= e($_GET['q'] ?? '') ?>" aria-label="İlan ara">
            <button type="submit">Ara</button>
        </form>

        <nav class="ust-menu">
            <?php if ($_ust_kullanici): ?>
                <a href="<?= e(url('ilan-ekle.php')) ?>" class="btn btn-vurgu">+ İlan Ver</a>
                <a href="<?= e(url('mesajlar.php')) ?>" class="menu-link">
                    Mesajlar<?php if ($okunmamis): ?><span class="rozet"><?= $okunmamis ?></span><?php endif; ?>
                </a>
                <details class="hesap">
                    <summary><?= e(mb_substr($_ust_kullanici['ad_soyad'], 0, 1)) ?></summary>
                    <div class="hesap-menu">
                        <strong><?= e($_ust_kullanici['ad_soyad']) ?></strong>
                        <a href="<?= e(url('ilanlarim.php')) ?>">İlanlarım</a>
                        <a href="<?= e(url('favoriler.php')) ?>">Favorilerim</a>
                        <a href="<?= e(url('profil.php')) ?>">Profilim</a>
                        <?php if (admin_mi()): ?>
                            <a href="<?= e(url('admin/index.php')) ?>">Yönetim Paneli</a>
                        <?php endif; ?>
                        <a href="<?= e(url('cikis.php')) ?>">Çıkış yap</a>
                    </div>
                </details>
            <?php else: ?>
                <a href="<?= e(url('giris.php')) ?>" class="menu-link">Giriş</a>
                <a href="<?= e(url('kayit.php')) ?>" class="btn btn-vurgu">Kayıt Ol</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="kap ana">
    <?= flash_goster() ?>
