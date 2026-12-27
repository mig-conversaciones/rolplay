<?php
$errors ??= [];
$old ??= [];
?>
<div class="mx-auto max-w-md">
    <section class="card stack">
        <div>
            <h1>Crear cuenta de aprendiz</h1>
            <p class="mt-1 text-muted">Tu progreso y tus logros quedan guardados en ella.</p>
        </div>
        <form class="form" method="post" action="<?= e(url('/register')) ?>" data-once>
            <?= csrf_field() ?>
            <?= field('name', 'Nombre completo', ['value' => $old['name'] ?? '', 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'name', 'minlength' => 3, 'maxlength' => 100]]) ?>
            <?= field('email', 'Correo electrónico', ['type' => 'email', 'value' => $old['email'] ?? '', 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'username', 'maxlength' => 150, 'autocapitalize' => 'none', 'spellcheck' => 'false']]) ?>
            <?= field('ficha', 'Número de ficha', ['value' => $old['ficha'] ?? '', 'errors' => $errors, 'hint' => 'Con ella verás las rutas que asigne tu instructor.', 'attrs' => ['inputmode' => 'numeric', 'maxlength' => 50, 'autocomplete' => 'off']]) ?>
            <?= field('password', 'Contraseña', ['type' => 'password', 'errors' => $errors, 'hint' => 'Usa al menos 8 caracteres.', 'attrs' => ['required' => true, 'autocomplete' => 'new-password', 'minlength' => 8]]) ?>
            <?= field('password_confirmation', 'Repite la contraseña', ['type' => 'password', 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'new-password', 'minlength' => 8]]) ?>
            <button class="btn">Crear cuenta</button>
        </form>
        <p>¿Ya tienes cuenta? <a href="<?= e(url('/login')) ?>">Inicia sesión</a></p>
    </section>
</div>
