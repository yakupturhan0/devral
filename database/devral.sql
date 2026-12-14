-- =============================================================
--  Devral - İkinci El Ürün İlan ve Mesajlaşma Platformu
--  Veritabanı dışa aktarım dosyası (MySQL 5.7+ / MariaDB 10.3+)
--  phpMyAdmin > İçe Aktar ile bu dosyayı yükleyin.
-- =============================================================

SET NAMES utf8mb4;
SET time_zone = '+03:00';
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `devral`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_turkish_ci;
USE `devral`;

DROP TABLE IF EXISTS `favoriler`;
DROP TABLE IF EXISTS `mesajlar`;
DROP TABLE IF EXISTS `konusmalar`;
DROP TABLE IF EXISTS `ilan_fotograflari`;
DROP TABLE IF EXISTS `ilanlar`;
DROP TABLE IF EXISTS `kategoriler`;
DROP TABLE IF EXISTS `kullanicilar`;

-- -------------------------------------------------------------
-- 1) KULLANICILAR  (rol: admin / kullanici)
-- -------------------------------------------------------------
CREATE TABLE `kullanicilar` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_soyad`      VARCHAR(100) NOT NULL,
  `email`         VARCHAR(150) NOT NULL,
  `sifre`         VARCHAR(255) NOT NULL COMMENT 'password_hash() çıktısı',
  `telefon`       VARCHAR(20)  DEFAULT NULL,
  `sehir`         VARCHAR(50)  DEFAULT NULL,
  `rol`           ENUM('admin','kullanici') NOT NULL DEFAULT 'kullanici',
  `aktif`         TINYINT(1)   NOT NULL DEFAULT 1,
  `olusturma`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- -------------------------------------------------------------
-- 2) KATEGORILER
-- -------------------------------------------------------------
CREATE TABLE `kategoriler` (
  `id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad`     VARCHAR(60)  NOT NULL,
  `ikon`   VARCHAR(10)  NOT NULL DEFAULT '📦',
  `sira`   INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_kategori_ad` (`ad`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- -------------------------------------------------------------
-- 3) ILANLAR  (ana içerik)
-- -------------------------------------------------------------
CREATE TABLE `ilanlar` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kullanici_id`  INT UNSIGNED NOT NULL,
  `kategori_id`   INT UNSIGNED NOT NULL,
  `baslik`        VARCHAR(120) NOT NULL,
  `aciklama`      TEXT         NOT NULL,
  `fiyat`         DECIMAL(12,2) NOT NULL,
  `durum`         ENUM('sifir_ayarinda','az_kullanilmis','iyi','yipranmis') NOT NULL DEFAULT 'iyi',
  `sehir`         VARCHAR(50)  NOT NULL,
  `pazarlik`      TINYINT(1)   NOT NULL DEFAULT 0,
  `yayin_durumu`  ENUM('yayinda','satildi','pasif') NOT NULL DEFAULT 'yayinda',
  `goruntulenme`  INT UNSIGNED NOT NULL DEFAULT 0,
  `olusturma`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `guncelleme`    DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ilan_kategori` (`kategori_id`),
  KEY `idx_ilan_kullanici` (`kullanici_id`),
  KEY `idx_ilan_yayin` (`yayin_durumu`, `olusturma`),
  CONSTRAINT `fk_ilan_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ilan_kategori`  FOREIGN KEY (`kategori_id`)  REFERENCES `kategoriler` (`id`)  ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- -------------------------------------------------------------
-- 4) ILAN_FOTOGRAFLARI  (bir ilana en fazla 6 foto)
-- -------------------------------------------------------------
CREATE TABLE `ilan_fotograflari` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ilan_id`   INT UNSIGNED NOT NULL,
  `dosya`     VARCHAR(100) NOT NULL,
  `kapak`     TINYINT(1)   NOT NULL DEFAULT 0,
  `sira`      INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_foto_ilan` (`ilan_id`),
  CONSTRAINT `fk_foto_ilan` FOREIGN KEY (`ilan_id`) REFERENCES `ilanlar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- -------------------------------------------------------------
-- 5) KONUSMALAR  (bir alıcı + bir ilan = tek konuşma)
-- -------------------------------------------------------------
CREATE TABLE `konusmalar` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ilan_id`     INT UNSIGNED NOT NULL,
  `alici_id`    INT UNSIGNED NOT NULL,
  `satici_id`   INT UNSIGNED NOT NULL,
  `olusturma`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `son_mesaj`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_konusma` (`ilan_id`, `alici_id`),
  KEY `idx_konusma_satici` (`satici_id`),
  CONSTRAINT `fk_konusma_ilan`   FOREIGN KEY (`ilan_id`)   REFERENCES `ilanlar` (`id`)      ON DELETE CASCADE,
  CONSTRAINT `fk_konusma_alici`  FOREIGN KEY (`alici_id`)  REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_konusma_satici` FOREIGN KEY (`satici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- -------------------------------------------------------------
-- 6) MESAJLAR  (hareket / detay tablosu)
-- -------------------------------------------------------------
CREATE TABLE `mesajlar` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `konusma_id`   INT UNSIGNED NOT NULL,
  `gonderen_id`  INT UNSIGNED NOT NULL,
  `icerik`       TEXT         NOT NULL,
  `okundu`       TINYINT(1)   NOT NULL DEFAULT 0,
  `gonderim`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mesaj_konusma` (`konusma_id`, `gonderim`),
  CONSTRAINT `fk_mesaj_konusma` FOREIGN KEY (`konusma_id`)  REFERENCES `konusmalar` (`id`)   ON DELETE CASCADE,
  CONSTRAINT `fk_mesaj_gonderen` FOREIGN KEY (`gonderen_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- -------------------------------------------------------------
-- 7) FAVORILER  (kullanıcı <-> ilan, çoka çok)
-- -------------------------------------------------------------
CREATE TABLE `favoriler` (
  `kullanici_id` INT UNSIGNED NOT NULL,
  `ilan_id`      INT UNSIGNED NOT NULL,
  `eklenme`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`kullanici_id`, `ilan_id`),
  CONSTRAINT `fk_fav_kullanici` FOREIGN KEY (`kullanici_id`) REFERENCES `kullanicilar` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fav_ilan`      FOREIGN KEY (`ilan_id`)      REFERENCES `ilanlar` (`id`)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================
--  ÖRNEK VERİLER
--  Admin  : admin@devral.com  / Admin123!
--  Kullanıcı: ayse@devral.com / Demo123!   mehmet@devral.com / Demo123!
-- =============================================================

INSERT INTO `kullanicilar` (`id`,`ad_soyad`,`email`,`sifre`,`telefon`,`sehir`,`rol`) VALUES
(1,'Site Yöneticisi','admin@devral.com','$2y$10$JMbgwTCf.V8cUsC7uf3q6unC73l08wr/1XdFXMgNUJIn6vjJ5J13a','05550000000','İstanbul','admin'),
(2,'Ayşe Demir','ayse@devral.com','$2y$10$zl9cPJ5ej8VaFJU3Sbv9nukAU9VeV7Cgv9RfYKr7LkJiw9/eHI9a6','05551112233','Ankara','kullanici'),
(3,'Mehmet Kaya','mehmet@devral.com','$2y$10$zl9cPJ5ej8VaFJU3Sbv9nukAU9VeV7Cgv9RfYKr7LkJiw9/eHI9a6','05554445566','İzmir','kullanici');

INSERT INTO `kategoriler` (`id`,`ad`,`ikon`,`sira`) VALUES
(1,'Elektronik','💻',1),
(2,'Telefon & Tablet','📱',2),
(3,'Ev & Yaşam','🛋️',3),
(4,'Giyim & Aksesuar','👕',4),
(5,'Kitap & Hobi','📚',5),
(6,'Spor & Outdoor','🚲',6),
(7,'Bebek & Çocuk','🧸',7),
(8,'Diğer','📦',8);

INSERT INTO `ilanlar` (`id`,`kullanici_id`,`kategori_id`,`baslik`,`aciklama`,`fiyat`,`durum`,`sehir`,`pazarlik`,`yayin_durumu`,`goruntulenme`) VALUES
(1,2,1,'Az kullanılmış 24" Full HD monitör','Ofiste 6 ay kullanıldı, ölü piksel yok. Kutusu ve HDMI kablosu ile birlikte veriyorum.',2750.00,'az_kullanilmis','Ankara',1,'yayinda',34),
(2,2,5,'Sefiller - 2 cilt, temiz','Kitaplarda not veya çizik yok. Elden teslim Kızılay civarı.',180.00,'iyi','Ankara',0,'yayinda',12),
(3,3,6,'28 jant şehir bisikleti','Yeni lastik ve fren balatası takıldı. Sepet hediye.',4200.00,'iyi','İzmir',1,'yayinda',58),
(4,3,2,'iPhone 11 64 GB - pil %86','Ekran değişmedi, yüz tanıma çalışıyor. Kılıf ve şarj kablosu var.',9500.00,'az_kullanilmis','İzmir',1,'yayinda',121),
(5,2,3,'Ahşap çalışma masası 120x60','Taşınma nedeniyle satılık. Ufak çizikler var, sağlam.',1500.00,'iyi','Ankara',1,'satildi',40),
(6,3,7,'Bebek arabası - travel sistem','Puset + ana kucağı. Yıkandı, temiz.',3100.00,'iyi','İzmir',0,'yayinda',22);

INSERT INTO `konusmalar` (`id`,`ilan_id`,`alici_id`,`satici_id`) VALUES
(1,4,2,3);

INSERT INTO `mesajlar` (`konusma_id`,`gonderen_id`,`icerik`,`okundu`) VALUES
(1,2,'Merhaba, telefon hâlâ satılık mı? 9000 olur mu?',1),
(1,3,'Merhaba, evet satılık. 9200 son fiyat diyebilirim.',0);

INSERT INTO `favoriler` (`kullanici_id`,`ilan_id`) VALUES (2,3),(2,4),(3,1);
