<?php
/**
 * Ortak yardımcı fonksiyonlar: oturum, yetki, güvenlik (XSS/CSRF), flash mesaj, dosya yükleme.
 */
require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

/* ---------------- XSS ---------------- */

/** Ekrana basılan her kullanıcı verisi bundan geçer. */
function e($deger): string
{
    return htmlspecialchars((string)$deger, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_dogrula(): void
{
    $gelen = $_POST['csrf'] ?? '';
    if (!is_string($gelen) || !hash_equals(csrf_token(), $gelen)) {
        http_response_code(419);
        exit('Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar deneyin.');
    }
}

/* ---------------- Oturum & yetki ---------------- */

function giris_yapmis(): bool
{
    return isset($_SESSION['kullanici']);
}

function aktif_kullanici(): ?array
{
    return $_SESSION['kullanici'] ?? null;
}

function kullanici_id(): int
{
    return (int)($_SESSION['kullanici']['id'] ?? 0);
}

function admin_mi(): bool
{
    return ($_SESSION['kullanici']['rol'] ?? '') === 'admin';
}

function giris_gerekli(): void
{
    if (!giris_yapmis()) {
        flash('uyari', 'Bu sayfayı görmek için giriş yapmalısınız.');
        yonlendir(url('giris.php?donus=' . urlencode($_SERVER['REQUEST_URI'] ?? '')));
    }
}

function admin_gerekli(): void
{
    giris_gerekli();
    if (!admin_mi()) {
        http_response_code(403);
        exit('Bu alana yalnızca yöneticiler erişebilir.');
    }
}

function oturum_ac(array $k): void
{
    session_regenerate_id(true); // session fixation koruması
    $_SESSION['kullanici'] = [
        'id'       => (int)$k['id'],
        'ad_soyad' => $k['ad_soyad'],
        'email'    => $k['email'],
        'rol'      => $k['rol'],
    ];
}

/* ---------------- Yönlendirme & URL ---------------- */

/** Proje alt klasörde (ör. localhost/devral) çalışsa bile doğru kök URL'yi üretir. */
function url(string $yol = ''): string
{
    static $kok = null;
    if ($kok === null) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
        $dir = rtrim(dirname($script), '/');
        if (substr($dir, -6) === '/admin') {
            $dir = substr($dir, 0, -6);
        }
        $kok = $dir . '/';
    }
    return $kok . ltrim($yol, '/');
}

function yonlendir(string $hedef): void
{
    header('Location: ' . $hedef);
    exit;
}

/** Açık yönlendirmeyi engeller: yalnızca site içi yollar kabul edilir. */
function guvenli_donus(?string $donus, string $varsayilan): string
{
    if ($donus && str_starts_with($donus, '/') && !str_starts_with($donus, '//')) {
        return $donus;
    }
    return $varsayilan;
}

/* ---------------- Flash mesaj ---------------- */

function flash(string $tur, string $mesaj): void
{
    $_SESSION['flash'][] = ['tur' => $tur, 'mesaj' => $mesaj];
}

function flash_goster(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $html = '';
    foreach ($_SESSION['flash'] as $f) {
        $html .= '<div class="flash flash-' . e($f['tur']) . '" role="status">' . e($f['mesaj']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/* ---------------- Biçimlendirme ---------------- */

function fiyat($tutar): string
{
    return number_format((float)$tutar, 0, ',', '.') . ' ₺';
}

function zaman_once(string $tarih): string
{
    $fark = time() - strtotime($tarih);
    if ($fark < 60)      return 'az önce';
    if ($fark < 3600)    return floor($fark / 60) . ' dk önce';
    if ($fark < 86400)   return floor($fark / 3600) . ' saat önce';
    if ($fark < 604800)  return floor($fark / 86400) . ' gün önce';
    return date('d.m.Y', strtotime($tarih));
}

function durum_etiketi(string $durum): string
{
    return [
        'sifir_ayarinda' => 'Sıfır ayarında',
        'az_kullanilmis' => 'Az kullanılmış',
        'iyi'            => 'İyi durumda',
        'yipranmis'      => 'Yıpranmış',
    ][$durum] ?? $durum;
}

function yayin_etiketi(string $d): string
{
    return ['yayinda' => 'Yayında', 'satildi' => 'Satıldı', 'pasif' => 'Pasif'][$d] ?? $d;
}

const DURUMLAR = ['sifir_ayarinda', 'az_kullanilmis', 'iyi', 'yipranmis'];

const SEHIRLER = ['Adana','Ankara','Antalya','Bursa','Diyarbakır','Erzurum','Eskişehir','Gaziantep',
    'İstanbul','İzmir','Kayseri','Kocaeli','Konya','Malatya','Mersin','Samsun','Sakarya','Trabzon','Van','Diğer'];

function foto_url(?string $dosya): string
{
    return $dosya ? url(UPLOAD_URL . $dosya) : url('assets/img/foto-yok.svg');
}

/* ---------------- Doğrulama ---------------- */

function metin(string $anahtar, int $max = 255): string
{
    $v = trim((string)($_POST[$anahtar] ?? ''));
    return mb_substr($v, 0, $max);
}

/* ---------------- Fotoğraf yükleme ---------------- */

/**
 * $_FILES['fotolar'] dizisini doğrular ve kaydeder.
 * - Uzantıya değil gerçek MIME türüne (finfo) bakılır
 * - getimagesize ile gerçekten resim olduğu teyit edilir
 * - Dosya adı rastgele üretilir (kullanıcı adı asla kullanılmaz)
 * @return array{0: string[], 1: string[]}  [kaydedilen dosya adları, hata mesajları]
 */
function fotolari_yukle(array $files, int $kalan_hak): array
{
    $izinli = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $kaydedilen = [];
    $hatalar = [];

    if (empty($files['name']) || !is_array($files['name'])) {
        return [$kaydedilen, $hatalar];
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);

    foreach ($files['name'] as $i => $ad) {
        if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (count($kaydedilen) >= $kalan_hak) {
            $hatalar[] = 'En fazla ' . MAX_FOTO . ' fotoğraf yükleyebilirsiniz; fazlası alınmadı.';
            break;
        }
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            $hatalar[] = e($ad) . ': yükleme hatası.';
            continue;
        }
        if ($files['size'][$i] > MAX_FOTO_BOYUT) {
            $hatalar[] = e($ad) . ': dosya 3 MB sınırını aşıyor.';
            continue;
        }
        $mime = $finfo->file($files['tmp_name'][$i]);
        if (!isset($izinli[$mime]) || @getimagesize($files['tmp_name'][$i]) === false) {
            $hatalar[] = e($ad) . ': yalnızca JPG, PNG veya WEBP yüklenebilir.';
            continue;
        }
        $yeni = bin2hex(random_bytes(12)) . '.' . $izinli[$mime];
        if (move_uploaded_file($files['tmp_name'][$i], UPLOAD_DIR . $yeni)) {
            $kaydedilen[] = $yeni;
        } else {
            $hatalar[] = e($ad) . ': dosya kaydedilemedi.';
        }
    }
    return [$kaydedilen, $hatalar];
}

function foto_dosyasini_sil(string $dosya): void
{
    $yol = UPLOAD_DIR . basename($dosya);
    if (is_file($yol)) {
        @unlink($yol);
    }
}

/* ---------------- Sık kullanılan sorgular ---------------- */

function okunmamis_mesaj_sayisi(): int
{
    if (!giris_yapmis()) {
        return 0;
    }
    $st = db()->prepare(
        'SELECT COUNT(*) FROM mesajlar m
         JOIN konusmalar k ON k.id = m.konusma_id
         WHERE m.okundu = 0 AND m.gonderen_id <> :u1
           AND (k.alici_id = :u2 OR k.satici_id = :u3)'
    );
    $uid = kullanici_id();
    $st->execute([':u1' => $uid, ':u2' => $uid, ':u3' => $uid]);
    return (int)$st->fetchColumn();
}

function kategoriler(): array
{
    static $liste = null;
    if ($liste === null) {
        $liste = db()->query('SELECT * FROM kategoriler ORDER BY sira, ad')->fetchAll();
    }
    return $liste;
}
