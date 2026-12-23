<?php
use App\Core\View;

$hasToken = setting('telegram.bot_token') !== '';
?>
<?= View::partial('settings/_tabs', ['tab' => $tab]) ?>

<div class="row g-3">
    <div class="col-lg-7">
        <form method="post" action="/ayarlar/telegram" class="card" autocomplete="off">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" name="enabled" value="1" id="enabled" <?= setting('telegram.enabled') === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="enabled">Telegram bildirimleri açık</label>
                </div>
                <?= View::partial('partials/field', [
                    'name' => 'bot_token', 'label' => 'Bot anahtarı (token)', 'type' => 'password', 'value' => '',
                    'attrs' => 'autocomplete="off"',
                    'help' => $hasToken ? 'Kayıtlı anahtar var. Değiştirmek istemiyorsanız boş bırakın.' : 'BotFather\'dan aldığınız anahtar',
                ]) ?>
                <?= View::partial('partials/field', [
                    'name' => 'chat_id', 'label' => 'Sohbet kimliği (chat id)', 'value' => setting('telegram.chat_id'),
                    'help' => 'Bilmiyorsanız sağdaki "Sohbeti bul" düğmesini kullanın.',
                ]) ?>
            </div>
            <div class="card-footer d-flex flex-wrap gap-2">
                <button class="btn btn-dark">Kaydet</button>
                <?php if ($hasToken): ?>
                    <button class="btn btn-outline-secondary" form="tg-find" name="action" value="find_chat">Sohbeti bul</button>
                    <button class="btn btn-outline-secondary" form="tg-test">Deneme mesajı gönder</button>
                <?php endif ?>
            </div>
        </form>
        <form id="tg-find" method="post" action="/ayarlar/telegram/test"><?= csrf_field() ?><input type="hidden" name="action" value="find_chat"></form>
        <form id="tg-test" method="post" action="/ayarlar/telegram/test"><?= csrf_field() ?></form>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Kurulum adımları</div>
            <div class="card-body small">
                <ol class="mb-0 ps-3">
                    <li class="mb-2">Telegram'da <strong>@BotFather</strong> ile konuşun, <code>/newbot</code> yazın ve bota bir ad verin.</li>
                    <li class="mb-2">BotFather'ın verdiği anahtarı (<code>123456:ABC...</code>) yukarıya yapıştırıp kaydedin.</li>
                    <li class="mb-2">Telegram'da kendi botunuzu açıp <strong>Başlat</strong>'a basın ve "merhaba" yazın.</li>
                    <li class="mb-2"><strong>Sohbeti bul</strong> düğmesine basın; kimlik otomatik kaydedilir.</li>
                    <li><strong>Deneme mesajı gönder</strong> ile kontrol edin.</li>
                </ol>
                <p class="mt-3 mb-0 text-secondary">Bildirimlerin birden fazla kişiye gitmesi için bir Telegram grubu açıp botu gruba ekleyin, gruba bir mesaj yazın ve "Sohbeti bul"a basın.</p>
            </div>
        </div>
    </div>
</div>
