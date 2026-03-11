<?php

declare(strict_types=1);

use App\Core\Router;

$achievements = $achievements ?? [];

$requirementMeta = [
    'sessions_completed' => ['label' => 'Sesiones completadas', 'icon' => 'fa-check-circle'],
    'total_sessions' => ['label' => 'Sesiones totales', 'icon' => 'fa-list-check'],
    'avg_score' => ['label' => 'Promedio de puntuacion', 'icon' => 'fa-chart-line'],
    'best_score' => ['label' => 'Mejor puntaje', 'icon' => 'fa-star'],
    'total_points' => ['label' => 'Puntos totales', 'icon' => 'fa-coins'],
    'total_achievement_points' => ['label' => 'Puntos de logros', 'icon' => 'fa-coins'],
    'achievements_count' => ['label' => 'Logros desbloqueados', 'icon' => 'fa-trophy'],
    'achievements_unlocked' => ['label' => 'Logros desbloqueados', 'icon' => 'fa-trophy'],
    'competence_comunicacion' => ['label' => 'Competencia: Comunicacion', 'icon' => 'fa-comments'],
    'competence_liderazgo' => ['label' => 'Competencia: Liderazgo', 'icon' => 'fa-people-group'],
    'competence_trabajo_equipo' => ['label' => 'Competencia: Trabajo en equipo', 'icon' => 'fa-people-carry-box'],
    'competence_toma_decisiones' => ['label' => 'Competencia: Toma de decisiones', 'icon' => 'fa-sitemap'],
    'all_competences' => ['label' => 'Todas las competencias', 'icon' => 'fa-layer-group'],
    'streak' => ['label' => 'Racha consecutiva', 'icon' => 'fa-fire'],
    'areas_explored' => ['label' => 'Areas exploradas', 'icon' => 'fa-compass'],
    'area_tecnologia' => ['label' => 'Area: Tecnologia', 'icon' => 'fa-microchip'],
    'area_comercio' => ['label' => 'Area: Comercio', 'icon' => 'fa-store'],
    'area_salud' => ['label' => 'Area: Salud', 'icon' => 'fa-heartbeat'],
    'area_industrial' => ['label' => 'Area: Industrial', 'icon' => 'fa-industry'],
    'area_agropecuario' => ['label' => 'Area: Agropecuario', 'icon' => 'fa-seedling'],
    'difficulty_basico' => ['label' => 'Dificultad: Basico', 'icon' => 'fa-signal'],
    'difficulty_intermedio' => ['label' => 'Dificultad: Intermedio', 'icon' => 'fa-signal'],
    'difficulty_avanzado' => ['label' => 'Dificultad: Avanzado', 'icon' => 'fa-signal'],
    'completion_time' => ['label' => 'Tiempo de finalizacion', 'icon' => 'fa-stopwatch'],
    'early_bird' => ['label' => 'Madrugador', 'icon' => 'fa-sun'],
    'night_owl' => ['label' => 'Noctambulo', 'icon' => 'fa-moon'],
    'profile_complete' => ['label' => 'Perfil completo', 'icon' => 'fa-id-card'],
    'first_login' => ['label' => 'Primer inicio de sesion', 'icon' => 'fa-right-to-bracket'],
    'interactions_count' => ['label' => 'Interacciones', 'icon' => 'fa-comments'],
];
?>

<div id="achievements-manage-page">
    <div class="mb-8">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h1 class="text-3xl md:text-4xl font-bold text-neu-text-main mb-2"><i class="fas fa-trophy text-sena-yellow mr-2"></i>Gestion de Logros</h1>
                <p class="text-neu-text-light">Administra los logros del sistema de gamificacion.</p>
            </div>
            <div class="flex gap-3">
                <a href="<?= Router::url('/achievements/create') ?>" class="neu-btn-primary px-4 py-2 rounded-full"><i class="fas fa-plus"></i> Crear Logro</a>
                <a href="<?= Router::url('/admin') ?>" class="neu-flat px-4 py-2 rounded-full"><i class="fas fa-arrow-left"></i> Dashboard</a>
            </div>
        </div>
    </div>

    <div class="grid md:grid-cols-4 gap-6 mb-8">
        <div class="neu-flat p-6"><p class="text-neu-text-light text-sm font-medium">Total Logros</p><p class="text-3xl font-bold text-sena-yellow"><?= count($achievements) ?></p></div>
        <div class="neu-flat p-6"><p class="text-neu-text-light text-sm font-medium">Activos</p><p class="text-3xl font-bold text-sena-green"><?= count(array_filter($achievements, fn($achievement) => ($achievement['is_active'] ?? 1) == 1)) ?></p></div>
        <div class="neu-flat p-6"><p class="text-neu-text-light text-sm font-medium">Puntos Totales</p><p class="text-3xl font-bold text-sena-violet"><?= number_format(array_sum(array_column($achievements, 'points'))) ?></p></div>
        <div class="neu-flat p-6"><p class="text-neu-text-light text-sm font-medium">Categorias</p><p class="text-3xl font-bold text-sena-blue"><?= count(array_unique(array_column($achievements, 'category'))) ?></p></div>
    </div>

    <div class="neu-flat p-6 mb-8">
        <div class="grid md:grid-cols-3 gap-4">
            <div>
                <label for="filter-category" class="block text-sm font-semibold text-neu-text-main mb-2"><i class="fas fa-filter mr-1"></i>Filtrar por Categoria</label>
                <select id="filter-category" class="neu-input w-full">
                    <option value="">Todas las categorias</option>
                    <option value="progreso">Progreso</option>
                    <option value="excelencia">Excelencia</option>
                    <option value="social">Social</option>
                    <option value="especial">Especial</option>
                    <option value="general">General</option>
                </select>
            </div>
            <div>
                <label for="filter-status" class="block text-sm font-semibold text-neu-text-main mb-2"><i class="fas fa-toggle-on mr-1"></i>Estado</label>
                <select id="filter-status" class="neu-input w-full">
                    <option value="">Todos los estados</option>
                    <option value="1">Activos</option>
                    <option value="0">Inactivos</option>
                </select>
            </div>
            <div>
                <label for="search-title" class="block text-sm font-semibold text-neu-text-main mb-2"><i class="fas fa-search mr-1"></i>Buscar por Titulo</label>
                <input type="text" id="search-title" placeholder="Escribe un titulo..." class="neu-input w-full">
            </div>
        </div>
    </div>

    <div class="neu-flat overflow-hidden">
        <?php if (empty($achievements)): ?>
            <div class="p-12 text-center">
                <i class="fas fa-trophy text-gray-300 text-6xl mb-4"></i>
                <h3 class="text-2xl font-bold text-neu-text-main mb-2">No hay logros</h3>
                <p class="text-neu-text-light mb-6">Aun no se han creado logros en el sistema.</p>
                <a href="<?= Router::url('/achievements/create') ?>" class="neu-btn-primary px-4 py-2 rounded-full"><i class="fas fa-plus"></i> Crear Primer Logro</a>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full" id="achievements-table">
                    <thead class="neu-convex">
                        <tr>
                            <th class="text-left py-4 px-6 font-semibold">ID</th>
                            <th class="text-left py-4 px-6 font-semibold">Titulo</th>
                            <th class="text-left py-4 px-6 font-semibold">Categoria</th>
                            <th class="text-center py-4 px-6 font-semibold">Puntos</th>
                            <th class="text-left py-4 px-6 font-semibold">Requisito</th>
                            <th class="text-center py-4 px-6 font-semibold">Estado</th>
                            <th class="text-center py-4 px-6 font-semibold">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($achievements as $achievement): ?>
                            <?php
                            $isActive = ($achievement['is_active'] ?? 1) == 1;
                            $name = (string) ($achievement['name'] ?? '');
                            $description = (string) ($achievement['description'] ?? '');
                            $descriptionShort = function_exists('mb_substr') ? mb_substr($description, 0, 60) : substr($description, 0, 60);
                            $requirementType = (string) ($achievement['requirement_type'] ?? 'N/A');
                            $requirementConfig = $requirementMeta[$requirementType] ?? [
                                'label' => ucfirst(str_replace('_', ' ', $requirementType)),
                                'icon' => 'fa-list-check',
                            ];
                            ?>
                            <tr data-category="<?= htmlspecialchars((string) ($achievement['category'] ?? '')) ?>" data-status="<?= $isActive ? '1' : '0' ?>" data-title="<?= htmlspecialchars($name) ?>">
                                <td class="py-4 px-6 text-neu-text-main font-medium"><?= (int) $achievement['id'] ?></td>
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div class="neu-flat rounded-full w-10 h-10 flex items-center justify-center">
                                            <i class="fas <?= htmlspecialchars((string) ($achievement['icon'] ?? 'fa-trophy')) ?> text-sena-yellow"></i>
                                        </div>
                                        <div>
                                            <p class="text-neu-text-main font-medium"><?= htmlspecialchars($name) ?></p>
                                            <p class="text-neu-text-light text-sm"><?= htmlspecialchars($descriptionShort) ?><?= strlen($description) > 60 ? '...' : '' ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-6"><span class="neu-flat px-3 py-1 rounded-full text-xs font-semibold capitalize"><?= htmlspecialchars((string) ($achievement['category'] ?? 'general')) ?></span></td>
                                <td class="py-4 px-6 text-center"><span class="neu-flat px-3 py-1 rounded-full text-sm font-bold text-sena-violet whitespace-nowrap inline-flex items-center justify-center" style="min-width:72px;"><?= (int) $achievement['points'] ?> pts</span></td>
                                <td class="py-4 px-6 text-neu-text-light text-sm">
                                    <span class="inline-flex items-center gap-2 whitespace-nowrap">
                                        <span class="neu-flat w-8 h-8 rounded-full flex items-center justify-center text-neu-text-main"><i class="fas <?= htmlspecialchars((string) ($requirementConfig['icon'] ?? 'fa-list-check')) ?>"></i></span>
                                        <span class="text-neu-text-main font-medium"><?= htmlspecialchars((string) ($requirementConfig['label'] ?? $requirementType)) ?></span>
                                        <span class="text-neu-text-light font-semibold"><?= (int) ($achievement['requirement_value'] ?? 0) ?></span>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <?php if ($isActive): ?>
                                        <span class="neu-flat px-3 py-1 rounded-full text-xs font-semibold text-sena-green inline-flex items-center gap-1 whitespace-nowrap"><i class="fas fa-check-circle mr-1"></i> Activo</span>
                                    <?php else: ?>
                                        <span class="neu-flat px-3 py-1 rounded-full text-xs font-semibold text-neu-text-light inline-flex items-center gap-1 whitespace-nowrap"><i class="fas fa-ban mr-1"></i> Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="flex gap-2 justify-center">
                                        <a href="<?= Router::url('/achievements/' . (int) $achievement['id'] . '/edit') ?>" class="neu-icon-btn" title="Editar"><i class="fas fa-edit"></i></a>
                                        <button
                                            type="button"
                                            class="neu-icon-btn"
                                            title="Eliminar"
                                            data-action="open-achievement-delete"
                                            data-achievement-title="<?= htmlspecialchars($name, ENT_QUOTES) ?>"
                                            data-delete-action="<?= htmlspecialchars(Router::url('/achievements/' . (int) $achievement['id'] . '/delete'), ENT_QUOTES) ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div id="delete-modal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
        <div class="neu-flat max-w-md w-full p-6">
            <div class="text-center mb-6">
                <h3 class="text-2xl font-bold text-neu-text-main mb-2">Eliminar Logro</h3>
                <p class="text-neu-text-light">Estas seguro de que deseas eliminar el logro <strong id="delete-achievement-title"></strong>? Esta accion no se puede deshacer.</p>
            </div>
            <form id="delete-form" method="POST" action="">
                <?= \App\Core\Controller::csrfField() ?>
                <div class="flex gap-3">
                    <button type="button" class="flex-1 neu-flat px-4 py-3 rounded-full font-semibold" data-action="close-achievement-delete">Cancelar</button>
                    <button type="submit" class="flex-1 neu-btn-primary px-4 py-3 rounded-full font-semibold"><i class="fas fa-trash mr-2"></i>Eliminar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="<?= Router::url('/assets/js/pages/achievements-manage.js') ?>"></script>
