<?php
use App\Core\Auth;
use App\Core\View;

$isNew = !(int) $u['id'];
$role = old('role', $u['role']);
$oldPerms = $_SESSION['_old']['permissions'] ?? null;
$perms = is_array($oldPerms) ? $oldPerms : $perms;
$f = fn (string $name, string $label, array $extra = []) => View::partial('partials/field', array_merge([
    'name' => $name, 'label' => $label, 'value' => $u[$name] ?? '', 'col' => 'col-md-6 mb-3',
], $extra));
?>
<form method="post" action="<?= $isNew ? '/kullanicilar' : '/kullanicilar/' . (int) $u['id'] ?>" autocomplete="off">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">Hesap bilgileri</div>
                <div class="card-body">
                    <div class="row">
                        <?= $f('name', 'Ad soyad', ['required' => true, 'col' => 'col-12 mb-3']) ?>
                        <?= $f('username', 'Kullanıcı adı', ['required' => true, 'attrs' => 'autocapitalize="none" autocomplete="off"']) ?>
                        <?= $f('phone', 'Telefon', ['type' => 'tel']) ?>
                        <?= $f('email', 'E-posta', ['type' => 'email', 'col' => 'col-12 mb-3']) ?>
                        <?= $f('password', $isNew ? 'Şifre' : 'Yeni şifre', [
                            'type' => 'password', 'required' => $isNew, 'col' => 'col-12 mb-3',
                            'attrs' => 'autocomplete="new-password" minlength="8"',
                            'help' => $isNew ? 'En az 8 karakter' : 'Değiştirmeyecekseniz boş bırakın',
                        ]) ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Rol</label>
                        <div class="btn-group w-100" role="group">
                            <input type="radio" class="btn-check" name="role" id="role_staff" value="staff" <?= $role !== 'admin' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-dark" for="role_staff">Personel</label>
                            <input type="radio" class="btn-check" name="role" id="role_admin" value="admin" <?= $role === 'admin' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-dark" for="role_admin">Yönetici</label>
                        </div>
                        <div class="form-text">Yönetici tüm bölümlere erişir. Personelin yetkileri "Personel yetkileri" bölümünden seçilir.</div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" <?= old('is_active', $u['is_active']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Hesap aktif</label>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card" id="perm-card">
                <div class="card-header d-flex align-items-center">
                    Personel yetkileri
                    <span class="ms-auto small text-secondary" id="perm-admin-note" hidden>Yönetici için tüm yetkiler açıktır</span>
                </div>
                <div class="card-body perm-grid">
                    <?php foreach (Auth::allPermissions() as $group => $items): ?>
                        <fieldset>
                            <legend><?= e($group) ?></legend>
                            <?php foreach ($items as $key => $def): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="<?= e($key) ?>" id="p_<?= e($key) ?>" <?= in_array($key, $perms, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="p_<?= e($key) ?>"><?= e($def['label']) ?></label>
                                </div>
                            <?php endforeach ?>
                        </fieldset>
                    <?php endforeach ?>
                </div>
            </div>
        </div>
    </div>
    <div class="mt-3 d-flex gap-2">
        <button class="btn btn-dark"><?= $isNew ? 'Kullanıcıyı ekle' : 'Kaydet' ?></button>
        <a href="/kullanicilar" class="btn btn-light">Vazgeç</a>
    </div>
</form>
<script>
(() => {
    const card = document.getElementById('perm-card');
    const note = document.getElementById('perm-admin-note');
    const sync = () => {
        const admin = document.getElementById('role_admin').checked;
        card.querySelectorAll('input').forEach(i => i.disabled = admin);
        card.classList.toggle('opacity-50', admin);
        note.hidden = !admin;
    };
    document.querySelectorAll('input[name=role]').forEach(r => r.addEventListener('change', sync));
    sync();
})();
</script>
