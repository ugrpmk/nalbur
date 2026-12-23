<div class="modal fade" id="scanner-modal" tabindex="-1" aria-label="Barkod okut">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content scanner-content">
            <div class="modal-header">
                <h2 class="modal-title fs-6">Barkodu kameraya gösterin</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body p-0">
                <div id="scanner-view" class="scanner-view"></div>
                <div class="scanner-msg" id="scanner-msg"></div>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-light" id="scanner-torch" hidden><?= icon('lightbulb') ?> Fener</button>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Kapat</button>
            </div>
        </div>
    </div>
</div>
<script src="<?= asset('vendor/html5-qrcode/html5-qrcode.min.js') ?>"></script>
<script src="<?= asset('js/scanner.js') ?>"></script>
