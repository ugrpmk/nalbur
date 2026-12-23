<div class="row g-3">
    <div class="col-lg-6">
        <form method="post" action="/urunler/aktar/onizle" enctype="multipart/form-data" class="card" data-loading="Dosya okunuyor...">
            <?= csrf_field() ?>
            <div class="card-header">Excel'den ürün yükle</div>
            <div class="card-body">
                <input type="file" name="file" class="form-control mb-2" aria-label="Excel veya CSV dosyası" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv" required>
                <div class="form-text">.xlsx veya .csv. Yüklemeden önce önizleme gösterilir, onaylamadan hiçbir şey kaydedilmez.</div>
            </div>
            <div class="card-footer"><button class="btn btn-dark"><?= icon('upload') ?> Önizle</button></div>
        </form>

        <div class="card mt-3">
            <div class="card-header">Dosyaları indir</div>
            <div class="list-group list-group-flush">
                <a href="/urunler/aktar/sablon" class="list-group-item list-group-item-action d-flex gap-3 align-items-center">
                    <?= icon('file-earmark-plus', 'fs-4 text-secondary') ?>
                    <span><strong>Boş şablon</strong><br><small class="text-secondary">Yeni ürünleri doldurup yüklemek için</small></span>
                </a>
                <a href="/urunler/aktar/disari" class="list-group-item list-group-item-action d-flex gap-3 align-items-center">
                    <?= icon('file-earmark-arrow-down', 'fs-4 text-secondary') ?>
                    <span><strong>Mevcut ürün listesi</strong><br><small class="text-secondary">Fiyatları Excel'de toplu düzenleyip geri yüklemek için</small></span>
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">Nasıl çalışır?</div>
            <div class="card-body small">
                <ul class="ps-3">
                    <li class="mb-2">İlk satır başlık olmalı. Sütun sırası önemli değil, olmayan sütunlar atlanır.</li>
                    <li class="mb-2"><strong>Stok Kodu</strong> veya <strong>Barkod</strong> mevcut bir ürünle eşleşirse o ürün <strong>güncellenir</strong>, eşleşmezse <strong>yeni ürün</strong> eklenir.</li>
                    <li class="mb-2">Güncellemede boş bırakılan hücreler mevcut değeri değiştirmez. Sadece "Maliyet" sütunu olan bir dosyayla tüm maliyetleri güncelleyebilirsiniz.</li>
                    <li class="mb-2"><strong>Kâr %</strong> doluysa satış fiyatı otomatik hesaplanır; boşsa ve <strong>Satış Fiyatı</strong> doluysa o fiyat kullanılır.</li>
                    <li class="mb-2">Para birimi: TL, USD veya EUR. Evet/hayır alanları: E / H.</li>
                    <li>Kategori yoksa otomatik oluşturulur. Birim ve KDV oranı ayarlarda tanımlı olmalı.</li>
                </ul>
                <p class="mb-1 fw-semibold">Tanınan sütunlar</p>
                <div class="d-flex flex-wrap gap-1">
                    <?php foreach ($headers as $h): ?><span class="badge text-bg-light border fw-normal"><?= e($h) ?></span><?php endforeach ?>
                </div>
            </div>
        </div>
    </div>
</div>
