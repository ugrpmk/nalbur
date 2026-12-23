<div class="modal fade" id="customer-modal" tabindex="-1" aria-labelledby="customer-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="customer-quick-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6" id="customer-modal-title">Yeni müşteri</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="qc-name">Ad soyad / firma <span class="text-danger">*</span></label>
                    <input class="form-control" id="qc-name" name="name" required maxlength="150">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="qc-phone">Cep telefonu</label>
                    <input class="form-control" id="qc-phone" name="phone" type="tel" inputmode="tel" placeholder="05xx xxx xx xx">
                </div>
                <div class="alert alert-danger small d-none" id="qc-error"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link text-secondary" data-bs-dismiss="modal">Vazgeç</button>
                <button class="btn btn-dark">Müşteriyi ekle</button>
            </div>
        </form>
    </div>
</div>
