<?php
/**
 * @var array<string, mixed> $user
 * @var ?array<string, mixed> $targetUser
 */
$errors ??= [];
$data = [...($targetUser ?? ['name' => '', 'email' => '', 'role' => 'aprendiz', 'ficha' => '', 'active' => true]), ...($old ?? [])];
$isNew = $targetUser === null;
$isSelf = !$isNew && (int) $targetUser['id'] === $user['id'];
?>
<div class="mx-auto max-w-2xl stack">
    <a class="back" href="<?= e(url('/admin/users')) ?>"><?= icon('back') ?>Usuarios</a>
    <h1><?= icon('user', 'h1-icon') ?><?= $isNew ? 'Crear usuario' : 'Editar a ' . e($targetUser['name']) ?></h1>
    <form class="card form" method="post" action="<?= e(url('/admin/users' . ($isNew ? '' : '/' . (int) $targetUser['id']))) ?>" autocomplete="off" data-once>
        <?= csrf_field() ?>
        <?= field('name', 'Nombre completo', ['value' => $data['name'], 'errors' => $errors, 'attrs' => ['required' => true, 'minlength' => 3, 'maxlength' => 100]]) ?>
        <?= field('email', 'Correo electrónico', ['type' => 'email', 'value' => $data['email'], 'errors' => $errors, 'attrs' => ['required' => true, 'maxlength' => 150]]) ?>
        <div class="form-grid">
            <?= field('role', 'Rol', ['type' => 'select', 'value' => $data['role'], 'errors' => $errors, 'choices' => ['aprendiz' => 'Aprendiz', 'instructor' => 'Instructor', 'admin' => 'Administrador'], 'attrs' => ['required' => true]]) ?>
            <?= field('ficha', 'Ficha', ['value' => $data['ficha'], 'errors' => $errors, 'attrs' => ['maxlength' => 50]]) ?>
        </div>
<?php if (!$isNew && !$isSelf): ?>
        <label class="check"><input type="checkbox" name="active" value="1"<?= (bool) $data['active'] ? ' checked' : '' ?>><span>Cuenta activa: puede iniciar sesión</span></label>
<?php endif ?>
        <?= field('password', $isNew ? 'Contraseña' : 'Contraseña nueva', ['type' => 'password', 'errors' => $errors, 'hint' => ($isNew ? '' : 'Déjala vacía para conservar la actual. ') . 'Mínimo 8 caracteres.', 'attrs' => ['required' => $isNew, 'autocomplete' => 'new-password', 'minlength' => 8]]) ?>
        <?= field('password_confirmation', 'Repite la contraseña', ['type' => 'password', 'errors' => $errors, 'attrs' => ['required' => $isNew, 'autocomplete' => 'new-password', 'minlength' => 8]]) ?>
        <div class="row"><button class="btn"><?= $isNew ? 'Crear usuario' : 'Guardar cambios' ?></button><a class="btn btn-secondary" href="<?= e(url('/admin/users')) ?>">Cancelar</a></div>
    </form>
</div>
