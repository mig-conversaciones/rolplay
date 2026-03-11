<?php

declare(strict_types=1);

use App\Core\Router;

$achievement = $achievement ?? [];
$isUnlocked = (bool) ($isUnlocked ?? false);
?>

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-neu-text-main">
                <?= htmlspecialchars((string) ($achievement['name'] ?? 'Logro')) ?>
            </h1>
            <p class="text-neu-text-light mt-2">
                Detalle del logro y su estado actual para tu cuenta.
            </p>
        </div>
        <a href="<?= Router::url('/achievements') ?>" class="neu-flat px-4 py-2 rounded-full">
            Volver a logros
        </a>
    </div>

    <div class="neu-flat p-8 rounded-2xl">
        <div class="flex flex-col md:flex-row gap-6 items-start">
            <div class="w-20 h-20 rounded-full neu-convex flex items-center justify-center text-3xl text-sena-green">
                <i class="fas <?= htmlspecialchars((string) ($achievement['icon'] ?? 'fa-trophy')) ?>"></i>
            </div>

            <div class="flex-1 space-y-4">
                <div>
                    <span class="inline-flex px-3 py-1 rounded-full text-xs font-semibold <?= $isUnlocked ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' ?>">
                        <?= $isUnlocked ? 'Desbloqueado' : 'Bloqueado' ?>
                    </span>
                </div>

                <p class="text-neu-text-main">
                    <?= htmlspecialchars((string) ($achievement['description'] ?? 'Sin descripcion disponible.')) ?>
                </p>

                <div class="grid md:grid-cols-3 gap-4 text-sm">
                    <div class="neu-inset rounded-xl p-4">
                        <div class="text-neu-text-light">Categoria</div>
                        <div class="font-semibold text-neu-text-main mt-1">
                            <?= htmlspecialchars((string) ($achievement['category'] ?? 'general')) ?>
                        </div>
                    </div>
                    <div class="neu-inset rounded-xl p-4">
                        <div class="text-neu-text-light">Puntos</div>
                        <div class="font-semibold text-neu-text-main mt-1">
                            <?= (int) ($achievement['points'] ?? 0) ?>
                        </div>
                    </div>
                    <div class="neu-inset rounded-xl p-4">
                        <div class="text-neu-text-light">Regla</div>
                        <div class="font-semibold text-neu-text-main mt-1">
                            <?= htmlspecialchars((string) ($achievement['requirement_type'] ?? 'N/A')) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
