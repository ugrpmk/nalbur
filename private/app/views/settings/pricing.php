<?php
use App\Core\View;
use App\Services\Pricing;

$rounding = (string) setting('price.rounding');
?>
<?= View::partial('settings/_tabs', ['tab' => $tab]) ?>

<form method="post" action="/ayarlar/fiyat">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Fiyatlandırma</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="rounding">Satış fiyatı yuvarlama (yukarı)</label>
                        <select class="form-select" id="rounding" name="rounding">
                            <?php foreach (Pricing::ROUNDING_OPTIONS as $k => $l): ?>
                                <option value="<?= e($k) ?>" <?= $rounding === (string) $k ? 'selected' : '' ?>><?= e($l) ?></option>
                            <?php endforeach ?>
                        </select>
                        <div class="form-text">Ör. 50 kuruşa: 123,17 TL → 123,50 TL. Değiştirince otomatik fiyatlı ürünler yeniden hesaplanır.</div>
                    </div>
                    <?= View::partial('partials/field', ['name' => 'default_profit', 'label' => 'Varsayılan kâr oranı (%)', 'value' => str_replace('.', ',', (string) setting('price.default_profit')),
                        'attrs' => 'inputmode="decimal"', 'help' => 'Kategorisinde kâr oranı tanımlı olmayan yeni ürünlerde kullanılır']) ?>
                    <?= View::partial('partials/field', ['name' => 'rates_interval', 'label' => 'Kur güncelleme sıklığı (dakika)', 'type' => 'number', 'value' => setting('rates.interval_minutes'),
                        'attrs' => 'min="15" max="1440"', 'help' => 'En az 15 dakika']) ?>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Ürün kodları ve stok</div>
                <div class="card-body">
                    <?= View::partial('partials/field', ['name' => 'code_prefix', 'label' => 'Stok kodu ön eki', 'value' => setting('product.code_prefix'),
                        'help' => 'Otomatik stok kodları: ' . setting('product.code_prefix') . '-000001']) ?>
                    <?= View::partial('partials/field', ['name' => 'barcode_prefix', 'label' => 'Mağaza içi barkod ön eki', 'value' => setting('product.barcode_prefix'),
                        'attrs' => 'inputmode="numeric"', 'help' => 'Barkodu olmayan ürünlere verilen EAN-13 kodların başlangıcı (20-29 mağaza içi kullanım içindir)']) ?>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" name="stock_enabled" value="1" id="stock_enabled" <?= setting('stock.enabled') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="stock_enabled">Stok takibi açık</label>
                    </div>
                    <div class="form-text">Şimdilik kapalı kalabilir. Açıldığında ürün sayfalarında stok miktarı görünür; stok giriş/çıkış ekranları sonraki aşamada eklenecek.</div>
                </div>
            </div>
        </div>
        <div class="col-12">
            <div class="card">
                <div class="card-header">Fiyat teklifleri</div>
                <div class="card-body">
                    <div class="row">
                        <?= View::partial('partials/field', ['name' => 'quote_valid_days', 'label' => 'Geçerlilik süresi (gün)', 'type' => 'number', 'value' => setting('quote.valid_days'),
                            'attrs' => 'min="0" max="365"', 'col' => 'col-md-4 mb-3', 'help' => 'Yeni teklifte "geçerlilik tarihi" bu kadar gün sonrası gelir. 0: tarih yazılmaz']) ?>
                        <div class="col-md-8 mb-3 d-flex align-items-end">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" name="quote_show_banks" value="1" id="quote_show_banks" <?= setting('quote.show_banks') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="quote_show_banks">Tekliflerde banka hesapları varsayılan olarak gösterilsin</label>
                            </div>
                        </div>
                    </div>
                    <?= View::partial('partials/field', ['name' => 'quote_terms', 'label' => 'Varsayılan teklif şartları', 'type' => 'textarea', 'rows' => 4, 'value' => setting('quote.terms'),
                        'attrs' => 'maxlength="2000"', 'col' => 'mb-0', 'help' => 'Her yeni teklifin altına gelir; teklifte değiştirilebilir']) ?>
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-header">Hızlı satış fişi</div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="receipt_width">Fiş yazıcısı kağıdı</label>
                            <select class="form-select" id="receipt_width" name="receipt_width">
                                <?php foreach (['80' => '80 mm', '58' => '58 mm'] as $k => $l): ?>
                                    <option value="<?= $k ?>" <?= setting('receipt.width') === $k ? 'selected' : '' ?>><?= $l ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-8 mb-3 d-flex flex-column justify-content-end gap-1">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" name="receipt_auto_print" value="1" id="receipt_auto_print" <?= setting('receipt.auto_print') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="receipt_auto_print">Satış bitince fiş yazdırma penceresi açılsın</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" name="receipt_show_vat" value="1" id="receipt_show_vat" <?= setting('receipt.show_vat') === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="receipt_show_vat">Fişte KDV dökümü gösterilsin</label>
                            </div>
                        </div>
                    </div>
                    <?= View::partial('partials/field', ['name' => 'receipt_header', 'label' => 'Fiş üst yazısı', 'type' => 'textarea', 'rows' => 2, 'value' => setting('receipt.header'),
                        'attrs' => 'maxlength="300"', 'help' => 'Firma adı, adres ve telefonun altına basılır (isteğe bağlı)']) ?>
                    <?= View::partial('partials/field', ['name' => 'receipt_footer', 'label' => 'Fiş alt yazısı', 'type' => 'textarea', 'rows' => 2, 'value' => setting('receipt.footer'),
                        'attrs' => 'maxlength="300"', 'col' => 'mb-0']) ?>
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-header">İnternet fiyat karşılaştırma</div>
                <div class="card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="pw_enabled" value="1" id="pw_enabled" <?= setting('price_watch.enabled') === '1' ? 'checked' : '' ?>>
                        <label class="form-check-label" for="pw_enabled">Takip linklerindeki fiyatlar otomatik okunsun</label>
                    </div>
                    <div class="row">
                        <?= View::partial('partials/field', ['name' => 'pw_interval', 'label' => 'Kontrol sıklığı (saat)', 'value' => setting('price_watch.interval_hours'),
                            'attrs' => 'inputmode="numeric"', 'col' => 'col-md-4 mb-3', 'help' => '6 ile 168 saat arası']) ?>
                        <?= View::partial('partials/field', ['name' => 'pw_alert', 'label' => 'Uyarı eşiği (%)', 'value' => setting('price_watch.alert_percent'),
                            'attrs' => 'inputmode="decimal"', 'col' => 'col-md-4 mb-3', 'help' => 'Rakip bu oranda daha ucuzsa bildirim gelir; 0 kapalı']) ?>
                    </div>
                    <?= View::partial('partials/field', ['name' => 'pw_sites', 'label' => 'Arama düğmeleri', 'type' => 'textarea', 'rows' => 6, 'value' => setting('price_watch.search_sites'),
                        'attrs' => 'maxlength="3000" spellcheck="false"', 'col' => 'mb-0',
                        'help' => 'Her satıra "Ad|adres": {q} yerine ürün adı, {barkod} yerine barkod yazılır. Adres https:// ile başlamalı.']) ?>
                </div>
            </div>
            <div class="card mt-3" id="foto">
                <div class="card-header">Ürün fotoğrafı bulma</div>
                <div class="card-body">
                    <p class="small text-secondary">Ürün sayfasındaki "İnternetten bul" ve Ürünler → Fotoğraflar ekranı; barkod veritabanlarında ve fiyat takip linklerinde anahtarsız arar. Ürün adı, barkod veya stok koduyla internette görsel araması için Brave Search API anahtarı gerekir.</p>
                    <?php $hasKey = trim((string) setting('images.brave_key')) !== ''; ?>
                    <label class="form-label" for="brave_key">Brave Search API anahtarı</label>
                    <input type="password" class="form-control" id="brave_key" name="brave_key" autocomplete="off" spellcheck="false"
                           placeholder="<?= $hasKey ? 'Kayıtlı — değiştirmek için yenisini yazın' : 'Anahtarı yapıştırın' ?>">
                    <div class="form-text">api-dashboard.search.brave.com adresinden hesap açıp "Search" planında anahtar oluşturun. Her ay verilen ücretsiz kredi küçük bir mağaza için genelde yeterlidir; kart bilgisi isteyebilir.</div>
                    <?php if ($hasKey): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="brave_key_remove" value="1" id="brave_key_remove">
                            <label class="form-check-label" for="brave_key_remove">Kayıtlı anahtarı sil</label>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </div>
    <div class="mt-3"><button class="btn btn-dark">Kaydet</button></div>
</form>
