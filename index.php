<?php
/**
 * Ana sayfa: ilan listeleme + filtreleme (READ)
 * Filtreler: kelime, kategori, şehir, fiyat aralığı, sıralama, sayfalama
 */
require_once __DIR__ . '/includes/functions.php';

$q        = trim((string)($_GET['q'] ?? ''));
$kategori = (int)($_GET['kategori'] ?? 0);
$sehir    = (string)($_GET['sehir'] ?? '');
$min      = ($_GET['min'] ?? '') !== '' ? max(0, (float)$_GET['min']) : null;
$max      = ($_GET['max'] ?? '') !== '' ? max(0, (float)$_GET['max']) : null;
$sirala   = (string)($_GET['sirala'] ?? 'yeni');
$sayfa    = max(1, (int)($_GET['sayfa'] ?? 1));

// Sıralama beyaz listesi (ORDER BY'a kullanıcı verisi asla doğrudan girmez)
$siralamalar = [
    'yeni'       => 'i.olusturma DESC',
    'ucuz'       => 'i.fiyat ASC',
    'pahali'     => 'i.fiyat DESC',
    'populer'    => 'i.goruntulenme DESC',
];
$order = $siralamalar[$sirala] ?? $siralamalar['yeni'];

$kosullar = ["i.yayin_durumu = 'yayinda'"];
$p = [];
if ($q !== '') {
    $kosullar[] = '(i.baslik LIKE :q1 OR i.aciklama LIKE :q2)';
    $p[':q1'] = $p[':q2'] = '%' . $q . '%';
}
if ($kategori > 0) {
    $kosullar[] = 'i.kategori_id = :kat';
    $p[':kat'] = $kategori;
}
if ($sehir !== '' && in_array($sehir, SEHIRLER, true)) {
    $kosullar[] = 'i.sehir = :sehir';
    $p[':sehir'] = $sehir;
}
if ($min !== null) {
    $kosullar[] = 'i.fiyat >= :min';
    $p[':min'] = $min;
}
if ($max !== null) {
    $kosullar[] = 'i.fiyat <= :max';
    $p[':max'] = $max;
}
$where = 'WHERE ' . implode(' AND ', $kosullar);

$st = db()->prepare("SELECT COUNT(*) FROM ilanlar i $where");
$st->execute($p);
$toplam = (int)$st->fetchColumn();
$sayfa_sayisi = max(1, (int)ceil($toplam / SAYFA_BASINA_ILAN));
$sayfa = min($sayfa, $sayfa_sayisi);
$offset = ($sayfa - 1) * SAYFA_BASINA_ILAN;

$sql = "SELECT i.id, i.baslik, i.fiyat, i.sehir, i.olusturma, i.yayin_durumu, k.ad AS kategori_ad,
               (SELECT f.dosya FROM ilan_fotograflari f WHERE f.ilan_id = i.id ORDER BY f.kapak DESC, f.sira LIMIT 1) AS kapak
        FROM ilanlar i
        JOIN kategoriler k ON k.id = i.kategori_id
        $where
        ORDER BY $order
        LIMIT :lim OFFSET :off";
$st = db()->prepare($sql);
foreach ($p as $k => $v) {
    $st->bindValue($k, $v);
}
$st->bindValue(':lim', SAYFA_BASINA_ILAN, PDO::PARAM_INT);
$st->bindValue(':off', $offset, PDO::PARAM_INT);
$st->execute();
$ilanlar = $st->fetchAll();

$filtre_aktif = $q !== '' || $kategori || $sehir !== '' || $min !== null || $max !== null;

/** Mevcut filtreleri koruyarak sayfa linki üretir */
function sayfa_link(int $s): string
{
    $g = $_GET;
    $g['sayfa'] = $s;
    return url('index.php?' . http_build_query($g));
}

require __DIR__ . '/includes/header.php';
?>

<?php if (!$filtre_aktif && $sayfa === 1): ?>
<section class="hero">
    <div>
        <h1>Kullanmadığını <span>devret</span>,<br>ihtiyacını <span>devral</span>.</h1>
        <p>Fotoğraflı ilan ver, kategoriye göre ara, satıcıyla site içinden güvenle mesajlaş.</p>
        <a class="btn btn-vurgu btn-buyuk" href="<?= e(url(giris_yapmis() ? 'ilan-ekle.php' : 'kayit.php')) ?>">Hemen ilan ver</a>
    </div>
    <ol class="hero-adimlar">
        <li><b>📷</b><div><strong>Fotoğrafla</strong><span>6 fotoğrafa kadar ekle, kapağını seç.</span></div></li>
        <li><b>🏷️</b><div><strong>Yayınla</strong><span>Kategori, şehir ve fiyatı gir; ilanın anında yayında.</span></div></li>
        <li><b>💬</b><div><strong>Anlaş</strong><span>Numara paylaşmadan site içinden mesajlaş.</span></div></li>
    </ol>
</section>
<?php endif; ?>

<nav class="kategori-serit" aria-label="Kategoriler">
    <a href="<?= e(url('index.php')) ?>" class="<?= !$kategori ? 'aktif' : '' ?>">🔎 Tümü</a>
    <?php foreach (kategoriler() as $kat): ?>
        <a href="<?= e(url('index.php?kategori=' . (int)$kat['id'])) ?>"
           class="<?= $kategori === (int)$kat['id'] ? 'aktif' : '' ?>">
            <?= e($kat['ikon']) ?> <?= e($kat['ad']) ?>
        </a>
    <?php endforeach; ?>
</nav>

<div class="liste-duzen">
    <aside class="filtre">
        <form method="get" action="<?= e(url('index.php')) ?>">
            <h2>Filtrele</h2>
            <label>Kelime
                <input type="search" name="q" value="<?= e($q) ?>" placeholder="ör. iPhone">
            </label>
            <label>Kategori
                <select name="kategori">
                    <option value="0">Tüm kategoriler</option>
                    <?php foreach (kategoriler() as $kat): ?>
                        <option value="<?= (int)$kat['id'] ?>" <?= $kategori === (int)$kat['id'] ? 'selected' : '' ?>>
                            <?= e($kat['ad']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Şehir
                <select name="sehir">
                    <option value="">Tüm şehirler</option>
                    <?php foreach (SEHIRLER as $s): ?>
                        <option <?= $sehir === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="iki-sutun">
                <label>Min ₺<input type="number" name="min" min="0" value="<?= e($min ?? '') ?>"></label>
                <label>Max ₺<input type="number" name="max" min="0" value="<?= e($max ?? '') ?>"></label>
            </div>
            <label>Sırala
                <select name="sirala">
                    <option value="yeni"    <?= $sirala === 'yeni' ? 'selected' : '' ?>>En yeni</option>
                    <option value="ucuz"    <?= $sirala === 'ucuz' ? 'selected' : '' ?>>Fiyat: artan</option>
                    <option value="pahali"  <?= $sirala === 'pahali' ? 'selected' : '' ?>>Fiyat: azalan</option>
                    <option value="populer" <?= $sirala === 'populer' ? 'selected' : '' ?>>En çok görüntülenen</option>
                </select>
            </label>
            <button class="btn btn-vurgu tam">Uygula</button>
            <?php if ($filtre_aktif): ?>
                <a class="btn btn-hafif tam" href="<?= e(url('index.php')) ?>">Filtreleri temizle</a>
            <?php endif; ?>
        </form>
    </aside>

    <section>
        <div class="liste-baslik">
            <h2><?= $filtre_aktif ? 'Arama sonuçları' : 'Son ilanlar' ?></h2>
            <span class="soluk"><?= $toplam ?> ilan</span>
        </div>

        <?php if (!$ilanlar): ?>
            <div class="bos">
                <p>Aradığın kriterlere uygun ilan bulunamadı.</p>
                <a class="btn btn-hafif" href="<?= e(url('index.php')) ?>">Tüm ilanlara dön</a>
            </div>
        <?php else: ?>
            <div class="izgara">
                <?php foreach ($ilanlar as $ilan) { include __DIR__ . '/includes/ilan_kart.php'; } ?>
            </div>
        <?php endif; ?>

        <?php if ($sayfa_sayisi > 1): ?>
            <nav class="sayfalama" aria-label="Sayfalar">
                <?php for ($s = 1; $s <= $sayfa_sayisi; $s++): ?>
                    <a href="<?= e(sayfa_link($s)) ?>" class="<?= $s === $sayfa ? 'aktif' : '' ?>"><?= $s ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
