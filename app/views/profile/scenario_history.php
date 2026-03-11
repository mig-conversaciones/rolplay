<?php

declare(strict_types=1);

use App\Core\Router;

$user = $user ?? null;
$attempts = $attempts ?? [];
$scenarioTitle = $scenarioTitle ?? 'Escenario';
$scenarioArea = $scenarioArea ?? '';
$scenarioDifficulty = $scenarioDifficulty ?? '';
?>

<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center gap-4 mb-2">
        <a href="<?= Router::url('/profile') ?>"
            class="text-neu-primary hover:text-neu-secondary font-medium flex items-center gap-2">
            <i class="fas fa-arrow-left"></i> Volver al perfil
        </a>
    </div>

    <div class="neu-inset p-8 rounded-2xl bg-white relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row gap-6 items-center">
            <div class="w-20 h-20 rounded-full bg-neu-background flex items-center justify-center text-neu-primary text-3xl font-bold shadow-sm shrink-0">
                <i class="fas fa-history"></i>
            </div>
            <div class="text-center md:text-left flex-1 md:border-r border-neu-border md:pr-6">
                <h1 class="text-3xl font-bold text-neu-text-main mb-2">
                    <?= htmlspecialchars($scenarioTitle) ?>
                </h1>
                <p class="text-neu-text-light text-lg">
                    Revisa todos tus intentos y progreso en este escenario.
                </p>
                <div class="mt-4 flex flex-wrap gap-2 justify-center md:justify-start">
                    <span class="px-3 py-1 bg-neu-background rounded-full text-sm font-medium text-neu-text-light">
                        Area: <?= htmlspecialchars($scenarioArea) ?>
                    </span>
                    <span class="px-3 py-1 bg-neu-background rounded-full text-sm font-medium text-neu-text-light">
                        Dificultad: <?= htmlspecialchars($scenarioDifficulty) ?>
                    </span>
                    <span class="px-3 py-1 bg-black/5 rounded-full text-sm font-semibold text-neu-text-main">
                        <?= count($attempts) ?> intento(s) guardado(s)
                    </span>
                </div>
            </div>
            <div class="flex flex-col gap-3 shrink-0 items-center justify-center pl-4">
                <a href="<?= Router::url('/scenarios/' . (int) ($attempts[0]['scenario_id'] ?? 0)) ?>"
                    class="neu-button neu-primary px-6 py-3 min-w-[160px] text-center">
                    <i class="fas fa-play mr-2"></i> Jugar nuevo intento
                </a>
            </div>
        </div>
    </div>

    <?php if (isset($success) && $success): ?>
        <div class="p-4 mb-4 text-sm text-green-800 rounded-lg bg-green-50" role="alert">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error) && $error): ?>
        <div class="p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50" role="alert">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <h2 class="text-2xl font-bold text-neu-text-main mt-8 mb-4">Registro de intentos</h2>

    <?php if (empty($attempts)): ?>
        <div class="neu-flat p-6 text-center text-neu-text-light">
            Aun no has completado sesiones para este escenario.
        </div>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($attempts as $item): ?>
                <div class="neu-flat p-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4 transition-colors hover:bg-black/5">
                    <a href="<?= Router::url('/sessions/' . ($item['id'] ?? 0)) ?>" class="flex-1 block cursor-pointer group">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-neu-background text-neu-primary flex items-center justify-center font-bold">
                                <?= (int) ($item['final_score'] ?? 0) ?>
                            </div>
                            <div>
                                <div class="text-neu-text-main font-semibold text-lg group-hover:text-neu-primary transition-colors">
                                    Intento del <?= htmlspecialchars(date('d/m/Y', strtotime($item['started_at'] ?? 'now'))) ?>
                                    a las <?= htmlspecialchars(date('H:i', strtotime($item['started_at'] ?? 'now'))) ?>
                                </div>
                                <div class="text-sm text-neu-text-light mt-1 flex flex-wrap gap-4">
                                    <span><i class="fas fa-check-circle mr-1"></i> Avance: <?= (int) ($item['completion_percentage'] ?? 0) ?>%</span>
                                    <span><i class="fas fa-list-ol mr-1"></i> Decisiones: <?= (int) ($item['decisions_count'] ?? 0) ?></span>
                                </div>
                            </div>
                        </div>
                    </a>

                    <div class="flex items-center gap-3 border-t md:border-t-0 md:border-l border-neu-border pt-3 md:pt-0 md:pl-4">
                        <a href="<?= Router::url('/sessions/' . ($item['id'] ?? 0)) ?>"
                            class="neu-button neu-flat px-4 py-2 text-sm bg-neu-background hover:bg-white transition-colors">
                            Ver resumen
                        </a>
                        <form action="<?= Router::url('/sessions/' . ($item['id'] ?? 0) . '/delete?redirect=history') ?>"
                            method="POST"
                            data-confirm-message="Estas seguro de que deseas eliminar este intento del historial? Esta accion no se puede deshacer."
                            data-confirm-title="Eliminar intento"
                            data-confirm-accept="Eliminar">
                            <?= \App\Core\Controller::csrfField() ?>
                            <button type="submit"
                                class="text-red-500 hover:text-red-700 bg-red-50 hover:bg-red-100 p-2.5 rounded-xl transition-colors shadow-sm"
                                title="Eliminar intento">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
