<?php
/** @var array<string, mixed> $learner */
$errors ??= [];
$data = [...$learner, ...($old ?? [])];
?>
<div class="mx-auto max-w-2xl stack">
    <a class="back" href="<?= e(url('/instructor/aprendices')) ?>"><?= icon('back') ?>Aprendices</a>
    <h1><?= icon('graduation', 'h1-icon') ?>Editar a <?= e($learner['name']) ?></h1>
    <form class="card form" method="post" action="<?= e(url('/instructor/aprendices/' . (int) $learner['id'])) ?>" autocomplete="off" data-once>
        <?= csrf_field() ?>
        <?= field('name', 'Nombre completo', ['value' => $data['name'], 'errors' => $errors, 'attrs' => ['required' => true, 'minlength' => 3, 'maxlength' => 100]]) ?>
        <?= field('email', 'Correo electrónico', ['type' => 'email', 'value' => $data['email'], 'errors' => $errors, 'attrs' => ['required' => true, 'maxlength' => 150]]) ?>
        <?= field('ficha', 'Ficha', ['value' => $data['ficha'], 'errors' => $errors, 'attrs' => ['maxlength' => 50]]) ?>
        <label class="check"><input type="checkbox" name="active" value="1"<?= (bool) $data['active'] ? ' checked' : '' ?>><span>Cuenta activa: puede iniciar sesión</span></label>
        <fieldset class="form border-t border-line pt-5">
            <legend class="sr-only">Contraseña nueva</legend>
            <?= field('password', 'Contraseña nueva', ['type' => 'password', 'errors' => $errors, 'hint' => 'Déjala vacía para conservar la actual. Mínimo 8 caracteres.', 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8]]) ?>
            <?= field('password_confirmation', 'Repite la contraseña nueva', ['type' => 'password', 'errors' => $errors, 'attrs' => ['autocomplete' => 'new-password', 'minlength' => 8]]) ?>
        </fieldset>
        <div class="row"><button class="btn">Guardar cambios</button><a class="btn btn-secondary" href="<?= e(url('/instructor/aprendices')) ?>">Cancelar</a></div>
    </form>
</div>
