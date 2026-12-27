<?php
$errors ??= [];
$old ??= [];
?>
<div class="mx-auto max-w-md stack">
    <img class="mx-auto" src="<?= e(asset('images/logo.webp')) ?>" alt="RolPlay EDU" width="200" height="200">
    <section class="card stack">
        <div>
            <h1>Iniciar sesión</h1>
            <p class="mt-1 text-muted">Practica decisiones de trabajo en un entorno seguro.</p>
        </div>
        <form class="form" method="post" action="<?= e(url('/login')) ?>" data-once>
            <?= csrf_field() ?>
            <?= field('email', 'Correo electrónico', ['type' => 'email', 'value' => $old['email'] ?? '', 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'username', 'maxlength' => 150, 'autocapitalize' => 'none', 'spellcheck' => 'false']]) ?>
            <?= field('password', 'Contraseña', ['type' => 'password', 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'current-password']]) ?>
            <button class="btn">Entrar</button>
        </form>
        <p>¿Aún no tienes cuenta? <a href="<?= e(url('/register')) ?>">Crea una</a></p>
        <p class="hint">¿Olvidaste tu contraseña? Pídele a tu instructor que la cambie.</p>
    </section>
</div>
