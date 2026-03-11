<?php

use App\Core\Router;
use App\Models\SystemSetting;

$program = $program ?? null;
$scenarios = $scenarios ?? [];
$softSkillsView = $softSkills ?? [];
$user = $user ?? null;
$puterEnabled = (SystemSetting::get('puter_enabled', '1') ?? '1') === '1';
$puterAutoLogin = (SystemSetting::get('puter_auto_login', '0') ?? '0') === '1';
$puterLoginHint = (string) (SystemSetting::get('puter_login_hint', '') ?? '');
$puterPromptMode = (string) (SystemSetting::get('puter_prompt_mode', 'login') ?? 'login');

$statusLabels = [
    'pending' => 'Pendiente',
    'analyzing' => 'Analizando',
    'completed' => 'Completado',
    'failed' => 'Fallido',
    'error' => 'Error',
    'PENDIENTE' => 'Pendiente',
    'PROCESANDO' => 'Analizando',
    'COMPLETADO' => 'Completado',
    'ERROR' => 'Error',
];
$statusClasses = [
    'pending' => 'bg-yellow-100 text-yellow-800',
    'analyzing' => 'bg-blue-100 text-blue-800',
    'completed' => 'bg-green-100 text-green-800',
    'failed' => 'bg-red-100 text-red-800',
    'error' => 'bg-red-100 text-red-800',
    'PENDIENTE' => 'bg-yellow-100 text-yellow-800',
    'PROCESANDO' => 'bg-blue-100 text-blue-800',
    'COMPLETADO' => 'bg-green-100 text-green-800',
    'ERROR' => 'bg-red-100 text-red-800',
];
$currentStatus = $program['estado_analisis'] ?? ($program['status'] ?? 'pending');
$statusLabel = $statusLabels[$currentStatus] ?? (string) $currentStatus;
$statusClass = $statusClasses[$currentStatus] ?? 'bg-gray-100 text-gray-800';
$canManageProgram = (($user['role'] ?? '') === 'admin') || ((int) ($user['id'] ?? 0) === (int) ($program['instructor_id'] ?? 0));
?>

<?php if (!$program): ?>
    <section class="neu-flat p-6">
        <h2 class="text-xl font-bold text-neu-text-main mt-0">Programa no disponible</h2>
        <a class="neu-btn-primary px-4 py-2 rounded-full" href="<?= Router::url('/instructor/programs') ?>">Volver</a>
    </section>
    <?php return; ?>
<?php endif; ?>

<div id="program-show-page">
    <section class="neu-flat p-6">
        <div class="flex justify-between gap-4 flex-wrap items-start">
            <div>
                <h2 class="text-2xl font-bold text-neu-text-main m-0 mb-2"><?= htmlspecialchars((string) ($program['title'] ?? 'Programa')) ?></h2>
                <div class="flex items-center gap-3 flex-wrap">
                    <?php if (!empty($program['codigo_programa'])): ?>
                        <span class="text-neu-text-light text-sm">Codigo: <?= htmlspecialchars((string) $program['codigo_programa']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($program['instructor_name'])): ?>
                        <span class="text-neu-text-light text-sm">Cargado por: <?= htmlspecialchars((string) $program['instructor_name']) ?></span>
                    <?php endif; ?>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                </div>
            </div>
            <div class="flex gap-2 flex-wrap">
                <a class="neu-flat px-4 py-2 rounded-full text-sm" href="<?= Router::url('/instructor/programs') ?>">
                    <i class="fas fa-arrow-left mr-1"></i> Volver
                </a>
                <?php if (!empty($program['pdf_path'])): ?>
                    <a class="neu-flat px-4 py-2 rounded-full text-sm" href="<?= Router::url('/instructor/programs/' . (int) ($program['id'] ?? 0) . '/download-pdf') ?>" target="_blank" rel="noopener">
                        <i class="fas fa-file-pdf mr-1"></i> Ver PDF
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div id="loading-modal" class="app-overlay" role="dialog" aria-modal="true" aria-labelledby="loading-message" aria-describedby="loading-submessage">
        <div class="neu-flat p-6 rounded-xl app-overlay-card">
            <div class="text-4xl mb-4"><i class="fas fa-spinner fa-spin text-sena-green"></i></div>
            <p id="loading-message" class="text-neu-text-main font-semibold">Procesando...</p>
            <p id="loading-submessage" class="text-neu-text-light text-sm mt-2">Esto puede tomar hasta 1 minuto si la IA esta ocupada.</p>
            <button id="loading-close" class="neu-flat px-4 py-2 rounded-full text-sm mt-4" type="button">Seguir trabajando</button>
        </div>
    </div>

    <section class="neu-flat p-6 mt-4">
        <p class="text-neu-text-light text-sm mt-0 mb-4">
            Este programa hace parte del catalogo compartido. Si ya fue analizado, las soft skills y escenarios generados se reutilizan para todos los instructores.
        </p>
        <h3 class="text-xl font-bold text-neu-text-main mt-0">Datos del Programa</h3>
        <div class="grid gap-3">
            <?php if (!empty($program['competencias_text'])): ?>
                <div>
                    <strong>Competencias principales:</strong>
                    <div class="text-neu-text-light mt-1 whitespace-pre-line"><?= htmlspecialchars((string) $program['competencias_text']) ?></div>
                </div>
            <?php endif; ?>
            <?php if (!empty($program['perfil_egreso_text'])): ?>
                <div>
                    <strong>Perfil de egreso:</strong>
                    <div class="text-neu-text-light mt-1 whitespace-pre-line"><?= htmlspecialchars((string) $program['perfil_egreso_text']) ?></div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="neu-flat p-6 mt-4">
        <h3 class="text-xl font-bold text-neu-text-main mt-0">Analisis del Programa</h3>
        <?php $analysis = $program['analysis'] ?? null; ?>
        <?php if (!$analysis): ?>
            <p class="text-neu-text-light">Aun no hay analisis. Pulsa "Analizar programa" para extraer competencias.</p>
        <?php else: ?>
            <div class="grid gap-3">
                <?php if (!empty($analysis['sector'])): ?>
                    <div>
                        <strong>Sector sugerido:</strong>
                        <span class="text-neu-text-light ml-1"><?= htmlspecialchars((string) $analysis['sector']) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($softSkillsView) && is_array($softSkillsView)): ?>
                    <div>
                        <strong>Habilidades blandas recomendadas:</strong>
                        <div class="grid gap-3 mt-2">
                            <?php foreach ($softSkillsView as $skill): ?>
                                <div class="neu-flat p-4">
                                    <div class="flex items-center justify-between flex-wrap gap-2">
                                        <span class="font-semibold text-neu-text-main"><?= htmlspecialchars((string) ($skill['soft_skill_name'] ?? 'Soft skill')) ?></span>
                                        <?php if (isset($skill['weight'])): ?>
                                            <span class="text-sm text-neu-text-light">Peso <?= htmlspecialchars((string) $skill['weight']) ?>%</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($skill['description'])): ?>
                                        <p class="text-neu-text-light text-sm mt-2"><?= htmlspecialchars((string) $skill['description']) ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-neu-text-light">No se detectaron soft skills. Ejecuta el analisis nuevamente.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="neu-flat p-6 mt-4">
        <h3 class="text-xl font-bold text-neu-text-main mt-0">Acciones IA</h3>
        <div class="flex gap-4 flex-wrap items-end">
            <?php if (!($program['analysis'] ?? null)): ?>
                <form id="analyze-form" method="post" action="<?= Router::url('/instructor/programs/' . (int) ($program['id'] ?? 0) . '/analyze-async') ?>" class="m-0">
                    <?= \App\Core\Controller::csrfField() ?>
                    <button class="neu-btn-primary px-4 py-2 rounded-full" type="submit">
                        <i class="fas fa-brain mr-1"></i> Analizar programa
                    </button>
                </form>
            <?php endif; ?>

            <form id="generate-scenario-form" method="post" action="<?= Router::url('/instructor/programs/' . (int) ($program['id'] ?? 0) . '/generate-scenarios') ?>" class="flex gap-2 items-end m-0">
                <?= \App\Core\Controller::csrfField() ?>
                <div>
                    <label for="focus" class="text-neu-text-light text-sm block mb-1">Competencia foco (opcional)</label>
                    <select id="focus" name="focus" class="neu-input">
                        <option value="">Selecciona una habilidad...</option>
                        <?php foreach ((array) $softSkillsView as $skill): ?>
                            <?php $skillName = (string) ($skill['soft_skill_name'] ?? ''); ?>
                            <?php if ($skillName !== ''): ?>
                                <option value="<?= htmlspecialchars($skillName) ?>"><?= htmlspecialchars($skillName) ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="neu-flat px-4 py-2 rounded-full" type="submit" <?= !($program['analysis'] ?? null) ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '' ?>>
                    <i class="fas fa-magic mr-1"></i> Generar escenario IA
                </button>
            </form>
        </div>
        <div id="async-status" class="text-sm text-neu-text-light mt-3"></div>
    </section>

    <section class="neu-flat p-6 mt-4">
        <h3 class="text-xl font-bold text-neu-text-main mt-0">Escenarios IA generados</h3>
        <?php if (empty($scenarios)): ?>
            <p class="text-neu-text-light">Aun no hay escenarios IA para este programa. <?= ($program['analysis'] ?? null) ? 'Genera uno con el boton de arriba.' : 'Primero analiza el programa.' ?></p>
        <?php else: ?>
            <div class="grid gap-3">
                <?php foreach ($scenarios as $scenario): ?>
                    <div class="neu-flat p-4">
                        <div class="flex justify-between gap-3 flex-wrap items-center">
                            <div>
                                <div class="font-bold text-neu-text-main"><?= htmlspecialchars((string) ($scenario['title'] ?? 'Escenario')) ?></div>
                                <?php if (!empty($scenario['area']) || !empty($scenario['difficulty'])): ?>
                                    <div class="text-sm text-neu-text-light mt-1">
                                        <?php if (!empty($scenario['area'])): ?><span class="mr-3"><i class="fas fa-tag mr-1"></i><?= htmlspecialchars((string) $scenario['area']) ?></span><?php endif; ?>
                                        <?php if (!empty($scenario['difficulty'])): ?><span><i class="fas fa-signal mr-1"></i><?= htmlspecialchars((string) $scenario['difficulty']) ?></span><?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="flex gap-2 flex-wrap">
                                <a class="neu-btn-primary px-4 py-2 rounded-full text-sm" href="<?= Router::url('/scenarios/' . (int) ($scenario['id'] ?? 0)) ?>">
                                    <i class="fas fa-play mr-1"></i> Abrir
                                </a>
                                <?php if ($canManageProgram): ?>
                                    <form method="POST" action="<?= Router::url('/scenarios/' . (int) ($scenario['id'] ?? 0) . '/delete') ?>" data-confirm-message="Se eliminara este escenario generado y se quitara de las rutas asignadas. Continuar?" data-confirm-title="Eliminar escenario" data-confirm-accept="Eliminar">
                                        <?= \App\Core\Controller::csrfField() ?>
                                        <button class="neu-flat px-4 py-2 rounded-full text-sm text-red-700" type="submit">
                                            <i class="fas fa-trash mr-1"></i> Eliminar
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <script type="application/json" id="program-show-data"><?= json_encode([
        'programId' => (int) ($program['id'] ?? 0),
        'programAnalysis' => $program['analysis'] ?? null,
        'puterSettings' => [
            'enabled' => $puterEnabled,
            'autoLogin' => $puterAutoLogin,
            'loginHint' => $puterLoginHint,
            'promptMode' => $puterPromptMode,
        ],
        'routes' => [
            'saveScenarioBase' => Router::url('/instructor/programs/'),
            'analyzeAsync' => Router::url('/instructor/programs/' . (int) ($program['id'] ?? 0) . '/analyze-async'),
            'analysisStatus' => Router::url('/instructor/programs/' . (int) ($program['id'] ?? 0) . '/analysis-status'),
        ],
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
</div>

<script src="<?= Router::url('/assets/js/pages/program-show.js') ?>"></script>
