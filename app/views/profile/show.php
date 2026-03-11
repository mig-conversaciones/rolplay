<?php

declare(strict_types=1);

use App\Core\Router;

$stats = $stats ?? [];
$history = $history ?? [];
$user = $user ?? $_SESSION['user'] ?? [];

$achievementGroups = $achievementGroups ?? [];
$totalAchievements = $totalAchievements ?? 0;
$unlockedAchievements = $unlockedAchievements ?? 0;

$totalSessions = (int) ($stats['total_sessions'] ?? 0);
$completedSessions = (int) ($stats['completed_sessions'] ?? 0);
$totalPoints = (int) ($stats['total_points'] ?? 0);
$avgScore = (float) ($stats['average_score'] ?? 0);
$bestScore = (int) ($stats['best_score'] ?? 0);
$lastActivity = $stats['last_activity'] ?? null;
$completionRate = $totalSessions > 0 ? round(($completedSessions / $totalSessions) * 100) : 0;
$success = $success ?? null;
$error = $error ?? null;
?>

<div id="profile-show-page">
<!-- Profile Header con gradiente y avatar -->
<div class="neu-convex rounded-2xl p-8 mb-8 text-neu-text-main">
    <div class="flex flex-col md:flex-row items-center md:items-start gap-6">
        <!-- Avatar -->
        <div class="w-24 h-24 rounded-full neu-flat flex items-center justify-center text-4xl font-bold">
            <?= strtoupper(substr($user['name'] ?? $user['email'] ?? 'U', 0, 1)) ?>
        </div>

        <!-- User Info -->
        <div class="flex-1 text-center md:text-left">
            <h1 class="text-3xl md:text-4xl font-bold mb-2">
                <?= htmlspecialchars($user['name'] ?? 'Mi Perfil') ?>
            </h1>
            <p class="text-neu-text-light mb-3">
                <?= htmlspecialchars($user['email'] ?? '') ?>
            </p>
        </div>

        <!-- Actions -->
        <div class="flex gap-3">
            <a href="<?= Router::url('/scenarios') ?>" class="neu-flat px-4 py-2 rounded-full">
                Escenarios
            </a>
            <a href="<?= Router::homeUrl() ?>" class="neu-flat px-4 py-2 rounded-full">
                <i class="fas fa-home mr-1"></i> Inicio
            </a>
        </div>
    </div>
</div>

<?php if ($success): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?= htmlspecialchars($success) ?></span>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?= htmlspecialchars($error) ?></span>
    </div>
<?php endif; ?>

<!-- Tabs Container -->
<div class="neu-flat p-6" data-component="tabs">
    <!-- Tab List -->
    <div class="flex flex-wrap gap-2 border-b border-neu-shadow-dark pb-2" data-tabs-list role="tablist" aria-label="Secciones del perfil">
        <button class="neu-pressed py-2 px-4 rounded-t-lg" data-tab="0" id="tab-0" role="tab" aria-selected="true" aria-controls="panel-0">
            Estadisticas
        </button>
        <button class="neu-flat py-2 px-4 rounded-t-lg" data-tab="1" id="tab-1" role="tab" aria-selected="false" aria-controls="panel-1" tabindex="-1">
            Historial
        </button>
        <button class="neu-flat py-2 px-4 rounded-t-lg" data-tab="2" id="tab-2" role="tab" aria-selected="false" aria-controls="panel-2" tabindex="-1">
            Logros
        </button>
        <button class="neu-flat py-2 px-4 rounded-t-lg" data-tab="3" id="tab-3" role="tab" aria-selected="false" aria-controls="panel-3" tabindex="-1">
            <i class="fas fa-cog mr-1"></i> Configuracion
        </button>
    </div>

    <!-- Tab Panels -->
    <div class="pt-6">
        <!-- Statistics Panel -->
        <div id="panel-0" data-tab-panel="0" role="tabpanel" aria-labelledby="tab-0">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-6">
                <div class="neu-flat p-4">
                    <div class="text-sm text-neu-text-light">Sesiones</div>
                    <div class="text-2xl font-bold text-neu-text-main"><?= $totalSessions ?></div>
                </div>
                <div class="neu-flat p-4">
                    <div class="text-sm text-neu-text-light">Completadas</div>
                    <div class="text-2xl font-bold text-neu-text-main"><?= $completedSessions ?></div>
                    <div class="text-xs text-neu-text-light"><?= $completionRate ?>% de avance</div>
                </div>
                <div class="neu-flat p-4">
                    <div class="text-sm text-neu-text-light">Puntos totales</div>
                    <div class="text-2xl font-bold text-neu-text-main"><?= $totalPoints ?></div>
                </div>
                <div class="neu-flat p-4">
                    <div class="text-sm text-neu-text-light">Promedio</div>
                    <div class="text-2xl font-bold text-neu-text-main"><?= number_format($avgScore, 1) ?></div>
                </div>
                <div class="neu-flat p-4">
                    <div class="text-sm text-neu-text-light">Mejor resultado</div>
                    <div class="text-2xl font-bold text-neu-text-main"><?= $bestScore ?></div>
                    <?php if ($lastActivity): ?>
                        <div class="text-xs text-neu-text-light">Ultima actividad:
                            <?= htmlspecialchars((string) $lastActivity) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- History Panel -->
        <div id="panel-1" data-tab-panel="1" class="hidden" role="tabpanel" aria-labelledby="tab-1" tabindex="0" hidden>
            <?php if (empty($groupedHistory)): ?>
                <div class="neu-flat p-6 text-center text-neu-text-light">
                    Aun no has completado sesiones.
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($groupedHistory as $groupKey => $group): ?>
                        <div class="neu-flat p-6 flex flex-col gap-4">
                            <!-- Cabecera del Escenario -->
                            <div class="flex-1">
                                <h3 class="text-xl font-bold text-neu-text-main mb-1">
                                    <?php if (!empty($group['is_dynamic'])): ?>
                                        <span class="text-xs font-normal text-sena-green mr-2 uppercase tracking-wide">Dinamico</span>
                                    <?php endif; ?>
                                    <?= htmlspecialchars($group['title']) ?>
                                </h3>
                                <div class="text-sm text-neu-text-light mb-4 flex flex-wrap gap-2">
                                    <span class="px-2 py-1 bg-neu-background rounded-full text-xs font-medium">Area: <?= htmlspecialchars($group['area']) ?></span>
                                    <span class="px-2 py-1 bg-neu-background rounded-full text-xs font-medium">Dificultad: <?= htmlspecialchars($group['difficulty']) ?></span>
                                </div>
                                <div class="text-sm font-semibold text-neu-text-main mb-4 p-2 bg-black/5 rounded-lg inline-block">
                                    <?= count($group['attempts']) ?> intento(s) guardado(s)
                                </div>
                            </div>

                            <!-- Acciones -->
                            <div class="mt-auto border-t border-neu-shadow-dark pt-4">
                                <?php if (!empty($group['is_dynamic'])): ?>
                                    <?php $lastAttempt = end($group['attempts']); ?>
                                    <a href="<?= Router::url('/sessions/' . (int)($lastAttempt['id'] ?? 0) . '/results') ?>" class="neu-button neu-primary w-full text-center py-2.5">
                                        Ver ultimo resultado <i class="fas fa-arrow-right ml-2 text-sm"></i>
                                    </a>
                                <?php else: ?>
                                    <a href="<?= Router::url('/profile/scenarios/' . (int)($group['scenario_id'] ?? 0) . '/history') ?>" class="neu-button neu-primary w-full text-center py-2.5">
                                        Ver Intentos <i class="fas fa-arrow-right ml-2 text-sm"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Achievements Panel -->
        <div id="panel-2" data-tab-panel="2" class="hidden" role="tabpanel" aria-labelledby="tab-2" tabindex="0" hidden>
            <?php if ($totalAchievements === 0): ?>
                <div class="text-center py-12 neu-flat p-6">
                    <i class="fas fa-trophy text-4xl text-neu-text-light mb-4 block"></i>
                    <p class="text-neu-text-light">No hay logros configurados aun.</p>
                    <?php if (in_array($user['role'] ?? '', ['instructor', 'admin'], true)): ?>
                        <a href="<?= Router::url('/achievements/manage') ?>" class="neu-flat px-4 py-2 rounded-full mt-4 inline-block">
                            <i class="fas fa-cog mr-1"></i> Gestionar Logros
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Stats bar -->
                <div class="flex flex-col sm:flex-row gap-4 mb-6">
                    <div class="neu-flat p-4 flex-1 text-center">
                        <div class="text-2xl font-bold text-neu-text-main"><?= $unlockedAchievements ?> / <?= $totalAchievements ?></div>
                        <div class="text-sm text-neu-text-light">Logros desbloqueados</div>
                    </div>
                    <div class="neu-flat p-4 flex-1 text-center">
                        <?php $pct = $totalAchievements > 0 ? round(($unlockedAchievements / $totalAchievements) * 100) : 0; ?>
                        <div class="text-2xl font-bold text-neu-text-main"><?= $pct ?>%</div>
                        <div class="text-sm text-neu-text-light">Completado</div>
                        <div class="w-full bg-neu-shadow-dark rounded-full h-2 mt-2">
                            <div class="bg-sena-green h-2 rounded-full transition-all duration-500" style="width: <?= $pct ?>%"></div>
                        </div>
                    </div>
                    <div class="neu-flat p-4 flex-1 text-center">
                        <a href="<?= Router::url('/achievements') ?>" class="text-neu-text-main hover:text-sena-green transition-colors">
                            <i class="fas fa-external-link-alt mr-1"></i>
                            <span class="text-sm font-medium">Ver galeria completa</span>
                        </a>
                    </div>
                </div>

                <?php
                $categoryLabels = [
                    'progreso'   => ['label' => 'Progreso',   'icon' => 'fa-chart-line',   'color' => 'text-blue-500'],
                    'excelencia' => ['label' => 'Excelencia', 'icon' => 'fa-star',          'color' => 'text-yellow-500'],
                    'social'     => ['label' => 'Social',     'icon' => 'fa-users',         'color' => 'text-green-500'],
                    'especial'   => ['label' => 'Especial',   'icon' => 'fa-gem',           'color' => 'text-purple-500'],
                    'general'    => ['label' => 'General',    'icon' => 'fa-trophy',        'color' => 'text-gray-500'],
                ];
                ?>

                <?php foreach ($achievementGroups as $category => $categoryAchievements): ?>
                    <?php $meta = $categoryLabels[$category] ?? ['label' => ucfirst($category), 'icon' => 'fa-trophy', 'color' => 'text-gray-500']; ?>
                    <div class="mb-6">
                        <h4 class="text-sm font-semibold text-neu-text-light uppercase tracking-wide mb-3 flex items-center gap-2">
                            <i class="fas <?= $meta['icon'] ?> <?= $meta['color'] ?>"></i>
                            <?= $meta['label'] ?>
                            <span class="text-xs font-normal ml-1">
                                (<?= count(array_filter($categoryAchievements, fn($a) => !empty($a['is_unlocked']))) ?>/<?= count($categoryAchievements) ?>)
                            </span>
                        </h4>
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3">
                            <?php foreach ($categoryAchievements as $achievement): ?>
                                <?php $unlocked = !empty($achievement['is_unlocked']); ?>
                                <div class="neu-flat p-3 flex flex-col items-center text-center gap-2 <?= $unlocked ? '' : 'opacity-40' ?>" title="<?= htmlspecialchars($achievement['description']) ?>">
                                    <div class="w-12 h-12 rounded-full <?= $unlocked ? 'neu-convex' : 'neu-inset' ?> flex items-center justify-center">
                                        <i class="fas <?= htmlspecialchars($achievement['icon'] ?? 'fa-trophy') ?> text-xl <?= $unlocked ? $meta['color'] : 'text-neu-text-light' ?>"></i>
                                    </div>
                                    <span class="text-xs font-medium text-neu-text-main leading-tight"><?= htmlspecialchars($achievement['name']) ?></span>
                                    <?php if ($unlocked && !empty($achievement['unlocked_at'])): ?>
                                        <span class="text-xs text-neu-text-light"><?= date('d/m/Y', strtotime($achievement['unlocked_at'])) ?></span>
                                    <?php elseif (!$unlocked): ?>
                                        <span class="text-xs text-neu-text-light"><i class="fas fa-lock text-xs mr-1"></i><?= $achievement['points'] ?>pts</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Configuration Panel -->
        <div id="panel-3" data-tab-panel="3" class="hidden" role="tabpanel" aria-labelledby="tab-3" tabindex="0" hidden>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- User Data Form -->
                <div class="neu-flat p-6">
                    <h3 class="text-xl font-bold text-neu-text-main mb-4">Datos Personales</h3>
                    <form action="<?= Router::url('/profile/update') ?>" method="POST" class="space-y-4">
                        <?= \App\Core\Controller::csrfField() ?>
                        <div>
                            <label for="name" class="block text-sm font-medium text-neu-text-light mb-1">Nombre</label>
                            <input type="text" id="name" name="name"
                                value="<?= htmlspecialchars($user['name'] ?? '') ?>"
                                class="w-full neu-inset rounded-lg px-4 py-2 text-neu-text-main focus:outline-none"
                                required>
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-medium text-neu-text-light mb-1">Correo
                                Electronico</label>
                            <input type="email" id="email" name="email"
                                value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                                class="w-full neu-inset rounded-lg px-4 py-2 text-neu-text-main focus:outline-none"
                                required>
                        </div>
                        <button type="submit"
                            class="neu-flat px-6 py-2 rounded-full text-neu-text-main font-semibold w-full hover:text-blue-500 transition-colors">
                            Guardar Cambios
                        </button>
                    </form>
                </div>

                <!-- Password Form -->
                <div class="neu-flat p-6">
                    <h3 class="text-xl font-bold text-neu-text-main mb-4">Cambiar Contrasena</h3>
                    <form action="<?= Router::url('/profile/password') ?>" method="POST" class="space-y-4">
                        <?= \App\Core\Controller::csrfField() ?>
                        <div>
                            <label for="current_password"
                                class="block text-sm font-medium text-neu-text-light mb-1">Contrasena Actual</label>
                            <input type="password" id="current_password" name="current_password"
                                class="w-full neu-inset rounded-lg px-4 py-2 text-neu-text-main focus:outline-none"
                                required>
                        </div>
                        <div>
                            <label for="new_password" class="block text-sm font-medium text-neu-text-light mb-1">Nueva
                                Contrasena</label>
                            <input type="password" id="new_password" name="new_password" minlength="6"
                                class="w-full neu-inset rounded-lg px-4 py-2 text-neu-text-main focus:outline-none"
                                required>
                            <p class="text-xs text-neu-text-light mt-1">Minimo 6 caracteres</p>
                        </div>
                        <div>
                            <label for="confirm_password"
                                class="block text-sm font-medium text-neu-text-light mb-1">Confirmar Nueva
                                Contrasena</label>
                            <input type="password" id="confirm_password" name="confirm_password" minlength="6"
                                class="w-full neu-inset rounded-lg px-4 py-2 text-neu-text-main focus:outline-none"
                                required>
                        </div>
                        <button type="submit"
                            class="neu-flat px-6 py-2 rounded-full text-neu-text-main font-semibold w-full hover:text-green-500 transition-colors">
                            Actualizar Contrasena
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

</div>
<script src="<?= Router::url('/assets/js/pages/profile-show.js') ?>"></script>
