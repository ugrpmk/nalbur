<form method="post" action="/giris" class="vstack gap-3" autocomplete="on">
    <?= csrf_field() ?>
    <div>
        <label for="username" class="form-label">Kullanıcı adı</label>
        <input id="username" name="username" value="<?= e(old('username')) ?>" class="form-control form-control-lg"
               autocomplete="username" autocapitalize="none" required autofocus>
    </div>
    <div>
        <label for="password" class="form-label">Şifre</label>
        <input id="password" type="password" name="password" class="form-control form-control-lg" autocomplete="current-password" required>
    </div>
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" checked>
        <label class="form-check-label" for="remember">Bu cihazda oturumum açık kalsın</label>
    </div>
    <button class="btn btn-dark btn-lg w-100">Giriş yap</button>
</form>
