<?php

declare(strict_types=1);

use App\Core\Router;

$learner = $learner ?? null;
$errors = $errors ?? [];
$old = $old ?? [];
?>

<?php if (!$learner): ?>
    <div class="neu-flat p-12 text-center">
        <h2 class="text-2xl font-bold text-neu-text-main mb-2">Aprendiz no encontrado</h2>
        <a href="<?= Router::url('/instructor/aprendices') ?>" class="neu-btn-primary px-4 py-2 rounded-full">
            Volver
        </a>
    </div>
<?php else: ?>
<div class="mb-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-3xl md:text-4xl font-bold text-neu-text-main mb-2">
                <i class="fas fa-user-edit text-sena-green mr-2"></i>
                Editar Aprendiz
            </h1>
            <p class="text-neu-text-light">
                Actualiza ficha, estado y credenciales de <strong><?= htmlspecialchars((string) $learner['name']) ?></strong>.
            </p>
        </div>
        <a href="<?= Router::url('/instructor/aprendices') ?>" class="neu-flat px-4 py-2 rounded-full">
            <i class="fas fa-arrow-left"></i> Volver
        </a>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4 text-red-800">
        Corrige los campos marcados antes de guardar.
    </div>
<?php endif; ?>

<div class="neu-flat p-8 max-w-3xl mx-auto">
    <form method="POST" action="<?= Router::url('/instructor/aprendices/' . $learner['id']) ?>" class="space-y-6">
        <?= \App\Core\Controller::csrfField() ?>

        <div>
            <label for="name" class="block text-sm font-semibold text-neu-text-main mb-2">Nombre completo</label>
            <input type="text" id="name" name="name" value="<?= htmlspecialchars((string) ($old['name'] ?? $learner['name'])) ?>" required class="neu-input w-full">
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-neu-text-main mb-2">Correo electronico</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars((string) ($old['email'] ?? $learner['email'])) ?>" required class="neu-input w-full">
        </div>

        <div>
            <label for="ficha" class="block text-sm font-semibold text-neu-text-main mb-2">Ficha</label>
            <input type="text" id="ficha" name="ficha" value="<?= htmlspecialchars((string) ($old['ficha'] ?? ($learner['ficha'] ?? ''))) ?>" placeholder="Ej: 2876543" class="neu-input w-full">
        </div>

        <div class="flex items-center gap-3">
            <?php $activeChecked = array_key_exists('active', $old) ? (int) $old['active'] === 1 : (int) ($learner['active'] ?? 0) === 1; ?>
            <input type="checkbox" id="active" name="active" value="1" <?= $activeChecked ? 'checked' : '' ?> class="h-4 w-4">
            <label for="active" class="text-sm font-semibold text-neu-text-main">Aprendiz activo</label>
        </div>

        <div class="border-t border-neu-shadow-dark pt-6">
            <h3 class="text-lg font-bold text-neu-text-main mb-4">Cambiar contrasena</h3>
            <div class="grid md:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-sm font-semibold text-neu-text-main mb-2">Nueva contrasena</label>
                    <input type="password" id="password" name="password" placeholder="Minimo 6 caracteres" class="neu-input w-full">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-sm font-semibold text-neu-text-main mb-2">Confirmar contrasena</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" placeholder="Repite la contrasena" class="neu-input w-full">
                </div>
            </div>
        </div>

        <div class="flex gap-4 pt-4">
            <button type="submit" class="flex-1 neu-btn-primary px-6 py-3 rounded-full font-bold">
                <i class="fas fa-save mr-2"></i> Guardar cambios
            </button>
            <a href="<?= Router::url('/instructor/aprendices') ?>" class="flex-1 neu-flat px-6 py-3 rounded-full font-bold text-center">
                Cancelar
            </a>
        </div>
    </form>
</div>
<?php endif; ?>
