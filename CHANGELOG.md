# Değişiklikler

## 1.6.4 — 2026-12-29 (Hata düzeltmeleri, internet uyarısı)
- Virgülden sonra üç hanesi olan sayılar 1000 katına çıkıyordu (1,125 → 1.125); hızlı satış, veresiye / alış / teklif düzenleme ve Excel aktarımında düzeltildi
- İnternet kesilince uyarı çıkar; form gönderilmez, yazılanlar ekranda kalır. Hızlı satışta son satış cihazda saklanır, bağlantı gelince kaydedilir
- Aynı sepet yeniden gönderilirse ikinci satış açılmaz (veritabanı güncellemesi gerekir)
- Sepet beklerken fiyatı değişen ürün eski fiyatla satılmaz; yeni fiyat sepete yazılır ve uyarılır
- Aynı anda yapılan kayıtlar aynı belge numarasını almaz; teknik veritabanı mesajı ekrana çıkmaz
- Hızlı satıştan gelen veresiye ve peşin ödeme kaydı müşteri hesabından silinemez; satış fişinden iptal ya da iade edilir. Vade ve açıklama değiştirilebilir
- Stoğu azalanları ekle: siparişte olan ürünler tekrar eklenmez
- Kuruşun altındaki fiyatlar (0,085 TL gibi) alış formunda ve maliyet güncellemede yuvarlanmaz
- Yedek gönderilemezse her 5 dakikada bir yeni yedek alınmaz; yedek sunucuda kalır, yöneticiye bildirim gider

## 1.6.3 — 2026-12-29 (Raf / yer önerisi)
- Raf / yer alanı da Marka gibi kayıtlı rafları listeler, yazdıkça tamamlar; listede yoksa yeni raf olarak eklenir

## 1.6.2 — 2026-12-29 (Marka önerisi)
- Ürün formunda Marka alanına girince kayıtlı markalar listelenir, yazdıkça süzülür; Enter ya da dokunma ile tamamlanır. Listede yoksa yeni marka olarak eklenir
- Kayıtlı bir marka farklı büyük/küçük harfle yazılırsa kayıtlı yazımı kullanılır ("bosch" → "Bosch")

## 1.6.1 — 2026-12-28 (Ürün eklemede barkod seçili)
- Yeni ürün sayfası açılınca imleç Barkod alanında gelir; okutunca Ürün adı alanına geçer. Barkod dolu geldiyse ya da ürün düzenleniyorsa alan kendiliğinden seçilmez

## 1.6.0 — 2026-12-23 (Açık kaynak)
- Barkod Sistemi ücretsiz ve açık kaynak: GNU GPL sürüm 2 ya da sonrası (LICENSE); kütüphane lisansları UCUNCU-TARAF.md dosyasında
- Panelden GitHub güncellemesi kaldırıldı; güncelleme zip'i açıp Sistem → Güncellemeleri uygula ile yapılır. Kayıtlı GitHub erişim anahtarı bu adımda veritabanından silinir
- Eski sürümden geçerken silinecek dosyalar: `private/app/Services/Updater.php`, `private/app/Controllers/UpdateController.php`, `private/app/views/system/update.php`, `private/database/kaldirilan-dosyalar.txt`

## 1.5.5 — 2026-12-12 (Uygulama ikonu düzeltmesi)
- Gece çalışan fotoğraf bakımı yüklenen uygulama ikonunu kullanılmıyor sanıp siliyordu; ikon logoya dönüyordu. İkon artık korunuyor

## 1.5.4 — 2026-12-11 (Güvenlik sertleştirmesi)
- Girişten sonra dönülen adres yalnız site içi olabilir (ters eğik çizgili ve kontrol karakterli dış adres hileleri engellendi)
- Güncelleme ve yedekten dönüşte klasör dışına çıkan dosya yolları (../) hiçbir zaman yazılmaz

## 1.5.3 — 2026-12-10 (Uygulama ikonu)
- Ayarlar → Firma'ya "Uygulama ikonu" alanı: yüklenen kare ikon telefon ana ekranında, tarayıcı sekmesinde (favicon), bildirimlerde, sol menüde ve giriş sayfasında kullanılır
- İkon yüklenmezse önceki gibi logodan ya da firma adının baş harfinden üretilir; "İkonu kaldır" ile eski hâline döner

## 1.5.2 — 2026-12-10 (Fotoğraf yükleme, firma ikonu, ana ekrana ekle)
- Ürün fotoğrafı: seçilen fotoğraf telefonda güvenli biçimde küçültülür (iPhone'da seçimden sonra donma giderildi), yükleme 1-100% göstergeyle yapılır
- Kayıtlı üründe fotoğraf seçilince hemen yüklenir; sonra "Ürüne dön" / "Düzenlemeye devam et" (ürün sayfasında "Tamam" / "Ürünü düzenle")
- Yeni üründe fotoğraf "Kaydet" ile birlikte yüzdeli yüklenir, ardından ürün sayfası açılır
- Ürün sayfasında "Çek / yükle" düğmesi
- Uygulama ikonu firmaya özel: logo varsa logodan, yoksa firma adının baş harfinden üretilir (ana ekran, sekme, bildirim)
- Telefonda giriş yapınca "Ana ekrana ekle" önerisi: Android'de tek dokunuşla ekleme, iPhone'da adım adım anlatım; "Daha sonra" 3 gün, "Anladım" 30 gün gizler

## 1.5.1 — 2026-12-10 (Logo yerine firma adı)
- Uygulamayla gelen hazır logo kaldırıldı; firma logo yüklemediyse giriş ekranında, teklif, ekstre, sipariş PDF'lerinde ve fişte firma adı yazılır
- Kenar çubuğunda firma adının baş harfi; telefona eklenen uygulamanın adı firma adı
- Kurulumdan önceki varsayılan ad "Barkod Sistemi"; ilk kurulumda girilen firma adı her yerde kullanılır
- Ayarlar → Firma'dan yüklenen logo eskisi gibi her yerde kullanılır

## 1.5.0 — 2026-12-10 (Panelden güncelleme, kurulum sihirbazı)
- Sistem → Uygulama güncellemesi (yalnız yönetici): GitHub Releases'taki yeni sürüm tek düğmeyle kurulur
- Güncellemeden önce tam yedek (veritabanı + yüklenen dosyalar + uygulama dosyaları); güncelleme sırasında bakım sayfası
- Dosya kopyalama, veritabanı güncellemesi ya da sağlık kontrolü başarısız olursa dosyalar ve veritabanı kendiliğinden yedeğe döner
- "Bu yedeğe dön" ile güncelleme öncesi bir yedeğe (kod + veri) elle dönüş
- Gizli depo için GitHub erişim anahtarı ayarı; her gün yeni sürüm denetimi, ana sayfada "Yeni sürüm var" uyarısı
- Yedek saklama: günlük yedekler saklama süresi dolunca (en yeni 3 tanesi hep kalır), güncelleme öncesi yedeklerin en yeni N tanesi dışındakiler her gece sırayla silinir
- Kurulum sihirbazı 1. adım: sunucu uygunluk denetimi ve veritabanı bilgileri; private/.env kendiliğinden oluşur
- Kurulum belgesi ve ekranlardaki panel adları genelleştirildi (her hosting kontrol paneli için)
- Komut satırından veritabanı güncellemesi: php private/tools/migrate.php

## 1.4.1 — 2026-12-09 (Google Görseller düğmesi)
- Fotoğraf bulma penceresinde "Google Görseller" düğmesi: yazılan metinle ya da ürün adıyla Google Görseller yeni sekmede açılır
- Kopyalanan görsel adresi "Bağlantıdan ekle" kutusuna yapıştırılınca kendiliğinden getirilir

## 1.4.0 — 2026-12-09 (Cıvata-somun logo, internetten ürün fotoğrafı)
- Logo yenilendi: T harfi cıvata (altıgen başlık, dişli gövde), i harflerinin noktaları somun; uygulama ikonu cıvata ve somun
- Ürün sayfasında "İnternetten bul": barkod, stok kodu, ürün adı ya da yazılan metinle görsel bulunur; dokunulan görsel indirilip WebP olarak ürüne eklenir
- Kaynaklar: açık barkod veritabanları (UPCitemdb, Open Products/Food Facts), ürünün fiyat takip linklerindeki sayfalar, Brave görsel araması (Ayarlar → Fiyat ve Ürün'e API anahtarı girilirse), yapıştırılan ürün sayfası ya da görsel adresi
- Ürünler → Fotoğraflar: fotoğrafı olmayan ürünler sırayla gelir, görsel seçilince sıradakine geçilir
- Güvenlik: yalnız dış internet adreslerinden, en çok 10 MB ve gerçek JPG/PNG/WEBP görseller indirilir

## 1.3.0 — 2026-12-09 (Yeni logo, sürüm numarası)
- Yeni logo: yüksek çözünürlüklü, şeffaf zeminli; T harfi boru bağlantısı, boru harflerin altından geçip "iş"e çıkar, i'nin noktası su damlası
- Logo giriş ekranında, teklif/ekstre PDF'lerinde, yazdırılan teklifte, online teklifte ve satış fişinde kullanılır; Ayarlar → Firma'dan başka logo yüklenebilir, kaldırılınca varsayılan logoya döner
- Yeni uygulama ikonu (ana ekran, sekme simgesi) ve menüde logo işareti
- Sürüm numarası menüde firma adının altında ve giriş ekranında görünür
- Barkod okuyucu çift okuma koruması etiket yazdırma, eksikler listesi, stok sayımı ve barkod sorgulama ekranlarına da eklendi; okuma biter bitmez gelen fazladan Enter başka alana düşüp formu göndermez

## 1.2.2 — 2026-12-09 (Barkod okuyucu)
- Düzeltme: USB barkod okuyucu kodun ardından iki Enter gönderdiğinde ürün sepete iki kez ekleniyordu (hızlı satış ve veresiye/alış formları)
- Barkod okutulup ürün eklendikten sonra geç gelen arama listesi açılmaz

## 1.2.1 — 2026-12-07 (Ürün fiyatı)
- Ürün kartında satış fiyatı her zaman yazılabilir; maliyet ve kâr girmeden doğrudan satış fiyatı girilebilir
- Satış fiyatına yazınca "Satış fiyatını yaz", kâr %'ye yazınca "Kâr oranından hesapla" kendiliğinden seçilir
- Maliyet girilmeden kaydedilen üründe satış fiyatı artık 0 TL'ye düşmez

## 1.2.0 — 2026-12-05 (Belge seçenekleri, ürün fotoğrafları)
- Teklif PDF/yazdırma: "KDV'yi ayrıca göster" seçeneği; varsayılan kapalı, fiyatlar ve toplamlar KDV dahil gösterilir
- Teklif sayfasındaki Belge kartından KDV ve IBAN gösterimi tek tıkla açılıp kapatılır; teklif formunda da aynı seçenekler var
- Tekliflerde IBAN varsayılan olarak gösterilmez; teklif çıktılarından firma vergi dairesi ve vergi numarası kaldırıldı
- Veresiye ekstre PDF'i: KDV ve IBAN gösterimi seçmeli, ikisi de varsayılan kapalı; ürün fiyatları KDV dahil
- Ana sayfa: kur güncellenme saati her kurun kutusunun içinde (taşma düzeltildi)
- Hızlı satışta sık kullanılan ürünler fotoğraflı görünür
- Ürün fotoğrafları WebP olarak (en çok 800 px) kaydedilir, listeler için 240 px küçük kopya üretilir
- Günlük fotoğraf bakımı (04:45): eski JPG/PNG fotoğrafları WebP'ye çevirir, eksik küçük kopyaları üretir, hiçbir kayda bağlı olmayan dosyaları siler; veritabanında yalnız dosya yolu tutulur

## 1.1.0 — 2026-12-05 (İade, etiket, düzeltmeler)
- Müşteri iadesi: satış fişinden kısmi ya da tam iade; ödenen fiyat (indirimler dahil) üzerinden hesaplanır, aynı üründen kalan miktardan fazlası iade alınamaz
- İade parası nakit, karta, havale ile verilir ya da müşterinin veresiye hesabından düşülür; stok takibi olan ürünler stoğa döner
- 80 mm iade fişi; satış sayfasında iadeler, toplam iade ve net satış; yanlış iade silinebilir (satış iptal yetkisiyle)
- İadesi olan satış iptal edilemez (stok iki kez geri eklenmesin diye)
- Müşteri kartında "İade al": fişsiz (veresiye) alışverişlerde ürünlerle ya da yalnız tutarla iade; düzeltilebilir ve silinebilir
- Satışlar sayfasında fiş numarasıyla arama (müşterinin getirdiği fiş); gün sonu ve satışlar özetinde iadeler ve kasada olması gereken nakit
- Veresiye raporunda aylık satışlar iadeler düşülerek gösterilir; ekstre PDF'inde iade satırları ürünleriyle görünür
- Yeni yetki: müşteri iadesi alma (personelde varsayılan kapalı)
- Etiket yazdırma: raf fiyat etiketi ve ürün barkod etiketi; A4 hazır etiket kâğıtları (24, 21, 14, 40, 65'li) ve etiket yazıcısı (40×30, 50×30, 58×40, 100×50 mm)
- Etiket listesine ürün adı, USB/kamera ile barkod ya da "fiyatı şu tarihten beri değişenler" ile ekleme; ürün başına adet; ürün kartında "Etiket yazdır"
- Yarım kullanılmış A4 kâğıt için baştan atlanacak etiket sayısı; yazıcı kaydırma ayarı (mm); seçimler cihazda hatırlanır
- Barkodlar EAN-13 (geçerli 13 haneli kodlar) ya da Code 128 olarak basılır; barkodu olmayan ürünlerde stok kodu kullanılır
- Hızlı satışta müşteri aramasında "yeni müşteri olarak ekle"; eklenen müşteri satışa seçilir
- Düzeltme: menüde iki öğenin birden seçili görünmesi (ör. Çek / Senet Takvimi ile Çek / Senet Ekle)

## 1.0.1 — 2026-12-05 (Yayın öncesi kontrol)
- Güvenlik: Excel dışa aktarımında "=" ile başlayan ürün adları formül olarak değil düz metin olarak yazılır
- Uygulama arama motorlarına kapalı (robots.txt ve noindex başlığı); HTTPS'te HSTS
- HTTPS yönlendirmesi, sunucunun önündeki vekil sunucuda (nginx) döngüye girmez
- Erişilebilirlik: arama kutuları, süzgeçler ve satır alanlarına ekran okuyucu etiketleri; telefonda yalnız ikon kalan düğmelere ad
- Erişilebilirlik: açık gri zemindeki gri, kırmızı ve yeşil yazılar ile menü başlıkları yeterli kontrasta getirildi
- Hız: ikon dosyası 1,1 MB'tan 51 KB'a indi (yalnız kullanılan ikonlar)
- Yayın paketi: hostinge yüklenecek zip'i hazırlayan araç (kullanılmayan yazı tipleri ve kaynak dosyalar hariç, 130 MB yerine 7,5 MB)
- Sistem sayfasında uygulama sürümü

## 1.0.0 — 2026-12-05 (Faz 10: Stok takibi)
- Stok takibi ayarlardan açılır; açıkken menüde "Stok Durumu" ve "Stok Sayımı" görünür
- Hızlı satış, veresiye, tekliften veresiyeye aktarma, toptancı alışı ve iadesi stoğu kendiliğinden düşer/ekler
- Kayıt düzeltilince yalnız fark, silinince ya da satış iptal edilince tamamı geri alınır; hızlı satıştan gelen veresiye iki kez düşmez
- Stok sayımı ekranı: barkod (USB veya kamera) ya da adla ürün bulunur, sayılan miktar yazılıp Enter; takip kapalı ürünlerde takip kendiliğinden açılır
- Stok durumu: azalan, biten ve eksiye düşen ürünler, son sayım tarihi, stok değeri (maliyet yetkisi olanlara); azalanları tek tuşla eksik listesine ekleme
- Stok hareketleri: tarih, tür ve ürüne göre süzme; her hareketten kaynak belgeye geçiş
- Ürün kartında stok bölümü (son hareketler, açıklamalı elle giriş/çıkış); ürün formunda mevcut stok düzeltme
- Hızlı satış aramasında ürünün stoğu görünür
- Günlük özette ve ana sayfada azalan/biten stok
- Yeni yetkiler: stok görme (personelde varsayılan açık), sayım ve stok düzeltme
- Varsayılan açık yetkiler (stok görme, eksik listesine ekleme) mevcut personel hesaplarına da verildi

## 0.10.0 — 2026-12-05 (Faz 9: İnternet fiyat karşılaştırma)
- Ürün kartında arama düğmeleri: Akakçe, Cimri, Google Alışveriş, barkodla Google, Trendyol, Hepsiburada, n11 (liste ayarlardan değiştirilebilir)
- Ürün başına en çok 3 takip linki; sayfadaki fiyat otomatik okunur (ürün bilgisi etiketlerinden), okunamazsa elle girilir
- Fiyatlar ayarlanan aralıkla (varsayılan 24 saat) kontrol edilir; her değişiklik geçmişe yazılır
- Rakip, ayarlanan oranın üstünde daha ucuzsa bildirim (aynı fiyat için tek bildirim)
- "İnternet Fiyatları" ekranı: bizim fiyat, en düşük rakip fiyatı ve fark; pahalı / ucuz / okunamayan süzgeci, toplu kontrol
- Güvenlik: yalnız dışarıdaki http(s) adresleri okunur; iç ağ ve sunucunun kendisi engellenir
- Yeni yetki: internet fiyatlarını görme ve takip linki ekleme

## 0.9.0 — 2026-12-05 (Faz 8: Eksik listesi ve siparişler)
- Eksik listesi: barkod (USB veya kamera), ürün araması ya da serbest yazıyla ekleme; miktar, not, acil işareti
- Aynı ürün tekrar eklenince yeni satır açılmaz, miktar artar; acil eksikte sipariş yetkilisine bildirim
- Eksikler ürünün son alındığı toptancıya göre gruplanır; toptancı listeden değiştirilebilir
- "Stoğu azalanları ekle": stok takibi açık ve en az stoğun altına inen ürünler, en çok stoğa tamamlayacak miktarla
- Seçili eksiklerden tek tuşla toptancı siparişi; sipariş kalemleri, not ve istenen teslim tarihi düzenlenebilir
- Siparişi WhatsApp'tan düz metin olarak gönderme, metni kopyalama, PDF sipariş formu
- "Teslim al": kalemler alış formuna gelir, kaydedince toptancı hesabına işlenir, sipariş kapanır ve eksikler düşer
- Sipariş iptalinde kalemler eksik listesine geri döner
- Ürün kartında "Eksiklere ekle"; personel yalnız kendi eklediği eksikleri değiştirebilir
- Yeni yetki: eksik listesine ekleme (personelde varsayılan açık)

## 0.8.0 — 2026-12-05 (Faz 7: Hızlı satış ve fiş)
- Hızlı satış ekranı: USB barkod okuyucu, kamera, ürün adıyla arama, sık kullanılan ürün düğmeleri, serbest kalem
- "3*barkod" ile çoklu adet; aynı ürün tekrar okutulunca miktar artar; sepet sayfa yenilense de kaybolmaz
- Ödeme: nakit (alınan para ve para üstü), kart, havale, veresiye, parçalı (nakit + kart + havale, kalanı veresiye)
- Veresiyede satış kalemleriyle müşterinin hesabına yazılır, peşin kısım tahsilat olarak düşer; vade müşterinin ödeme gününe göre
- İndirimli toplam (yuvarlama), satırda fiyat değiştirme: yeni "indirim yapabilir" yetkisiyle
- 80 mm / 58 mm fiş: satış bitince otomatik yazdırma (ayarlardan kapatılabilir), üst ve alt yazı, KDV dökümü
- Satışlar listesi ve gün sonu raporu (ödeme şekline göre, iptaller, kullanıcıya göre, brüt kâr)
- Satış iptali: stok ve veresiye kayıtları geri alınır; iptal nedeni saklanır
- Stok takibi açık ürünlerde satışta stok düşer
- Satış anındaki maliyet saklanır (kâr raporu için)
- Yeni yetkiler: satışta indirim, geçmiş satışlar ve gün sonu, satış iptali; yetkisi olmayan personel yalnız kendi bugünkü satışlarını görür
- Ana sayfada bugünkü satış kartı; mobil alt menüde "Hızlı Satış"

## 0.7.0 — 2026-12-05 (Faz 6: Fiyat teklifleri)
- Teklif hazırlama: kayıtlı müşteri veya yalnız isimle; ürün, barkod, kamera ve serbest satır (işçilik, nakliye)
- Fiyatlar KDV dahil veya hariç girilir; teklifte KDV dahil ya da hariç gösterim seçilir; satır ve toplu iskonto
- Geçerlilik tarihi (varsayılan gün ayarlardan), şartlar ve notlar (varsayılan metin ayarlardan), isteğe bağlı banka hesapları
- A4 PDF (logo, KDV dökümü, banka, karekod), tarayıcıdan yazdırma, telefonda PDF paylaşma
- Müşteriye giriş gerektirmeyen online teklif bağlantısı; WhatsApp ile gönderme, açılma sayısı, bağlantıyı yenileme
- Durumlar: taslak, gönderildi, kabul, red; geçerliliği dolan açık teklifler "süresi doldu" görünür
- Kabul edilen teklif tek tuşla müşterinin hesabına veresiye olarak aktarılır
- Teklif kopyalama; müşteri kartından teklif hazırlama

## 0.6.0 — 2026-12-05 (Faz 5: Bildirimler ve ana sayfa)
- Günlük özet (ayarlanan saatte): vadesi yaklaşan ve geçen çek/senetler, geciken veresiyeler, toptancı alış vadeleri
- Çek/senet hatırlatma günleri ve vade günü; geciken müşteri ilk gecikme gününde ve ayarlanan aralıkla tekrar bildirilir
- Tarayıcı / telefon bildirimi (Web Push): her kullanıcı kendi cihazında açar, yalnız yetkisi olan konuları alır; iPhone'da ana ekrana eklenen uygulamada çalışır
- E-posta ve Telegram'a tek mesajlık günlük özet
- Zamanlanmış görev (yedek, kur vb.) hata verirse yöneticiye bildirim
- Bildirim merkezi ve üst çubukta okunmamış sayısı; cihaz listesi, cihazlara deneme gönderme
- Bildirim ayarlarında "tüm kanallara deneme" ve "günlük özeti şimdi gönder"
- Ana sayfada bugünkü veresiye ve tahsilat; rapor yetkisi olanlara bu ayın toplamları
- 90 günden eski bildirimler otomatik silinir

## 0.5.0 — 2026-12-05 (Faz 4: Çek ve senetler)
- Alınan ve verilen çek/senet takibi: no, banka, şube, keşideci/borçlu, vade, not, fotoğraf (telefonda kamera)
- Müşteriden çek/senetle tahsilat alınca portföye eklenir; toptancıya çek/senetle ödeme yapınca verilenlere eklenir
- Ayrı ekrandan çek/senet girişi; müşteri veya toptancı seçilirse cari hesaba kendiliğinden işlenir
- Durumlar: portföyde, tahsile verildi, tahsil edildi, toptancıya ciro, müşteriye iade, karşılıksız; verilenlerde ödendi ve geri alındı
- Ciro edilen çek toptancının hesabına ödeme olarak düşer; karşılıksız çıkarsa müşterinin borcu ve toptancıya borcumuz geri yazılır
- Her işlem geçmişe yazılır, son işlem cari etkileriyle birlikte geri alınabilir; işlem görmüş çekin tutarı ve bağlı tahsilatı değiştirilemez
- Aylık takvim (gün gün alınan/verilen toplamlar), vadesi geçmiş ve sonuçlanmamış olanlar, durum ve metin araması
- Ana sayfada 14 gün içinde tahsil edilecek çek/senetler; toptancı ödemeleri listesi verilen çeklerle birlikte
- Müşteri ve toptancı kartlarında ilgili çek/senetler
- Faz 3'te girilen çek/senet ödemeleri yeni listeye aktarıldı

## 0.4.0 — 2026-12-05 (Faz 3: Toptancılar)
- Toptancı listesi ve kartı: borcumuz, vadesi geçen, yetkili, telefon, IBAN (kopyalanabilir), vade günü, devreden bakiye
- Alış girişi: ürünlerle (barkod, USB okuyucu, kamera, serbest satır) veya sadece fatura toplamı; fatura no, KDV dahil/hariç, iskonto
- Alış fiyatlarıyla ürün maliyetini güncelleme; otomatik fiyatlı ürünlerin satış fiyatı yeniden hesaplanır (dövizli ürünler atlanır)
- Vade yazılmazsa toptancının vade günü uygulanır
- Toptancıya ödeme: nakit, kredi kartı (kart adıyla), havale/EFT (hangi hesabımızdan), çek ve senet (no, banka, vade)
- Toptancıya iade
- Yaklaşan ödemeler listesi (vadesi gelen alışlar ve verilen çek/senetler); ana sayfada 14 günlük özet
- Ürün kartında son alınan toptancı ve tarih; fiyat geçmişinde "Alış" kaynağı
- WhatsApp bağlantısı yalnız cep telefonlarında gösterilir

## 0.3.0 — 2026-12-05 (Faz 2: Müşteriler ve veresiye)
- Müşteri listesi: borçlu / geciken / alacaklı süzgeci, toplam alacak ve vadesi geçen tutar
- Müşteri kartı: bakiye, hesap hareketleri, ödenmemiş veresiyeler (en eski borçtan düşülerek), borç limiti uyarısı, devreden bakiye
- Veresiye girişi: ürün arama, USB okuyucu ve kamera ile barkod, aynı ürün okutulunca miktar artar, KDV dahil/hariç, satır iskontosu, serbest satır, sadece tutar girişi, vade
- Veresiye ekranından hızlı müşteri ve hızlı ürün ekleme (personel de kullanabilir)
- Tahsilat: nakit, kart, havale/EFT, çek, senet; kalan borç önizlemesi
- Düzeltme ve silme ayrı yetkiye bağlı, her işlem kayıtlara yazılır
- Hesap ekstresi PDF (logo, ürün ayrıntısı, banka hesapları, karekod), indirme ve telefonda paylaşma
- Müşterinin karekodla açtığı online ekstre (giriş gerektirmez, IBAN kopyalama, bağlantı yenilenebilir)
- WhatsApp ile ekstre bağlantısı gönderme
- Veresiye raporu: alacak yaşlandırma, son 6 ay veresiye/tahsilat, borçlu listesi
- Ana sayfada veresiye özeti ve son hareketler
- Tutar alanlarında "1.500" artık bin beş yüz olarak okunur

## 0.2.0 — 2026-12-05 (Faz 1: Ürünler ve kur)
- Ürün kartı: otomatik stok kodu, mağaza içi EAN-13 barkod üretimi, fotoğraf (telefonda kamera, otomatik küçültme), kategori, marka, birim, KDV, raf
- Maliyet TL/USD/EUR; kâr oranından otomatik ya da elle satış fiyatı; ayarlanabilir yukarı yuvarlama
- Altınkaynak döviz ve altın kurları, saat başı güncelleme; dövizli ürün fiyatları kurla otomatik güncellenir
- Ana sayfada Dolar / Euro / Gram Altın
- Barkod okuma ekranı: telefon kamerası, USB okuyucu veya elle; ürün yoksa o barkodla yeni ürün
- Excel (xlsx/csv) ile önizlemeli toplu ürün yükleme ve güncelleme; şablon ve mevcut liste indirme
- Fiyat geçmişi; personel maliyet ve kârı göremez
- Stok altyapısı (alanlar ve hareket tablosu hazır, ayardan açılır)
- Ayarlar: Fiyat ve Ürün, Kategoriler sekmeleri
- Hatalı zamanlanmış görevler 5 dakika sonra tekrar denenir


## 0.1.0 — 2026-12-05 (Faz 0: Altyapı)
- Docker yerel ortam (PHP 8.3, MariaDB 10.11, phpMyAdmin, Mailpit, cron)
- Kurulum sihirbazı, giriş, "beni hatırla", hatalı giriş kilidi
- Yönetici / personel rolleri, seçilebilir yetkiler
- Ayarlar: firma ve logo, KDV oranları, birimler, banka hesapları (IBAN doğrulama), SMTP, Telegram, bildirim zamanları, kayıt/yedek
- İşlem kayıtları (süre sonunda otomatik silinir)
- Yedekleme (veritabanı + dosyalar, zip), Telegram/e-posta ile gönderim
- Sistem: veritabanı güncellemeleri, zamanlanmış görevler, web cron
- PWA (telefona uygulama olarak eklenebilir)
