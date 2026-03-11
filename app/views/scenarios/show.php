<?php

declare(strict_types=1);

use App\Core\Router;
use App\Models\SystemSetting;

$scenario = $scenario ?? null;
$steps = $scenario['steps'] ?? [];
$canManageScenario = $canManageScenario ?? false;
$puterEnabled = (SystemSetting::get('puter_enabled', '1') ?? '1') === '1';
$puterAutoLogin = (SystemSetting::get('puter_auto_login', '0') ?? '0') === '1';
$puterLoginHint = (string) (SystemSetting::get('puter_login_hint', '') ?? '');
$puterPromptMode = (string) (SystemSetting::get('puter_prompt_mode', 'login') ?? 'login');

if (count($steps) === 1 && empty($steps[0]['text']) && empty($steps[0]['situation']) && empty($steps[0]['options'])) {
    $steps = [];
}

$playableSteps = array_values(array_filter($steps, static function ($step): bool {
    $options = $step['options'] ?? [];
    return is_array($options) && count($options) >= 2;
}));
$malformedSteps = array_values(array_filter($steps, static function ($step): bool {
    $options = $step['options'] ?? [];
    return is_array($options) && count($options) === 1;
}));
$isScenarioMalformed = empty($playableSteps) || !empty($malformedSteps);
?>
<?php if (!$scenario): ?>
    <section class="card">
        <h2 style="margin-top:0;">Escenario no disponible</h2>
        <a class="btn btn-primary" href="<?= Router::url('/scenarios') ?>">Volver a escenarios</a>
    </section>
    <?php return; ?>
<?php endif; ?>

<section class="neu-flat p-6">
    <div class="flex justify-between gap-4 flex-wrap items-start">
        <div>
            <h2 class="text-2xl font-bold text-neu-text-main m-0 mb-2"><?= htmlspecialchars((string) ($scenario['title'] ?? 'Escenario')) ?></h2>
            <p class="text-neu-text-light m-0"><?= htmlspecialchars((string) ($scenario['description'] ?? '')) ?></p>
        </div>
        <div class="text-sm text-neu-text-light min-w-[200px]">
            <div><strong>Area:</strong> <?= htmlspecialchars((string) ($scenario['area'] ?? 'general')) ?></div>
            <div><strong>Dificultad:</strong> <?= htmlspecialchars((string) ($scenario['difficulty'] ?? 'general')) ?></div>
            <div><strong>Duracion:</strong> <?= (int) ($scenario['estimated_duration'] ?? 15) ?> min</div>
        </div>
    </div>
    <div class="mt-4 flex gap-2 flex-wrap">
        <a class="neu-flat px-4 py-2 rounded-full" href="<?= Router::url('/scenarios') ?>">Lista</a>
        <a class="neu-flat px-4 py-2 rounded-full" href="<?= Router::homeUrl() ?>">
            <i class="fas fa-home mr-1"></i>Inicio
        </a>
        <?php if ($canManageScenario): ?>
            <form method="POST"
                action="<?= Router::url('/scenarios/' . (int) ($scenario['id'] ?? 0) . '/delete') ?>"
                data-confirm-message="Se eliminara este escenario y tambien se quitara de las rutas donde este asignado. Continuar?"
                data-confirm-title="Eliminar escenario"
                data-confirm-accept="Eliminar">
                <?= \App\Core\Controller::csrfField() ?>
                <button class="neu-flat px-4 py-2 rounded-full text-red-700" type="submit">
                    <i class="fas fa-trash mr-1"></i> Eliminar escenario
                </button>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php if ($isScenarioMalformed): ?>
    <section class="neu-flat p-6 mt-4 border border-red-200">
        <h3 class="text-xl font-bold text-neu-text-main mt-0">Escenario incompleto</h3>
        <p class="text-neu-text-light mb-0">
            Este escenario tiene pasos sin suficientes opciones para jugarlo correctamente.
            <?php if ($canManageScenario): ?>
                Puedes eliminarlo desde aqui y generar uno nuevo.
            <?php endif; ?>
        </p>
    </section>
<?php endif; ?>

<section class="neu-flat p-6 mt-4">
    <h3 class="text-xl font-bold text-neu-text-main mt-0">Simulacion (base)</h3>
    <p class="text-neu-text-light">Simulacion interactiva: avanza paso a paso y guarda decisiones en la base de datos.</p>
</section>

<?php if ($isScenarioMalformed): ?>
    <section class="neu-flat p-6 mt-4">
        <h3 class="text-xl font-bold text-neu-text-main mt-0">Simulacion no disponible</h3>
        <p class="text-neu-text-light">El escenario tiene pasos incompletos o con opciones insuficientes. No se puede ejecutar de forma confiable.</p>
    </section>
<?php elseif (empty($steps) && !$puterEnabled): ?>
    <section class="neu-flat p-6 mt-4">
        <h3 class="text-xl font-bold text-neu-text-main mt-0">Sin pasos</h3>
        <p class="text-neu-text-light">El escenario no tiene pasos definidos y la Inteligencia Artificial esta deshabilitada. No es posible simularlo.</p>
    </section>
<?php else: ?>
    <?php $totalPlayable = count($playableSteps); ?>
    <div id="scenario-show-page">
        <section class="neu-flat p-6 mt-4">
            <div class="flex justify-between gap-2 items-center flex-wrap">
                <h3 class="text-xl font-bold text-neu-text-main m-0">Simulacion</h3>
                <div class="text-neu-text-light text-sm">
                    Progreso: <span id="rp-progress">0</span>% - Decisiones: <span id="rp-decisions">0</span>/<span id="rp-total-playable"><?= (int) $totalPlayable ?></span>
                </div>
            </div>
            <div id="rp-scoreboard" class="text-neu-text-light mt-2 text-sm"></div>
        </section>

        <section class="neu-flat p-6 mt-4">
            <div class="flex justify-between gap-2 items-center">
                <h3 id="rp-step-title" class="text-xl font-bold text-neu-text-main m-0">Paso 1</h3>
                <span id="rp-step-id" class="text-neu-text-light text-sm"></span>
            </div>
            <p id="rp-step-text" class="mt-2"></p>
            <div id="rp-options" class="grid gap-2 mt-2"></div>
            <div id="rp-feedback" class="mt-2"></div>
            <div id="rp-summary" class="mt-4"></div>
            <div class="mt-4 flex gap-2 flex-wrap">
                <button id="rp-next" class="neu-btn-primary px-4 py-2 rounded-full" type="button" disabled>Siguiente</button>
                <a class="neu-flat px-4 py-2 rounded-full" href="<?= Router::url('/scenarios') ?>">Salir</a>
            </div>
        </section>

        <div id="rp-summary-modal" class="app-overlay" role="dialog" aria-modal="true" aria-labelledby="rp-summary-title">
            <div class="neu-flat p-6 experience-modal-panel">
                <div class="flex items-center justify-between mb-3">
                    <h4 id="rp-summary-title" class="text-lg font-semibold text-neu-text-main m-0">Resumen del escenario</h4>
                    <button id="rp-summary-close" class="neu-flat px-3 py-1 rounded-full text-sm" type="button">Cerrar</button>
                </div>
                <div id="rp-summary-content" class="text-neu-text-light text-sm"></div>
                <div class="mt-4 flex justify-end">
                    <a class="neu-btn-primary px-4 py-2 rounded-full text-sm" href="<?= Router::url('/scenarios') ?>">Volver a escenarios</a>
                </div>
            </div>
        </div>

        <script type="application/json" id="scenario-show-data"><?= json_encode([
            'scenarioId' => (int) ($scenario['id'] ?? 0),
            'steps' => array_values($steps),
            'puterSettings' => [
                'enabled' => $puterEnabled,
                'autoLogin' => $puterAutoLogin,
                'loginHint' => $puterLoginHint,
                'promptMode' => $puterPromptMode,
            ],
            'scenarioContext' => [
                'title' => $scenario['title'] ?? '',
                'description' => $scenario['description'] ?? '',
                'area' => $scenario['area'] ?? '',
                'difficulty' => $scenario['difficulty'] ?? '',
            ],
            'routes' => [
                'startSession' => Router::url('/api/sessions/start/' . (int) ($scenario['id'] ?? 0)),
                'recordDecision' => Router::url('/api/decisions'),
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>
        <script src="<?= Router::url('/assets/js/pages/scenario-show.js') ?>"></script>
    </div>
<?php endif; ?>
