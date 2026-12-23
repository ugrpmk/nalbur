# Barkod Sistemi

Nalbur, hırdavat ve benzeri perakende işletmeler için barkodlu satış, stok, cari hesap ve teklif yönetim sistemi.
Tarayıcıdan çalışır; bilgisayar, tablet ve telefonda (ana ekrana eklenerek uygulama gibi) kullanılır.
PHP + MySQL ile yazılmıştır, paylaşımlı hostingde SSH ya da Composer gerektirmeden kurulur.

**Ücretsiz ve açık kaynaktır** (GPL-2.0-or-later): kendi işletmenizde ya da müşterilerinizde kullanabilir, değiştirebilir ve paylaşabilirsiniz.

## Özellikler

**Satış ve barkod**
- Hızlı satış ekranı: USB/Bluetooth barkod okuyucu ya da telefon kamerasıyla okutma, çift okuma koruması
- Nakit, kart, havale, veresiye ve karma ödeme; fiş yazdırma, gün sonu raporu
- İade ve değişim; satış geçmişi
- Barkod üretme (EAN-13 / dahili kod), raf ve ürün etiketi yazdırma, fiyatı değişen ürünlerin etiket listesi

**Ürün ve stok**
- Ürün kartı: barkod, stok kodu, marka, kategori, birim, alış/satış fiyatı, kâr oranı ya da doğrudan satış fiyatı
- Döviz ve altın kurlarına bağlı fiyatlar; kurlar güncellenince satış fiyatları kendiliğinden yenilenir
- Stok hareketleri, stok sayımı, kritik stok ve eksik listesi
- Excel'den toplu ürün aktarma (önizlemeli) ve Excel'e aktarma
- Ürün fotoğrafı: yükleme ya da internetten bulma (barkod veritabanları, ürün sayfası bağlantısı, Google Görseller); WebP'ye çevirme ve küçük kopya

**Cari hesaplar**
- Müşteriler ve veresiye defteri: borç, tahsilat, ekstre (PDF), vade ve hatırlatma
- Toptancılar: alış faturaları, ödemeler, bakiye
- Çek ve senet takibi: alınan/verilen, vade takvimi, durum geçişleri

**Teklif ve sipariş**
- Teklif hazırlama, PDF çıktı, müşteriye paylaşılabilir online teklif bağlantısı (QR kodlu)
- Toptancı siparişleri: eksik listesinden sipariş oluşturma, WhatsApp/e-posta metni

**Fiyat takibi**
- Ürünlerin internetteki satış sayfalarını izleme, fiyat karşılaştırma ve değişim bildirimi

**Bildirim ve yönetim**
- E-posta, Telegram ve tarayıcı (push) bildirimleri; günlük özet
- Telefona kurulum (PWA): firma adı ve firmanın kendi ikonuyla (Ayarlar → Firma) ana ekrana eklenir; mobilde "Ana ekrana ekle" önerisi
- Kullanıcılar ve ayrıntılı yetkiler (satış, veresiye, stok, ayarlar…), cihaz oturumları
- İşlem kayıtları (kim, ne zaman, neyi değiştirdi)
- Otomatik günlük yedek (veritabanı + fotoğraflar), Telegram/e-posta ile gönderme, eski yedeklerin sırayla silinmesi

## Gereksinimler

| | |
|---|---|
| PHP | 8.2 veya üstü (8.3 önerilir) |
| PHP eklentileri | pdo_mysql, mbstring, zip, gd, curl, fileinfo |
| Veritabanı | MySQL 8 veya MariaDB 10.6+ (utf8mb4) |
| Web sunucusu | Apache (mod_rewrite) ya da LiteSpeed; Nginx için yönlendirme kuralı gerekir |
| Diğer | SSL sertifikası, 5 dakikada bir çalışan cron görevi |

## Kurulum (özet)

1. **Releases** bölümünden son sürümün zip dosyasını indirin.
2. Hosting kontrol panelinizde veritabanı oluşturun, PHP sürümünü 8.2+ yapın, SSL'i açın.
3. Zip'teki `public_html` ve `private` klasörlerini alan adının klasörüne yükleyin.
4. Siteyi açın; kurulum sihirbazı sunucuyu denetler, veritabanı bilgilerini alır ve yönetici hesabını oluşturur.
5. Cron görevini ekleyin (komut **Sistem** sayfasında hazır gösterilir).

Ayrıntılı anlatım: [docs/KURULUM.md](docs/KURULUM.md)

## Güncelleme

1. **Yedekler → Şimdi yedek al** ile yedek alıp indirin.
2. Yeni sürümün zip'ini kurulumdaki klasöre açın, aynı adlı dosyaların üzerine yazılsın.
3. **Sistem → Güncellemeleri uygula** düğmesine basın.

`private/.env`, yüklenen fotoğraflar ve yedekler pakette yoktur, güncellemede değişmez.

## Klasör yapısı

```
public_html/                web kök klasörü
├── index.php               tek giriş noktası
├── assets/                 css, js, ikonlar, görseller, Bootstrap
├── uploads/                logo ve ürün fotoğrafları (güncellemede korunur)
└── sw.js, manifest         telefona kurulum (PWA)

private/                    web'den erişilemez
├── app/
│   ├── Core/               çekirdek: yönlendirme, veritabanı, oturum, yedek, ayarlar, zamanlayıcı
│   ├── Controllers/        sayfa ve işlem denetleyicileri
│   ├── Services/           iş kuralları: satış, stok, cari, fiyat, teklif…
│   ├── views/              ekranlar (PHP şablonları)
│   ├── routes.php          adresler ve yetkiler
│   ├── bootstrap.php       sürüm numarası ve başlangıç
│   └── cron.php            zamanlanmış görev girişi
├── database/migrations/    sıralı veritabanı güncellemeleri (.sql)
├── storage/                yedekler, kayıtlar, önbellek, oturumlar
├── tools/                  paket ve ikon üretim araçları
├── vendor/                 PHP kütüphaneleri (depoya dahil)
└── .env                    sunucuya özel ayarlar (kurulumda oluşur, depoda yok)

docs/                       kurulum belgesi
docker/, docker-compose.yml yerel geliştirme ortamı (sunucuya yüklenmez)
```

## Teknik yapı

- Çerçevesiz, sade PHP 8.2+ (MVC benzeri yapı, PSR-4 `App\`), PDO ve hazır sorgular
- Arayüz: Bootstrap 5, sade JavaScript, SVG ikon seti; PWA (çevrimdışı kabuk, push bildirim)
- Güvenlik: CSRF koruması, `password_hash`, giriş denemesi sınırı, rol/yetki denetimi,
  yüklemelerde tür ve boyut doğrulama, `uploads` içinde PHP çalıştırma kapalı, dış isteklerde iç ağ engeli
- PDF: mPDF · Excel: OpenSpout · QR: php-qrcode · E-posta: PHPMailer (SMTP)
- Yedekleme saf PHP ile yapılır (exec/mysqldump gerekmez)

## Geliştirme

```
docker compose up -d
```

| Adres | |
|---|---|
| http://localhost:8090 | Uygulama |
| http://localhost:8091 | phpMyAdmin |
| http://localhost:8095 | Mailpit (giden e-postalar) |

- Bağımlılıklar: `docker run --rm -v "%cd%/private:/app" -w /app composer:2 install`
- Veritabanı değişikliği: `private/database/migrations/` içine sıradaki numarayla yeni `.sql` dosyası
- Komut satırından güncelleme uygulama: `php private/tools/migrate.php`

### Yeni sürüm yayınlama

1. `private/app/bootstrap.php` içinde `APP_VERSION` değerini artırın, `CHANGELOG.md`'ye not ekleyin. Silinen dosyaları sürüm notunda belirtin.
2. Paketi üretin: `php private/tools/build-package.php deploy`
3. GitHub'da `vX.Y.Z` etiketiyle Release oluşturup `deploy/barkod-sistemi-X.Y.Z.zip` dosyasını ekleyin.

## Sürüm geçmişi

[CHANGELOG.md](CHANGELOG.md)

## Lisans

Bu program özgür yazılımdır; Free Software Foundation tarafından yayımlanan GNU Genel Kamu Lisansı'nın
2. sürümü ya da (tercihinize göre) sonraki bir sürümü koşullarıyla dağıtabilir ve değiştirebilirsiniz.
Tam metin: [LICENSE](LICENSE). Pakette bulunan kütüphaneler ve lisansları: [UCUNCU-TARAF.md](UCUNCU-TARAF.md).

- Ticari işletmelerde ücretsiz kullanılabilir.
- Değiştirip başkasına dağıtırsanız kaynak kodunu da aynı lisansla vermeniz gerekir.
- Yazılım olduğu gibi sunulur, **hiçbir garanti verilmez**; yedek almak ve sonuçları denetlemek kullanıcının sorumluluğundadır.

Telif hakkı © 2026 Barkod Sistemi geliştiricileri
