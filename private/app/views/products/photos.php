<?php
$list = array_map(fn ($p) => [
    'id' => (int) $p['id'],
    'name' => $p['name'],
    'code' => trim(($p['barcode'] ?: '') . ' · ' . $p['stock_code'], ' ·'),
    'query' => App\Services\ProductImages::defaultQuery($p),
], $products);
?>
<?php if (!$products): ?>
    <div class="empty-state">
        <?= icon('images', 'empty-icon') ?>
        <p class="mb-1 fw-semibold">Tüm aktif ürünlerin fotoğrafı var.</p>
        <a href="/urunler" class="btn btn-light mt-2">Ürünlere dön</a>
    </div>
<?php else: ?>
    <?php if (!$hasKey): ?>
        <div class="alert alert-light border small">
            Otomatik arama barkod veritabanlarına ve fiyat takip linklerine bakar; Türkiye'deki ürünlerin çoğu bunlarda yok.
            Ürün adıyla aramak için <strong>Google Görseller</strong> düğmesine basın, beğendiğiniz görselin adresini kopyalayıp "Bağlantıdan ekle" kutusuna yapıştırın.
        </div>
    <?php endif ?>
    <div class="card mb-3">
        <div class="card-body">
            <div class="pf-queue">
                <div class="pf-thumb" id="pq-thumb"><?= icon('box-seam') ?></div>
                <div class="flex-grow-1 min-w-0">
                    <div class="small text-secondary"><span id="pq-pos">1</span> / <?= count($list) ?><?= $total > count($list) ? ' (toplam ' . $total . ' fotoğrafsız ürün)' : ' fotoğrafsız ürün' ?></div>
                    <a href="#" id="pq-name" class="fw-semibold d-block text-truncate" target="_blank"></a>
                    <div class="small text-secondary" id="pq-code"></div>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <button type="button" class="btn btn-light" id="pq-prev" aria-label="Önceki ürün"><?= icon('chevron-left') ?></button>
                    <button type="button" class="btn btn-light" id="pq-next">Atla <?= icon('chevron-right') ?></button>
                </div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <p class="small text-secondary mb-2">Uygun görsele dokunun; ürüne eklenir ve sıradaki ürüne geçilir.</p>
            <div id="photo-finder"></div>
        </div>
    </div>

    <script src="<?= asset('js/photo-finder.js') ?>"></script>
    <script>
    (() => {
        const list = <?= json_encode($list, JSON_UNESCAPED_UNICODE) ?>;
        const $ = (id) => document.getElementById(id);
        let i = 0;
        const finder = PhotoFinder($('photo-finder'), {
            productId: list[0].id,
            query: list[0].query,
            onAttach: (res) => {
                $('pq-thumb').innerHTML = `<img src="${res.thumb}" alt="">`;
                list[i].done = true;
                setTimeout(() => go(i + 1), 700);
            },
        });
        const go = (n) => {
            if (n >= list.length) {
                $('pq-name').textContent = 'Liste bitti';
                $('photo-finder').innerHTML = '<div class="pf-empty">Listedeki ürünlerin sonuna geldiniz. Sayfayı yenileyerek fotoğrafı hâlâ olmayanları yeniden görebilirsiniz.</div>';
                return;
            }
            i = Math.max(0, n);
            const p = list[i];
            $('pq-pos').textContent = i + 1;
            $('pq-name').textContent = p.name;
            $('pq-name').href = '/urunler/' + p.id;
            $('pq-code').textContent = p.code;
            $('pq-thumb').innerHTML = <?= json_encode(icon('box-seam')) ?>;
            finder.setProduct(p.id, p.query);
            finder.search();
        };
        $('pq-next').addEventListener('click', () => go(i + 1));
        $('pq-prev').addEventListener('click', () => go(i - 1));
        go(0);
    })();
    </script>
<?php endif ?>
