# Üçüncü taraf yazılımlar

Barkod Sistemi'nin kendi kodu **GPL-2.0-or-later** lisanslıdır ([LICENSE](LICENSE)).
Pakette aşağıdaki açık kaynak bileşenler kendi lisanslarıyla dağıtılır; lisans metinleri
her bileşenin klasöründedir.

| Bileşen | Kullanım | Lisans | Klasör |
|---|---|---|---|
| [mPDF](https://github.com/mpdf/mpdf) | PDF çıktıları | GPL-2.0-only | `private/vendor/mpdf/mpdf` |
| [mPDF shim ve log yardımcıları](https://github.com/mpdf) | mPDF bağımlılığı | MIT | `private/vendor/mpdf` |
| [FPDI](https://github.com/Setasign/FPDI) | mPDF bağımlılığı | MIT | `private/vendor/setasign/fpdi` |
| [PHPMailer](https://github.com/PHPMailer/PHPMailer) | E-posta | LGPL-2.1-only | `private/vendor/phpmailer/phpmailer` |
| [OpenSpout](https://github.com/openspout/openspout) | Excel okuma/yazma | MIT | `private/vendor/openspout/openspout` |
| [php-qrcode](https://github.com/chillerlan/php-qrcode), php-settings-container | QR kod | MIT | `private/vendor/chillerlan` |
| [DeepCopy](https://github.com/myclabs/DeepCopy) | mPDF bağımlılığı | MIT | `private/vendor/myclabs/deep-copy` |
| [random_compat](https://github.com/paragonie/random_compat) | mPDF bağımlılığı | MIT | `private/vendor/paragonie/random_compat` |
| [PSR arayüzleri](https://github.com/php-fig) | mPDF bağımlılığı | MIT | `private/vendor/psr` |
| [Bootstrap](https://github.com/twbs/bootstrap) | Arayüz | MIT | `public_html/assets/vendor/bootstrap` |
| [Bootstrap Icons](https://github.com/twbs/icons) | İkonlar | MIT | `public_html/assets/vendor/icons` |
| [html5-qrcode](https://github.com/mebjas/html5-qrcode) | Kamerayla barkod okuma | Apache-2.0 | `public_html/assets/vendor/html5-qrcode` |
| [DejaVu yazı tipleri](https://dejavu-fonts.github.io) | PDF ve ikon yazıları | Bitstream Vera / kamu malı | `private/vendor/mpdf/mpdf/ttfonts` |

mPDF yalnız GPL sürüm 2 ile dağıtıldığı için sunucu tarafındaki uygulama mPDF ile birlikte
GPL sürüm 2 koşullarıyla dağıtılır. Paketten, kullanılmayan mPDF yazı tipleri çıkarılmıştır;
kütüphanelerin kodu değiştirilmemiştir.
