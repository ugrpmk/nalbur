# Kurulum

Barkod Sistemi; PHP ve MySQL/MariaDB destekleyen her hostingde çalışır. SSH veya Composer gerekmez,
dosya yöneticisi ya da FTP yeterlidir. Aşağıda `alanadi.com` yerine kendi adresinizi yazın.

## Gerekenler
- PHP 8.2 veya üstü (8.3 önerilir)
- PHP eklentileri: `pdo_mysql`, `mbstring`, `zip`, `gd`, `curl`, `fileinfo`
- MySQL 8 veya MariaDB 10.6+, karakter seti `utf8mb4`
- SSL sertifikası (Let's Encrypt), alan adı veya alt alan adı
- Disk: uygulama için ~20 MB, ayrıca yedekler ve ürün fotoğrafları için yer

## 1. Dosyaları indirin
GitHub'da deponun **Releases** bölümünden son sürümün `barkod-sistemi-X.Y.Z.zip` dosyasını indirin.
(Ya da **Code → Download ZIP**; içindeki `public_html` ve `private` klasörleri aynıdır.)

## 2. Hosting kontrol panelinizde hazırlık
1. Alan adını ekleyin ve SSL'i açın (http → https yönlendirmesi açık olsun).
2. Alan adı için PHP sürümünü 8.2 veya üstüne ayarlayın.
3. Boş bir veritabanı ve veritabanı kullanıcısı oluşturun. Şifreyi not edin.

## 3. Dosyaları yükleyin
Paketin içindeki iki klasör, alan adının klasöründe yan yana durmalıdır:

```
alanadi.com/
├── public_html/   → sitenin kök klasörü (web'den erişilen)
└── private/       → uygulama, ayarlar, yedekler (web'den erişilemez)
```

1. Dosya yöneticisinde alan adının klasörüne girin (çoğu panelde `public_html` klasörünün bir üstü).
2. `public_html` içinde panelin koyduğu `index.html` gibi örnek dosyaları silin.
3. Zip'i bu klasöre yükleyip **Ayıkla / Extract** ile açın ya da iki klasörü FTP ile yükleyin.
4. Zip dosyasını silin.

Paneliniz `private` klasörünü `public_html` yanına koymanıza izin vermiyorsa her şeyi `public_html`
içine yükleyip `private` klasörünü orada bırakabilirsiniz; `private/.htaccess` dışarıdan erişimi kapatır.
Bu durumda `public_html/index.php` içindeki yolu `__DIR__ . '/private/app/bootstrap.php'` olarak değiştirin.

## 4. Kurulum sihirbazı
1. Tarayıcıda `https://alanadi.com` adresini açın.
2. **1. adım:** sunucu uygunluğu denetlenir (PHP sürümü, eklentiler, yazma izinleri). Eksik varsa panelden düzeltip sayfayı yenileyin.
   Veritabanı bilgilerini girin; bağlantı denenir ve `private/.env` dosyası oluşturulur.
3. **2. adım:** firma adını ve yönetici hesabını kendi şifrenizle oluşturun. Tablolar otomatik kurulur.

`private` klasörüne yazılamıyorsa `private/.env.example` dosyasını `private/.env` adıyla kopyalayıp
veritabanı bilgilerini elle girin.

## 5. Zamanlanmış görev (cron)
Kontrol panelinizin **Cron Jobs / Zamanlanmış Görevler** bölümünde her 5 dakikada bir çalışan görev ekleyin:

```
*/5 * * * *  php /TAM/YOL/private/app/cron.php >/dev/null 2>&1
```

Tam yol ve komut, giriş yaptıktan sonra **Sistem** sayfasında kopyalanmaya hazır gösterilir.
Komut satırı cron'u yoksa aynı sayfadaki web adresini (wget/curl) kullanın.

Kur güncelleme, otomatik yedek, eski yedeklerin silinmesi, bildirimler ve fiyat takibi bu tek görevle çalışır.

## 6. İlk ayarlar
- **Ayarlar → Firma:** ünvan, adres, telefon, logo, banka hesapları
- **Ayarlar → Sistem:** otomatik yedek saati ve saklama süresi
- **Ayarlar → E-posta / Telegram:** bildirimler ve yedek gönderimi
- **Kullanıcılar:** personel hesapları ve yetkileri

## Telefona kurulum
Siteyi telefonda Safari (iPhone) ya da Chrome (Android) ile açın ve **Ana ekrana ekle** seçeneğini kullanın.

## Güncelleme
1. **Yedekler → Şimdi yedek al** ile yedek alın ve bilgisayarınıza indirin.
2. GitHub'daki **Releases** bölümünden yeni sürümün zip dosyasını indirin.
3. Zip'i `public_html` ve `private` klasörlerinin bulunduğu klasöre yükleyip açın; aynı adlı dosyaların üzerine yazılmasını onaylayın.
4. Sürüm notunda silinmesi gereken dosya yazıyorsa silin.
5. Yönetici olarak girip **Sistem → Güncellemeleri uygula** düğmesine basın.

`private/.env`, ürün fotoğrafları ve yedekler pakette yoktur, güncellemede değişmez.

## Yedekler
- Her gün belirlenen saatte veritabanı + yüklenen dosyalar `private/storage/backups` içine yedeklenir.
- Günlük yedekler saklama süresi (varsayılan 30 gün) dolunca silinir; en yeni 3 yedek her zaman kalır.
- Silme işi her gece cron ile sırayla yapılır. Yedekler **Yedekler** sayfasından indirilebilir.

## Sorun olursa
- **500 hatası:** `private/.env` veritabanı bilgilerini kontrol edin; hata kaydı `private/storage/logs/php-error.log`.
- **Dizin listesi ya da "sayfa bulunamadı":** dosyalar yanlış klasöre açılmış. Doğru yerler `public_html/index.php` ve `private/app/`.
- **Fotoğraf yüklenmiyor:** `public_html/uploads` klasörünün izni 755 olmalı.
