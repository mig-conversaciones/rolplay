<?php
$errors ??= [];
$old ??= [];
?>
<div class="mx-auto max-w-md">
    <section class="card auth-card stack">
        <div class="text-center">
            <img class="mx-auto mb-5" src="<?= e(asset('images/mark.webp')) ?>" alt="" width="80" height="74">
            <h1>Bienvenido de nuevo</h1>
            <p class="mt-1 text-muted">Accede a tu plataforma de simulación</p>
        </div>
        <form class="form" method="post" action="<?= e(url('/login')) ?>" data-once>
            <?= csrf_field() ?>
            <?= field('email', 'Correo electrónico', ['type' => 'email', 'icon' => 'mail', 'value' => $old['email'] ?? '', 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'username', 'maxlength' => 150, 'autocapitalize' => 'none', 'spellcheck' => 'false']]) ?>
            <?= field('password', 'Contraseña', ['type' => 'password', 'icon' => 'lock', 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'current-password']]) ?>
            <p class="notice"><?= icon('info') ?><span>¿Olvidaste tu contraseña? Pídele a tu instructor o al administrador que la cambie.</span></p>
            <button class="btn btn-large"><?= icon('login') ?>Entrar a la plataforma</button>
        </form>
        <p class="divider">¿Primera vez aquí?</p>
        <a class="btn btn-secondary" href="<?= e(url('/register')) ?>">Regístrate aquí</a>
    </section>
</div>
