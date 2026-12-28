<?php
/**
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $users
 * @var array<string, string> $filters
 * @var array{page: int, total: int, totalPages: int} $pagination
 */
?>
<div class="stack">
    <div class="page-head"><h1><?= icon('users', 'h1-icon') ?>Usuarios</h1><a class="btn" href="<?= e(url('/admin/users/create')) ?>"><?= icon('plus') ?>Crear usuario</a></div>
    <search class="card"><form class="filters" method="get" action="<?= e(url('/admin/users')) ?>">
        <div class="field"><label for="name">Nombre</label><input class="input" id="name" name="name" value="<?= e($filters['name']) ?>"></div>
        <div class="field"><label for="email">Correo</label><input class="input" id="email" name="email" value="<?= e($filters['email']) ?>"></div>
        <div class="field"><label for="role">Rol</label><select class="input" id="role" name="role"><?php foreach (['' => 'Todos', 'aprendiz' => 'Aprendices', 'instructor' => 'Instructores', 'admin' => 'Administradores'] as $key => $text): ?><option<?= attrs(['value' => $key, 'selected' => $key === $filters['role']]) ?>><?= $text ?></option><?php endforeach ?></select></div>
        <div class="field"><label for="status">Estado</label><select class="input" id="status" name="status"><?php foreach (['' => 'Todos', 'active' => 'Activos', 'inactive' => 'Inactivos'] as $key => $text): ?><option<?= attrs(['value' => $key, 'selected' => $key === $filters['status']]) ?>><?= $text ?></option><?php endforeach ?></select></div>
        <button class="btn btn-secondary"><?= icon('search') ?>Buscar</button>
    </form></search>
    <section class="card stack table-wrap" aria-label="Resultados">
<?php if ($users === []): ?>
        <div class="empty"><?= icon('users') ?><p>Nadie coincide con esa búsqueda.</p><a href="<?= e(url('/admin/users')) ?>">Quitar filtros</a></div>
<?php else: ?>
        <table class="table">
            <caption class="sr-only">Usuarios</caption>
            <thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
<?php foreach ($users as $row): $id = (int) $row['id']; ?>
                <tr>
                    <th scope="row"><?= e($row['name']) ?></th>
                    <td data-label="Correo"><span class="min-w-0 wrap-anywhere"><?= e($row['email']) ?></span></td>
                    <td data-label="Rol"><?= e(label($row['role'])) ?></td>
                    <td data-label="Estado"><span><?= (bool) $row['active'] ? badge('Activo', 'good') : badge('Inactivo') ?></span></td>
                    <td><div class="actions">
                        <a class="btn btn-quiet" href="<?= e(url("/admin/users/{$id}/edit")) ?>" aria-label="Editar a <?= e($row['name']) ?>"><?= icon('pencil') ?>Editar</a>
                        <?= $id === $user['id'] ? '' : action_button("/admin/users/{$id}/delete", 'Eliminar', 'trash', 'Se eliminará la cuenta de ' . $row['name'] . ' con su historial. No se puede deshacer. Si solo quieres impedir su acceso, desactívala.', 'btn-quiet btn-danger', about: $row['name']) ?>
                    </div></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
        <?= \App\Core\View::partial('partials/pager', ['pagination' => $pagination, 'filters' => $filters, 'path' => '/admin/users']) ?>
<?php endif ?>
    </section>
</div>
