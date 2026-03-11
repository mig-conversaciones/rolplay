<?php

use App\Core\Router;

$programs = $programs ?? [];
$user = $user ?? null;
$dashboardUrl = (($user['role'] ?? '') === 'admin') ? '/admin' : '/instructor';
?>

<div id="programs-index-page">
<!-- Page Header -->
<div class="mb-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-3xl md:text-4xl font-bold text-neu-text-main mb-2">
                <i class="fas fa-folder-open text-sena-green mr-2"></i>
                Programas de Formacion
            </h1>
            <p class="text-neu-text-light">
                Catalogo compartido de programas para reutilizar analisis, soft skills y escenarios sin duplicar informacion
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?= Router::url($dashboardUrl) ?>" class="neu-flat px-4 py-2 rounded-full text-sm">
                <i class="fas fa-arrow-left mr-1"></i> Dashboard
            </a>
            <a href="<?= Router::url('/instructor/programs/create') ?>" class="neu-btn-primary px-4 py-2 rounded-full text-sm">
                <i class="fas fa-plus mr-1"></i> Cargar Programa
            </a>
        </div>
    </div>
</div>

<!-- Filtros y busqueda -->
<?php if (!empty($programs)): ?>
<div class="neu-flat p-6 mb-8">
    <div class="flex flex-col md:flex-row gap-4 items-center">
        <div class="flex-1 w-full">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-neu-text-light"></i>
                </div>
                <input
                    type="text"
                    id="search-programs"
                    placeholder="Buscar programa por nombre o codigo..."
                    class="neu-input w-full pl-10"
                >
            </div>
        </div>

        <select id="filter-status" class="neu-input">
            <option value="">Todos los estados</option>
            <option value="pending">Pendiente</option>
            <option value="analyzing">Analizando</option>
            <option value="completed">Completado</option>
            <option value="failed">Fallido</option>
        </select>

        <div class="text-neu-text-light text-sm whitespace-nowrap">
            <span id="results-count"><?= count($programs) ?></span> programa(s)
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Grid de programas -->
<?php if (empty($programs)): ?>
    <div class="neu-flat p-12 text-center">
        <div class="text-6xl mb-4"><i class="fas fa-clipboard-list text-neu-text-light"></i></div>
        <h3 class="text-xl font-bold text-neu-text-main mb-2">Aun no hay programas en el catalogo</h3>
        <p class="text-neu-text-light mb-6">Carga el primer programa para dejarlo disponible en el catalogo compartido del sistema.</p>
        <a href="<?= Router::url('/instructor/programs/create') ?>" class="neu-btn-primary px-6 py-3 rounded-full inline-block">
            <i class="fas fa-plus mr-2"></i> Cargar Primer Programa
        </a>
    </div>
<?php else: ?>
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6" id="programs-grid">
        <?php foreach ($programs as $p): ?>
            <?php
            $statusConfig = [
                'pending' => ['icon' => 'fa-clock', 'text' => 'Pendiente', 'class' => 'bg-yellow-100 text-yellow-800'],
                'analyzing' => ['icon' => 'fa-spinner fa-spin', 'text' => 'Analizando', 'class' => 'bg-blue-100 text-blue-800'],
                'completed' => ['icon' => 'fa-check-circle', 'text' => 'Completado', 'class' => 'bg-green-100 text-green-800'],
                'failed' => ['icon' => 'fa-times-circle', 'text' => 'Fallido', 'class' => 'bg-red-100 text-red-800'],
            ];
            $status = $p['status'] ?? 'pending';
            $config = $statusConfig[$status] ?? $statusConfig['pending'];
            $canDelete = (($user['role'] ?? '') === 'admin') || (isset($user['id']) && (int) $user['id'] === (int) ($p['instructor_id'] ?? 0));
            ?>
            <div
                class="program-card neu-flat transition-all hover:shadow-lg rounded-xl"
                data-status="<?= htmlspecialchars($status) ?>"
                data-title="<?= strtolower(htmlspecialchars($p['title'] ?? '')) ?>"
                data-code="<?= strtolower(htmlspecialchars($p['codigo_programa'] ?? '')) ?>"
            >
                <div class="bg-gradient-to-r from-sena-green to-sena-green-dark p-5 text-white relative overflow-hidden rounded-t-xl">
                    <div class="absolute inset-0 opacity-10">
                        <div class="absolute top-0 right-0 w-24 h-24 rounded-full bg-white transform translate-x-12 -translate-y-12"></div>
                    </div>

                    <div class="relative flex items-start justify-between">
                        <div class="flex-1 min-w-0">
                            <h3 class="text-lg font-bold mb-1 truncate">
                                <?= htmlspecialchars($p['title'] ?? 'Programa') ?>
                            </h3>
                            <?php if (!empty($p['codigo_programa'])): ?>
                                <p class="text-green-100 text-sm">
                                    <i class="fas fa-hashtag mr-1"></i><?= htmlspecialchars($p['codigo_programa']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="flex-shrink-0 ml-3">
                            <i class="fas fa-clipboard-list text-4xl opacity-30"></i>
                        </div>
                    </div>
                </div>

                <div class="p-5">
                    <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold <?= $config['class'] ?>">
                        <i class="fas <?= $config['icon'] ?>"></i>
                        <?= $config['text'] ?>
                    </span>

                    <div class="mt-4 space-y-2 text-sm text-neu-text-light">
                        <?php if (!empty($p['instructor_name'])): ?>
                            <div class="flex items-center gap-2">
                                <i class="fas fa-user-tie w-4"></i>
                                <span>Instructor: <?= htmlspecialchars((string) $p['instructor_name']) ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="flex items-center gap-2">
                            <i class="fas fa-calendar w-4"></i>
                            <span>Cargado: <?= date('d/m/Y', strtotime($p['created_at'] ?? 'now')) ?></span>
                        </div>

                        <?php if (!empty($p['scenarios_count'])): ?>
                            <div class="flex items-center gap-2">
                                <i class="fas fa-briefcase w-4 text-sena-green"></i>
                                <span>
                                    <strong class="text-neu-text-main"><?= (int) $p['scenarios_count'] ?></strong>
                                    escenario<?= ((int) $p['scenarios_count']) !== 1 ? 's' : '' ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mt-5 flex gap-2">
                        <a
                            href="<?= Router::url('/instructor/programs/' . (int) ($p['id'] ?? 0)) ?>"
                            class="flex-1 neu-btn-primary px-4 py-2 rounded-full text-center text-sm"
                        >
                            <i class="fas fa-eye mr-1"></i> Ver Detalles
                        </a>

                        <div class="relative">
                            <button
                                type="button"
                                class="neu-flat px-3 py-2 rounded-full hover:bg-gray-100 transition-colors"
                                data-dropdown-toggle="dropdown-<?= (int) ($p['id'] ?? 0) ?>"
                                title="Mas opciones"
                            >
                                <i class="fas fa-ellipsis-v text-neu-text-light"></i>
                            </button>
                            <div id="dropdown-<?= (int) ($p['id'] ?? 0) ?>" class="dropdown-menu absolute right-0 bottom-full mb-2 w-48 neu-flat rounded-lg shadow-xl" style="display: none; z-index: 1000;">
                                <?php if ($status === 'completed'): ?>
                                    <a href="<?= Router::url('/instructor/programs/' . (int) ($p['id'] ?? 0)) ?>" class="flex items-center gap-2 px-4 py-3 text-sm text-neu-text-main hover:bg-gray-50 transition-colors">
                                        <i class="fas fa-sync w-4 text-blue-500"></i>
                                        Generar escenario
                                    </a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                    <button type="button" data-delete-program="<?= (int) ($p['id'] ?? 0) ?>" class="w-full flex items-center gap-2 px-4 py-3 text-sm text-red-600 hover:bg-red-50 rounded-b-lg transition-colors">
                                        <i class="fas fa-trash w-4"></i>
                                        Eliminar
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div id="no-results" style="display: none;">
        <div class="neu-flat p-12 text-center">
            <div class="text-6xl mb-4"><i class="fas fa-search text-neu-text-light"></i></div>
            <h3 class="text-xl font-bold text-neu-text-main mb-2">No se encontraron programas</h3>
            <p class="text-neu-text-light mb-4">Intenta con otros terminos de busqueda o cambia los filtros</p>
            <button type="button" data-reset-filters class="neu-flat px-4 py-2 rounded-full text-sm">
                <i class="fas fa-redo mr-1"></i> Limpiar filtros
            </button>
        </div>
    </div>
<?php endif; ?>

<div id="delete-modal" class="fixed inset-0 bg-black bg-opacity-50 z-[2000] flex items-center justify-center" style="display: none;">
    <div class="neu-flat p-6 rounded-xl max-w-md mx-4">
        <h3 class="text-lg font-bold text-neu-text-main mb-2">Eliminar programa?</h3>
        <p class="text-neu-text-light mb-6">Esta accion no se puede deshacer. Se eliminaran tambien los escenarios asociados.</p>
        <div class="flex gap-3 justify-end">
            <button type="button" data-close-delete-modal class="neu-flat px-4 py-2 rounded-full text-sm">
                Cancelar
            </button>
            <form id="delete-form" method="post" action="" class="inline">
                <?= \App\Core\Controller::csrfField() ?>
                <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-full text-sm transition-colors">
                    <i class="fas fa-trash mr-1"></i> Eliminar
                </button>
            </form>
        </div>
    </div>
</div>

<script type="application/json" id="programs-index-data"><?= json_encode([
    'deleteBaseUrl' => Router::url('/instructor/programs/'),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= Router::url('/assets/js/pages/programs-index.js') ?>"></script>
</div>
