<div class="d-flex justify-content-end mb-3">
    <a href="/kullanicilar/yeni" class="btn btn-dark"><?= icon('person-plus') ?> Yeni kullanıcı</a>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
            <tr><th>Ad soyad</th><th>Kullanıcı adı</th><th>Rol</th><th class="d-none d-md-table-cell">Son giriş</th><th>Durum</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr class="<?= $u['is_active'] ? '' : 'text-secondary' ?>">
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['username']) ?></td>
                    <td><?= $u['role'] === 'admin' ? '<span class="badge text-bg-dark">Yönetici</span>' : '<span class="badge text-bg-light border">Personel</span>' ?></td>
                    <td class="d-none d-md-table-cell"><?= e(date_tr($u['last_login_at'], true) ?: '—') ?></td>
                    <td><?= $u['is_active'] ? 'Aktif' : 'Pasif' ?></td>
                    <td class="text-end"><a href="/kullanicilar/<?= (int) $u['id'] ?>" class="btn btn-sm btn-light"><?= icon('pencil') ?> Düzenle</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
