<?php

declare(strict_types=1);

use App\Core\Router;

$errors = $errors ?? [];
$old = $old ?? [];
?>

<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md">
        <div class="neu-flat p-8 sm:p-10 rounded-2xl">
            <div class="flex justify-center mb-6">
                <img src="<?= Router::url('/assets/images/LogoRP3.png') ?>" alt="RolPlay EDU" class="h-20">
            </div>

            <div class="text-center mb-8">
                <h2 class="text-3xl font-bold text-neu-text-main mb-2">
                    Bienvenido de nuevo
                </h2>
                <p class="text-neu-text-light">
                    Accede a tu plataforma de simulacion
                </p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                    <div class="flex items-start gap-2">
                        <i class="fas fa-exclamation-circle mt-0.5 flex-shrink-0"></i>
                        <ul class="list-none space-y-1">
                            <?php foreach ($errors as $msgs): ?>
                                <?php foreach ((array) $msgs as $msg): ?>
                                    <li><?= htmlspecialchars($msg) ?></li>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= Router::url('/login') ?>" class="space-y-6">
                <?= \App\Core\Controller::csrfField() ?>
                <div>
                    <label for="email" class="block text-sm font-medium text-neu-text-main mb-2">
                        <i class="fas fa-envelope text-sena-green mr-2"></i>
                        Correo electronico
                    </label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        required
                        value="<?= htmlspecialchars($old['email'] ?? '') ?>"
                        class="neu-input w-full"
                        placeholder="cuenta@ejemplo.test"
                        autocomplete="email"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-neu-text-main mb-2">
                        <i class="fas fa-lock text-sena-green mr-2"></i>
                        Contrasena
                    </label>
                    <div class="relative">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            required
                            class="neu-input w-full pr-12"
                            placeholder="********"
                            autocomplete="current-password"
                        >
                        <button
                            type="button"
                            onclick="togglePassword()"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-neu-text-light hover:text-neu-text-main transition-colors focus:outline-none"
                            aria-label="Mostrar u ocultar contrasena"
                        >
                            <i class="fas fa-eye" id="password-icon"></i>
                        </button>
                    </div>
                </div>

                <div class="rounded-xl bg-white/70 border border-neu-shadow-dark px-4 py-3 text-sm text-neu-text-light">
                    Si necesitas recuperar tu acceso, solicita el restablecimiento de contrasena al instructor o al administrador del sistema.
                </div>

                <button
                    type="submit"
                    class="w-full neu-btn-primary py-3 text-lg font-semibold rounded-full"
                >
                    <i class="fas fa-sign-in-alt mr-2"></i>
                    Entrar a la plataforma
                </button>
            </form>

            <div class="mt-6 mb-6">
                <div class="relative">
                    <div class="absolute inset-0 flex items-center">
                        <div class="w-full border-t border-neu-shadow-dark"></div>
                    </div>
                    <div class="relative flex justify-center text-sm">
                        <span class="px-2 text-neu-text-light" style="background-color: var(--bg-color);">Primera vez aqui?</span>
                    </div>
                </div>
            </div>

            <div class="text-center">
                <a href="<?= Router::url('/register') ?>" class="w-full inline-block neu-btn-primary py-3 text-lg font-semibold rounded-full">
                    Registrate aqui
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('password');
    const icon = document.getElementById('password-icon');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
