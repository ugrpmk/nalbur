// İnternetten ürün fotoğrafı bulma: PhotoFinder(kök eleman, { productId, query, onAttach })
(() => {
    'use strict';
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    window.PhotoFinder = (root, opts) => {
        root.innerHTML = `
            <form class="pf-search input-group mb-2">
                <input type="search" class="form-control" name="q" placeholder="${esc(opts.query)}" aria-label="Arama metni">
                <button class="btn btn-dark">Ara</button>
                <a class="btn btn-light pf-google" target="_blank" rel="noopener noreferrer" title="Google Görseller'de yeni sekmede ara">Google Görseller</a>
            </form>
            <div class="form-text mt-0 mb-2">Boş bırakılırsa barkod, fiyat takip linkleri ve ürün adıyla aranır. Başka bir ad, model ya da stok kodu yazabilirsiniz.</div>
            <div class="pf-notes small text-secondary mb-2"></div>
            <div class="pf-grid"></div>
            <details class="pf-link mt-3">
                <summary class="small">Bağlantıdan ekle (ürün sayfası ya da görsel adresi)</summary>
                <div class="form-text mt-2">Google Görseller'de görseli açıp büyük hâline sağ tıklayın → "Resim adresini kopyala" (telefonda görsele basılı tutun), sonra buraya yapıştırın.</div>
                <form class="input-group mt-2">
                    <input type="url" class="form-control" name="url" placeholder="https://..." required aria-label="Bağlantı">
                    <button class="btn btn-light">Getir</button>
                </form>
            </details>`;
        const grid = root.querySelector('.pf-grid');
        const notes = root.querySelector('.pf-notes');
        const qInput = root.querySelector('[name=q]');
        const google = root.querySelector('.pf-google');
        const linkBox = root.querySelector('.pf-link');
        const linkInput = linkBox.querySelector('[name=url]');
        let busy = false;

        // Google Görseller: yazılan metin, yoksa ürün adı
        const updateGoogle = () => {
            google.href = 'https://www.google.com/search?tbm=isch&q=' + encodeURIComponent(qInput.value.trim() || opts.query);
        };
        qInput.addEventListener('input', updateGoogle);
        google.addEventListener('click', () => { updateGoogle(); linkBox.open = true; });
        updateGoogle();
        // Adres yapıştırılınca hemen getir
        linkInput.addEventListener('paste', () => setTimeout(() => {
            if (/^https?:\/\/\S+$/i.test(linkInput.value.trim())) linkBox.querySelector('form').requestSubmit();
        }, 0));

        const show = (data) => {
            notes.innerHTML = (data.notes || []).map(esc).join('<br>');
            if (!data.items.length) {
                grid.innerHTML = '<div class="pf-empty">Görsel bulunamadı. Farklı bir arama metni deneyin ya da bağlantıdan ekleyin.</div>';
                return;
            }
            grid.innerHTML = data.items.map((it, i) => `
                <button type="button" class="pf-tile" data-i="${i}" title="${esc(it.title || it.source)}">
                    <img src="${esc(it.thumb)}" alt="" loading="lazy" referrerpolicy="no-referrer" onerror="this.closest('.pf-tile')?.remove()">
                    <span class="pf-src">${esc(it.source)}</span>
                </button>`).join('');
            grid._items = data.items;
        };
        const run = async (fn) => {
            if (busy) return;
            busy = true;
            grid.innerHTML = '<div class="pf-empty"><span class="spinner-border spinner-border-sm"></span> Aranıyor…</div>';
            notes.textContent = '';
            try { show(await fn()); } catch (e) { grid.innerHTML = `<div class="pf-empty text-danger">${esc(e.message)}</div>`; }
            busy = false;
        };
        const search = () => run(() => api(`/urunler/${opts.productId}/foto-ara?q=${encodeURIComponent(root.querySelector('[name=q]').value.trim())}`));

        root.querySelector('.pf-search').addEventListener('submit', (e) => { e.preventDefault(); search(); });
        root.querySelector('.pf-link form').addEventListener('submit', (e) => {
            e.preventDefault();
            const body = new FormData();
            body.append('url', e.target.url.value.trim());
            run(() => api(`/urunler/${opts.productId}/foto-link`, { method: 'POST', body }));
        });
        grid.addEventListener('click', async (e) => {
            const tile = e.target.closest('.pf-tile');
            if (!tile || busy) return;
            const it = grid._items[+tile.dataset.i];
            busy = true;
            tile.classList.add('is-saving');
            try {
                const body = new FormData();
                body.append('url', it.url);
                const res = await api(`/urunler/${opts.productId}/foto-ekle`, { method: 'POST', body });
                tile.classList.remove('is-saving');
                tile.classList.add('is-done');
                opts.onAttach?.(res);
            } catch (err) {
                tile.classList.remove('is-saving');
                tile.classList.add('is-failed');
                tile.querySelector('.pf-src').textContent = err.message;
                // Büyük görsel açılmadıysa küçük önizlemeyi dene (görsel aramasından gelenlerde)
                if (it.thumb && it.thumb !== it.url && !it._triedThumb) {
                    it._triedThumb = true;
                    it.url = it.thumb;
                    tile.querySelector('.pf-src').textContent = 'Asıl görsel indirilemedi; tekrar tıklayın (küçük önizleme eklenir)';
                    tile.classList.remove('is-failed');
                }
            }
            busy = false;
        });
        return { search, setProduct: (id, query) => { opts.productId = id; opts.query = query; qInput.value = ''; qInput.placeholder = query; linkInput.value = ''; updateGoogle(); } };
    };
})();
