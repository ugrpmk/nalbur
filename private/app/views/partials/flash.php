<?php
$messages = $_SESSION['_flash'] ?? [];
unset($_SESSION['_flash']);
foreach ($messages as $m): ?>
    <div class="alert alert-<?= e($m['type']) ?> alert-dismissible fade show" role="alert">
        <?= e($m['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Kapat"></button>
    </div>
<?php endforeach;
