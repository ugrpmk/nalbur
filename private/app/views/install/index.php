<?php use App\Core\View; ?>
<p class="text-secondary small">İlk kurulum: firma adını ve yönetici hesabını oluşturun. Veritabanı tabloları otomatik hazırlanır.</p>
<form method="post" action="/kurulum">
    <?= csrf_field() ?>
    <?= View::partial('partials/field', ['name' => 'company_name', 'label' => 'Firma adı', 'required' => true, 'value' => '']) ?>
    <?= View::partial('partials/field', ['name' => 'name', 'label' => 'Adınız soyadınız', 'required' => true, 'value' => '']) ?>
    <?= View::partial('partials/field', ['name' => 'username', 'label' => 'Kullanıcı adı', 'required' => true, 'value' => '', 'attrs' => 'autocapitalize="none" autocomplete="username"']) ?>
    <?= View::partial('partials/field', ['name' => 'email', 'label' => 'E-posta', 'type' => 'email', 'value' => '', 'help' => 'İsteğe bağlı']) ?>
    <?= View::partial('partials/field', ['name' => 'password', 'label' => 'Şifre', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password" minlength="8"', 'help' => 'En az 8 karakter']) ?>
    <?= View::partial('partials/field', ['name' => 'password_confirm', 'label' => 'Şifre (tekrar)', 'type' => 'password', 'required' => true, 'attrs' => 'autocomplete="new-password"']) ?>
    <button class="btn btn-dark btn-lg w-100">Kurulumu tamamla</button>
</form>
