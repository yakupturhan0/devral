# devral · İkinci El Ürün İlan ve Mesajlaşma Platformu

> **Kullanmadığını devret, ihtiyacını devral.**
> Kullanıcıların fotoğraflı ilan verdiği, kategoriye göre arama yaptığı ve satıcıyla site içinden mesajlaştığı PHP + MySQL web uygulaması.

| | |
|---|---|
| **Öğrenci** | Yakup Turhan · 257040050 |
| **Alan** | E-Ticaret ve Finans |
| **Proje** | İkinci El Ürün İlan ve Mesajlaşma Platformu |
| **Teknolojiler** | PHP 8.1+ (PDO), MySQL / MariaDB, HTML5, CSS3, Vanilla JS |

🌐 **Canlı tanıtım ve demo:** https://yakupturhan0.github.io/devral/

![Ana sayfa](docs/screenshots/01-ana-sayfa.png)

---

## İçindekiler
1. [Özellikler](#özellikler)
2. [Kurulum](#kurulum)
3. [Demo hesaplar](#demo-hesaplar)
4. [Veritabanı tasarımı](#veritabanı-tasarımı)
5. [Güvenlik önlemleri](#güvenlik-önlemleri)
6. [Proje yapısı](#proje-yapısı)
7. [Ekran görüntüleri](#ekran-görüntüleri)
8. [Değerlendirme kriterleri eşleşmesi](#değerlendirme-kriterleri-eşleşmesi)

---

## Özellikler

### Ziyaretçi
- Yayındaki ilanları listeleme, **kelime / kategori / şehir / fiyat aralığı** ile filtreleme
- Fiyata, tarihe ve görüntülenmeye göre sıralama, sayfalama
- İlan detayı, fotoğraf galerisi, benzer ilanlar

### Kullanıcı (`kullanici` rolü)
- Kayıt olma, giriş / çıkış (SESSION)
- **İlan ekleme:** en fazla 6 fotoğraf, sürükle-bırak, önizleme, kapak fotoğrafı
- **İlan düzenleme:** bilgileri güncelleme, fotoğraf ekleme / silme, kapak değiştirme
- **İlan silme**, *Satıldı* / *Yayından kaldır* / *Tekrar yayına al*
- **Satıcıya mesaj gönderme:** ilan bazlı konuşmalar, okundu bilgisi (✓ / ✓✓), okunmamış mesaj rozeti, hazır mesaj kısayolları, kendi mesajını silme
- Favorilere ekleme / çıkarma
- Profil bilgisi ve şifre güncelleme
- İlanlarım sayfasında görüntülenme, favori ve mesaj istatistikleri

### Yönetici (`admin` rolü)
- Özet panel: kullanıcı, ilan, mesaj sayıları, satılan hacim, kategori dağılımı
- Tüm ilanları arama, yayından kaldırma, düzenleme, silme
- Kullanıcıları askıya alma, rol değiştirme, silme
- Kategoriler için tam CRUD (ilan bulunan kategori silinemez)

---

## Kurulum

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

## GitHub Pages (canlı demo)

GitHub Pages yalnızca statik dosya (HTML/CSS/JS) sunar; PHP ve MySQL çalıştırmaz. Bu yüzden `docs/index.html` projenin tanıtım sayfası ve **tarayıcıda çalışan bir demo** sürümüdür. Demoda ilan arama, filtreleme, fotoğraflı ilan ekleme, mesajlaşma ve favoriler aynı akışla çalışır; veriler tarayıcının `localStorage` alanında tutulur. Tam sürüm (oturum, roller, veritabanı, güvenlik) PHP ile çalışır.

Yayına almak için: **Settings → Pages → Build and deployment → Source: Deploy from a branch → Branch: `main` / `/docs` → Save.** Birkaç dakika sonra site https://yakupturhan0.github.io/devral/ adresinde açılır.

## Demo hesaplar

| Rol | E-posta | Şifre |
|---|---|---|
| Admin | `admin@devral.com` | `Admin123!` |
| Kullanıcı | `ayse@devral.com` | `Demo123!` |
| Kullanıcı | `mehmet@devral.com` | `Demo123!` |

---

## Veritabanı tasarımı

7 tablo, hepsi **InnoDB** ve **FOREIGN KEY** ile birbirine bağlı:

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
| `kullanicilar` | Üyeler; `rol` ENUM('admin','kullanici'), `sifre` alanında `password_hash()` çıktısı |
| `kategoriler` | İlan kategorileri (admin tarafından yönetilir) |
| `ilanlar` | **Ana içerik tablosu**: başlık, açıklama, fiyat, durum, şehir, yayın durumu |
| `ilan_fotograflari` | İlana ait fotoğraflar, kapak bilgisi ve sıra |
| `konusmalar` | Alıcı + ilan başına tek konuşma (`UNIQUE(ilan_id, alici_id)`) |
| `mesajlar` | **Hareket tablosu**: konuşmadaki mesajlar, okundu bilgisi |
| `favoriler` | Kullanıcı ↔ ilan çoka-çok ilişkisi |

İlan silindiğinde fotoğrafları, konuşmaları, mesajları ve favorileri `ON DELETE CASCADE` ile otomatik temizlenir. Sunucudaki fotoğraf dosyaları da silinir.

---

## Güvenlik önlemleri

| Tehdit | Önlem | Nerede |
|---|---|---|
| SQL Injection | Tüm sorgular **PDO prepared statement**; `EMULATE_PREPARES = false`; ORDER BY için beyaz liste | `config/db.php`, tüm sayfalar |
| XSS | Ekrana basılan her veri `htmlspecialchars()` ile kaçışlanır (`e()` yardımcı fonksiyonu) | `includes/functions.php` |
| CSRF | Her POST formunda oturuma bağlı token, `hash_equals` ile kontrol | `csrf_input()`, `csrf_dogrula()` |
| Şifre güvenliği | `password_hash()` / `password_verify()`, `password_needs_rehash()` | `kayit.php`, `giris.php` |
| Oturum güvenliği | Girişte `session_regenerate_id(true)`, HttpOnly + SameSite çerez | `oturum_ac()` |
| Kaba kuvvet | 5 hatalı girişte 5 dakika bekleme | `giris.php` |
| Yetkisiz erişim | Her işlemde sahiplik / rol kontrolü (başkasının ilanını düzenleyemez, konuşmasını okuyamaz) | `giris_gerekli()`, `admin_gerekli()` |
| Zararlı dosya yükleme | Gerçek MIME kontrolü (`finfo`) + `getimagesize`, 3 MB sınırı, rastgele dosya adı, `uploads/` içinde PHP çalıştırma kapalı | `fotolari_yukle()`, `uploads/.htaccess` |
| Açık yönlendirme | Dönüş adresleri yalnızca site içi yol olabilir | `guvenli_donus()` |
| Form doğrulama | Sunucu tarafında uzunluk, e-posta, telefon, fiyat, ENUM / şehir / kategori beyaz liste kontrolü | `ilan_verisini_dogrula()` vb. |

---

## Proje yapısı

```
devral/
├── admin/                 # Yönetim paneli (yalnızca admin)
│   ├── index.php          # Özet / istatistikler
│   ├── ilanlar.php        # İlan yönetimi
│   ├── kullanicilar.php   # Kullanıcı yönetimi
│   ├── kategoriler.php    # Kategori CRUD
│   └── _nav.php
├── assets/                # CSS, JS, görseller
├── config/
│   ├── config.php         # Ayarlar (DB bilgileri)
│   └── db.php             # PDO bağlantısı
├── database/devral.sql    # Veritabanı + örnek veriler
├── docs/
│   ├── index.html         # GitHub Pages tanıtım + canlı demo
│   └── screenshots/       # README görselleri
├── includes/              # header, footer, ortak fonksiyonlar, ilan formu
├── uploads/ilanlar/       # Yüklenen ilan fotoğrafları
├── index.php              # Listeleme + filtreleme   (READ)
├── ilan.php               # İlan detayı              (READ)
├── ilan-ekle.php          # İlan ekleme              (CREATE)
├── ilan-duzenle.php       # İlan düzenleme           (UPDATE)
├── ilan-islem.php         # Silme / durum değiştirme (DELETE / UPDATE)
├── ilanlarim.php          # Kullanıcının ilanları
├── mesaj-gonder.php       # Mesaj gönderme
├── mesajlar.php           # Gelen kutusu
├── sohbet.php             # Konuşma ekranı
├── favori.php, favoriler.php
├── profil.php
└── giris.php, kayit.php, cikis.php
```

---

## Ekran görüntüleri

| Ana sayfa ve filtreleme | İlan detayı ve mesaj formu |
|---|---|
| ![](docs/screenshots/02-kategori-filtre.png) | ![](docs/screenshots/03-ilan-detay.png) |

| Fotoğraflı ilan ekleme | Mesajlaşma |
|---|---|
| ![](docs/screenshots/04-ilan-ekle.png) | ![](docs/screenshots/05-mesajlasma.png) |

| İlanlarım | Yönetim paneli |
|---|---|
| ![](docs/screenshots/06-ilanlarim.png) | ![](docs/screenshots/07-admin-panel.png) |

| Kategori yönetimi (admin CRUD) | Mobil görünüm |
|---|---|
| ![](docs/screenshots/08-admin-kategoriler.png) | <img src="docs/screenshots/09-mobil.png" width="260"> |

---

## Değerlendirme kriterleri eşleşmesi

| # | Kriter | Projede karşılığı |
|---|---|---|
| 1 | Veritabanı tasarımı (PDO) – 20 p | 7 ilişkili tablo, foreign key'ler, `config/db.php` içinde PDO bağlantısı |
| 2 | Oturum ve yetkilendirme – 20 p | SESSION ile giriş/çıkış, `password_hash()`, **Admin / Kullanıcı** rolleri, admin paneli |
| 3 | Tam CRUD – 25 p | İlan: ekle / listele-filtrele / düzenle / sil · Mesaj: gönder / oku / sil · Kategori: admin CRUD · Favori: ekle / çıkar |
| 4 | Güvenlik ve doğrulama – 15 p | Prepared statement, `htmlspecialchars()`, CSRF token, sunucu tarafı form doğrulamaları, güvenli dosya yükleme |
| 5 | GitHub ve dokümantasyon – 20 p | Kaynak kod, `database/devral.sql`, kurulum adımları ve ekran görüntüleri içeren bu README |
