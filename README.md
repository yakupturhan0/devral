# devral · İkinci El Ürün İlan ve Mesajlaşma Platformu

> **Bu proje Dicle Üniversitesi Ergani MYO 2026-2027 Güz Dönemi İnternet Programcılığı 2 dersi kapsamında gerçekleştirilmiştir.**

**Kullanmadığını devret, ihtiyacını devral.**
devral, kullanıcıların fotoğraflı ilan verdiği, kategoriye göre arama yaptığı ve satıcıyla site içinden mesajlaştığı bir ikinci el ürün platformu. Projeyi PHP (PDO) ve MySQL ile geliştirdim.

| | |
|---|---|
| **Öğrenci** | Yakup Turhan · 257040050 |
| **Ders** | E25BP209-1 İnternet Programcılığı – II · Öğr. Gör. Faruk Aksoy |
| **Alan** | E-Ticaret ve Finans |
| **Proje** | İkinci El Ürün İlan ve Mesajlaşma Platformu |
| **Teknolojiler** | PHP 8.1+ (PDO), MySQL / MariaDB, HTML5, CSS3, JavaScript |
| **Web sayfası (GitHub Pages)** | https://yakupturhan0.github.io/devral/ |
| **GitHub reposu** | https://github.com/yakupturhan0/devral |

![Ana sayfa](docs/screenshots/01-ana-sayfa.png)

---

## İçindekiler
1. [Özellikler](#1-özellikler)
2. [Oturum ve yetkilendirme](#2-oturum-ve-yetkilendirme)
3. [CRUD işlemleri](#3-crud-işlemleri)
4. [Veritabanı tasarımı](#4-veritabanı-tasarımı)
5. [Güvenlik ve veri doğrulama](#5-güvenlik-ve-veri-doğrulama)
6. [Kurulum](#6-kurulum)
7. [Demo hesaplar](#7-demo-hesaplar)
8. [GitHub Pages sayfası](#8-github-pages-sayfası)
9. [Proje yapısı](#9-proje-yapısı)
10. [Ekran görüntüleri](#10-ekran-görüntüleri)
11. [Değerlendirme kriterleri eşleşmesi](#11-değerlendirme-kriterleri-eşleşmesi)

---

## 1. Özellikler

### Ziyaretçi (giriş yapmamış)
- Yayındaki ilanları listeleme; **kelime, kategori, şehir ve fiyat aralığı** ile filtreleme
- Fiyata, tarihe ve görüntülenmeye göre sıralama, sayfalama
- İlan detayı, fotoğraf galerisi, benzer ilanlar
- Kayıt olma ve giriş yapma

### Kullanıcı (`kullanici` rolü)
- **İlan ekleme:** en fazla 6 fotoğraf, sürükle-bırak, önizleme, kapak fotoğrafı seçimi
- **İlan düzenleme:** bilgileri güncelleme, fotoğraf ekleme / silme, kapak değiştirme
- **İlan silme**, *Satıldı* / *Yayından kaldır* / *Tekrar yayına al*
- **Satıcıya mesaj gönderme:** ilan bazlı konuşmalar, okundu bilgisi (✓ / ✓✓), okunmamış mesaj rozeti, hazır mesajlar, kendi mesajını silme
- Favorilere ekleme / çıkarma
- Profil bilgilerini ve şifreyi güncelleme
- İlanlarım sayfasında görüntülenme, favori ve mesaj istatistikleri

### Yönetici (`admin` rolü)
- Özet panel: kullanıcı, ilan ve mesaj sayıları, satılan hacim, kategori dağılımı
- Tüm ilanları arama, yayından kaldırma, düzenleme, silme
- Kullanıcıları askıya alma, rol değiştirme (admin yapma / kullanıcı yapma), silme
- Kategoriler için tam CRUD (içinde ilan bulunan kategori silinemez)

---

## 2. Oturum ve yetkilendirme

Giriş sistemini **PHP SESSION** üzerine kurdum. Şifreler veritabanında hiçbir zaman açık metin olarak durmuyor; kayıtta `password_hash()` ile saklanıyor, girişte `password_verify()` ile kontrol ediliyor.

### Akış
1. **Kayıt (`kayit.php`)** – Ad, e-posta, telefon, şehir ve şifre sunucu tarafında doğrulanıyor. E-posta tekrarına izin verilmiyor. Şifre `password_hash($sifre, PASSWORD_DEFAULT)` ile kaydediliyor. Yeni hesap her zaman `kullanici` rolüyle açılıyor.
2. **Giriş (`giris.php`)** – E-posta ile kullanıcı prepared statement ile bulunuyor, şifre `password_verify()` ile kontrol ediliyor. Askıya alınmış hesap giriş yapamıyor. 5 hatalı denemeden sonra 5 dakika bekleme var. Gerekirse eski hash `password_needs_rehash()` ile yenileniyor.
3. **Oturum açma (`oturum_ac()`)** – `session_regenerate_id(true)` ile oturum kimliği yenileniyor (session fixation koruması), kullanıcının `id`, `ad_soyad`, `email` ve `rol` bilgileri `$_SESSION['kullanici']` içine yazılıyor. Çerez `HttpOnly` ve `SameSite=Lax`.
4. **Çıkış (`cikis.php`)** – `$_SESSION` boşaltılıyor, oturum çerezi siliniyor, `session_destroy()` çağrılıyor.

### Roller ve kontroller

```php
// includes/functions.php
function giris_gerekli(): void   // giriş yapmayanı giris.php'ye yönlendirir
function admin_gerekli(): void   // admin olmayana 403 döner
function admin_mi(): bool        // $_SESSION['kullanici']['rol'] === 'admin'
```

| İşlem | Ziyaretçi | Kullanıcı | Admin |
|---|:-:|:-:|:-:|
| İlanları listeleme, arama, filtreleme | ✅ | ✅ | ✅ |
| Kayıt olma / giriş yapma | ✅ | – | – |
| İlan ekleme | ❌ | ✅ | ✅ |
| İlan düzenleme / silme | ❌ | Yalnızca kendi ilanı | Tüm ilanlar |
| Satıcıya mesaj, favori | ❌ | ✅ | ✅ |
| Başkasının konuşmasını okuma | ❌ | ❌ | ❌ |
| Profil ve şifre güncelleme | ❌ | ✅ | ✅ |
| Yönetim paneli (`admin/`) | ❌ | ❌ (403) | ✅ |
| Kullanıcı askıya alma / rol verme / silme | ❌ | ❌ | ✅ |
| Kategori ekleme / düzenleme / silme | ❌ | ❌ | ✅ |

- `admin/` klasöründeki her sayfa `admin_gerekli()` ile başlıyor; normal kullanıcı bu adreslere girerse **403 – Bu alana yalnızca yöneticiler erişebilir** mesajı alıyor.
- `ilan-duzenle.php` ve `ilan-islem.php` ilanın sahibini kontrol ediyor; başkasının ilanını yalnızca admin düzenleyebiliyor veya silebiliyor.
- `sohbet.php` ve `mesaj-gonder.php` yalnızca konuşmanın alıcısına ve satıcısına açık.
- Admin kendi hesabını askıya alamıyor, silemiyor ve rolünü düşüremiyor.

| Giriş | Kayıt ve doğrulama hataları |
|---|---|
| ![](docs/screenshots/10-giris.png) | ![](docs/screenshots/11-kayit.png) |

---

## 3. CRUD işlemleri

Dört modülde ekleme, listeleme, güncelleme ve silme işlemlerinin hepsi çalışıyor. Tüm sorgular PDO prepared statement ile yazıldı.

| Modül | Create (Ekle) | Read (Listele) | Update (Güncelle) | Delete (Sil) |
|---|---|---|---|---|
| **İlanlar** | `ilan-ekle.php` | `index.php` (filtre + sıralama + sayfalama), `ilan.php`, `ilanlarim.php` | `ilan-duzenle.php`, `ilan-islem.php` (satıldı / pasif / yayında) | `ilan-islem.php` |
| **Kategoriler** (admin) | `admin/kategoriler.php` | `admin/kategoriler.php` | `admin/kategoriler.php?duzenle=ID` | `admin/kategoriler.php` |
| **Kullanıcılar** | `kayit.php` | `admin/kullanicilar.php` | `profil.php`, `admin/kullanicilar.php` (rol, askıya alma) | `admin/kullanicilar.php` |
| **Mesajlar** | `mesaj-gonder.php` | `mesajlar.php`, `sohbet.php` | `sohbet.php` (okundu bilgisi) | `sohbet.php` (kendi mesajını silme) |
| **Favoriler** | `favori.php` | `favoriler.php` | – | `favori.php` |

İlan silindiğinde fotoğrafları, konuşmaları, mesajları ve favorileri `ON DELETE CASCADE` ile otomatik temizleniyor; sunucudaki fotoğraf dosyaları da siliniyor.

| İlan yönetimi (admin) | Kategori CRUD (admin) |
|---|---|
| ![](docs/screenshots/13-admin-ilanlar.png) | ![](docs/screenshots/08-admin-kategoriler.png) |

---

## 4. Veritabanı tasarımı

7 tablo kullandım, hepsi **InnoDB** ve **FOREIGN KEY** ile birbirine bağlı. Bağlantıyı `config/db.php` içinde **PDO** ile kurdum (`ERRMODE_EXCEPTION`, `EMULATE_PREPARES = false`, `utf8mb4`).

```
kullanicilar 1───N ilanlar N───1 kategoriler
     │                │
     │                ├──1───N ilan_fotograflari
     │                │
     │                └──1───N konusmalar 1───N mesajlar
     │                          (alici_id, satici_id → kullanicilar)
     │
     └──N───N ilanlar  (favoriler ara tablosu)
```

| Tablo | Görevi |
|---|---|
| `kullanicilar` | Üyeler; `rol` ENUM('admin','kullanici'), `sifre` alanında `password_hash()` çıktısı, `aktif` alanı |
| `kategoriler` | İlan kategorileri (admin tarafından yönetiliyor) |
| `ilanlar` | **Ana içerik tablosu**: başlık, açıklama, fiyat, durum, şehir, yayın durumu |
| `ilan_fotograflari` | İlana ait fotoğraflar, kapak bilgisi ve sıra |
| `konusmalar` | Alıcı + ilan başına tek konuşma (`UNIQUE(ilan_id, alici_id)`) |
| `mesajlar` | **Hareket tablosu**: konuşmadaki mesajlar, okundu bilgisi |
| `favoriler` | Kullanıcı ↔ ilan çoka-çok ilişkisi |

Dışa aktarılmış veritabanı dosyası: [`database/devral.sql`](database/devral.sql)

---

## 5. Güvenlik ve veri doğrulama

| Tehdit | Önlem | Nerede |
|---|---|---|
| SQL Injection | Tüm sorgular **PDO prepared statement**; `EMULATE_PREPARES = false`; ORDER BY için beyaz liste | `config/db.php`, tüm sayfalar |
| XSS | Ekrana basılan her veri `htmlspecialchars()` ile kaçışlanıyor (`e()` yardımcı fonksiyonu) | `includes/functions.php` |
| CSRF | Her POST formunda oturuma bağlı token, `hash_equals` ile kontrol | `csrf_input()`, `csrf_dogrula()` |
| Şifre güvenliği | `password_hash()` / `password_verify()`, `password_needs_rehash()` | `kayit.php`, `giris.php`, `profil.php` |
| Oturum güvenliği | Girişte `session_regenerate_id(true)`, HttpOnly + SameSite çerez | `oturum_ac()` |
| Kaba kuvvet | 5 hatalı girişte 5 dakika bekleme | `giris.php` |
| Yetkisiz erişim | Her işlemde sahiplik / rol kontrolü | `giris_gerekli()`, `admin_gerekli()` |
| Zararlı dosya yükleme | Gerçek MIME kontrolü (`finfo`) + `getimagesize`, 3 MB sınırı, rastgele dosya adı, `uploads/` içinde PHP çalıştırma kapalı | `fotolari_yukle()`, `uploads/.htaccess` |
| Açık yönlendirme | Dönüş adresleri yalnızca site içi yol olabilir | `guvenli_donus()` |
| Form doğrulama | Sunucu tarafında uzunluk, e-posta, telefon, şifre kuralı, fiyat, ENUM / şehir / kategori beyaz liste kontrolü | `kayit.php`, `ilan_verisini_dogrula()` vb. |

---

## 6. Kurulum

### Gereksinimler
- XAMPP / WAMP / Laragon (PHP **8.1+**, MySQL 5.7+ veya MariaDB 10.3+)
- PHP eklentileri: `pdo_mysql`, `fileinfo`, `mbstring` (XAMPP'ta açık gelir)

### Adımlar
1. Repoyu `htdocs` klasörüne klonlayın:
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/yakupturhan0/devral.git
   ```
2. XAMPP Control Panel'den **Apache** ve **MySQL** servislerini başlatın.
3. `http://localhost/phpmyadmin` → **İçe Aktar** → `database/devral.sql` dosyasını seçip çalıştırın.
   Dosya `devral` veritabanını ve örnek verileri kendisi oluşturur.
4. Gerekirse `config/config.php` içindeki bağlantı bilgilerini düzenleyin (XAMPP varsayılanı `root` / boş şifre):
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_NAME', 'devral');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   ```
5. Tarayıcıda açın: **http://localhost/devral**

> `uploads/ilanlar/` klasörüne yazma izni olmalıdır (Windows'ta varsayılan olarak vardır).

---

## 7. Demo hesaplar

| Rol | E-posta | Şifre |
|---|---|---|
| Admin | `admin@devral.com` | `Admin123!` |
| Kullanıcı | `ayse@devral.com` | `Demo123!` |
| Kullanıcı | `mehmet@devral.com` | `Demo123!` |

---

## 8. GitHub Pages sayfası

🌐 **https://yakupturhan0.github.io/devral/**

GitHub Pages sunucuda PHP ve MySQL çalıştırmadığı için `docs/index.html` dosyasını projenin tanıtım sayfası ve tarayıcıda çalışan demo sürümü olarak hazırladım. Demoda PHP sürümündeki akışın aynısı çalışıyor:

- **Giriş / kayıt / çıkış** ve **Admin / Kullanıcı rolleri** (oturum `sessionStorage` içinde, şifreler tuzlu SHA-256 özetiyle saklanıyor)
- Ziyaretçi ilan veremiyor, mesaj atamıyor; giriş istenince giriş ekranı açılıyor
- **İlanlarım:** ilan ekleme, düzenleme, silme, satıldı / yayından kaldırma
- **Yönetim Paneli (yalnızca admin):** özet, ilan yönetimi, kullanıcı askıya alma / rol değiştirme / silme, kategori ekleme / düzenleme / silme
- Mesajlaşma (gönder, oku, sil), favoriler, profil ve şifre güncelleme

Veriler tarayıcının `localStorage` alanında tutuluyor; **Sıfırla** butonu demoyu başlangıç haline döndürüyor. Gerçek veritabanı, `password_hash()` ve sunucu tarafı güvenlik katmanları PHP sürümünde.

---

## 9. Proje yapısı

```
devral/
├── admin/                 # Yönetim paneli (yalnızca admin, admin_gerekli())
│   ├── index.php          # Özet / istatistikler
│   ├── ilanlar.php        # İlan yönetimi
│   ├── kullanicilar.php   # Kullanıcı yönetimi (rol, askıya alma, silme)
│   ├── kategoriler.php    # Kategori CRUD
│   └── _nav.php
├── assets/                # CSS, JS, görseller
├── config/
│   ├── config.php         # Ayarlar (DB bilgileri)
│   └── db.php             # PDO bağlantısı
├── database/devral.sql    # Veritabanı + örnek veriler
├── docs/
│   ├── index.html         # GitHub Pages tanıtım + canlı demo
│   └── screenshots/       # Ekran görüntüleri
├── includes/              # header, footer, ortak fonksiyonlar (oturum, CSRF, XSS), ilan formu
├── uploads/ilanlar/       # Yüklenen ilan fotoğrafları
├── index.php              # Listeleme + filtreleme   (READ)
├── ilan.php               # İlan detayı              (READ)
├── ilan-ekle.php          # İlan ekleme              (CREATE)
├── ilan-duzenle.php       # İlan düzenleme           (UPDATE)
├── ilan-islem.php         # Silme / durum değiştirme (DELETE / UPDATE)
├── ilanlarim.php          # Kullanıcının ilanları
├── mesaj-gonder.php       # Mesaj gönderme           (CREATE)
├── mesajlar.php           # Gelen kutusu             (READ)
├── sohbet.php             # Konuşma ekranı           (READ / DELETE)
├── favori.php, favoriler.php
├── profil.php             # Profil ve şifre          (UPDATE)
├── kayit.php              # Kayıt                    (password_hash)
├── giris.php              # Giriş                    (password_verify, SESSION)
└── cikis.php              # Çıkış                    (session_destroy)
```

---

## 10. Ekran görüntüleri

| Giriş | Kayıt ve form doğrulama |
|---|---|
| ![](docs/screenshots/10-giris.png) | ![](docs/screenshots/11-kayit.png) |

| Ana sayfa ve filtreleme | İlan detayı ve mesaj formu |
|---|---|
| ![](docs/screenshots/02-kategori-filtre.png) | ![](docs/screenshots/03-ilan-detay.png) |

| Fotoğraflı ilan ekleme | Mesajlaşma |
|---|---|
| ![](docs/screenshots/04-ilan-ekle.png) | ![](docs/screenshots/05-mesajlasma.png) |

| İlanlarım (düzenle / sil) | Yönetim paneli |
|---|---|
| ![](docs/screenshots/06-ilanlarim.png) | ![](docs/screenshots/07-admin-panel.png) |

| Kullanıcı ve rol yönetimi | Kategori CRUD |
|---|---|
| ![](docs/screenshots/12-admin-kullanicilar.png) | ![](docs/screenshots/08-admin-kategoriler.png) |

| İlan yönetimi (admin) | Mobil görünüm |
|---|---|
| ![](docs/screenshots/13-admin-ilanlar.png) | <img src="docs/screenshots/09-mobil.png" width="260"> |

---

## 11. Değerlendirme kriterleri eşleşmesi

| # | Kriter | Projedeki karşılığı |
|---|---|---|
| 1 | Veritabanı tasarımı (PDO) – 20 p | 7 ilişkili tablo, foreign key'ler, `config/db.php` içinde PDO bağlantısı, `database/devral.sql` |
| 2 | Oturum ve yetkilendirme – 20 p | SESSION ile giriş/çıkış, `password_hash()` / `password_verify()`, **Admin / Kullanıcı** rolleri, `admin_gerekli()` ile korunan yönetim paneli → [Bölüm 2](#2-oturum-ve-yetkilendirme) |
| 3 | Tam CRUD – 25 p | İlan, kategori, kullanıcı ve mesaj modüllerinde ekle / listele / güncelle / sil → [Bölüm 3](#3-crud-işlemleri) |
| 4 | Güvenlik ve veri doğrulama – 15 p | Prepared statement, `htmlspecialchars()`, CSRF token, sunucu tarafı form doğrulamaları, güvenli dosya yükleme → [Bölüm 5](#5-güvenlik-ve-veri-doğrulama) |
| 5 | GitHub teslimi ve dokümantasyon – 20 p | Kaynak kod, `.sql` dosyası, içindekiler bölümü, kurulum adımları ve ekran görüntüleri içeren README, GitHub Pages sayfası |
| 6 | Readme giriş bildirim notu – ekstra | README'nin en başında, PHP sitesinin alt bilgisinde ve GitHub Pages sayfasının üstünde yer alıyor |

---

<sub>Bu proje Dicle Üniversitesi Ergani MYO 2026-2027 Güz Dönemi İnternet Programcılığı 2 dersi kapsamında gerçekleştirilmiştir.</sub>
