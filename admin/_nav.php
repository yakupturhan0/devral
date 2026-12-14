<?php if (!function_exists('e')) { exit; } $aktif_sayfa = basename($_SERVER['SCRIPT_NAME']); ?>
<nav class="admin-nav">
    <span class="admin-rozet">Yönetim Paneli</span>
    <a href="<?= e(url('admin/index.php')) ?>" class="<?= $aktif_sayfa === 'index.php' ? 'aktif' : '' ?>">📊 Özet</a>
    <a href="<?= e(url('admin/ilanlar.php')) ?>" class="<?= $aktif_sayfa === 'ilanlar.php' ? 'aktif' : '' ?>">📋 İlanlar</a>
    <a href="<?= e(url('admin/kullanicilar.php')) ?>" class="<?= $aktif_sayfa === 'kullanicilar.php' ? 'aktif' : '' ?>">👥 Kullanıcılar</a>
    <a href="<?= e(url('admin/kategoriler.php')) ?>" class="<?= $aktif_sayfa === 'kategoriler.php' ? 'aktif' : '' ?>">🏷️ Kategoriler</a>
</nav>
