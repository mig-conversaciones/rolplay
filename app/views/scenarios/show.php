<?php
/**
 * @var array<string, mixed> $scenario
 * @var int $steps
 * @var bool $resumable
 * @var bool $canManage
 * @var array<string, mixed> $puter
 * @var bool $usesPuter
 */
$id = (int) $scenario['id'];
?>
<div class="mx-auto max-w-3xl stack">
    <a class="back no-print" href="<?= e(url('/scenarios')) ?>"><?= icon('back') ?>Todos los escenarios</a>

    <section class="card stack" id="intro">
        <div>
            <div class="row mb-3"><?= badge(label($scenario['area'])) ?><?= badge(label($scenario['difficulty'])) ?></div>
            <h1><?= e($scenario['title']) ?></h1>
            <p class="situation mt-3"><?= e($scenario['description']) ?></p>
        </div>
        <p class="text-muted"><?= $steps ?> <?= $steps === 1 ? 'decisión' : 'decisiones' ?>, unos <?= (int) ($scenario['estimated_duration'] ?: 15) ?> minutos. Tu avance se guarda después de cada una.</p>
        <div class="row">
            <button type="button" class="btn" id="empezar"><?= icon('play') ?><?= $resumable ? 'Continuar donde quedaste' : 'Empezar' ?></button>
<?php if ($canManage): ?>
            <?= action_button("/scenarios/{$id}/delete", 'Eliminar escenario', 'trash', 'Se eliminará «' . $scenario['title'] . '» y dejará de aparecer en las rutas. No se puede deshacer.', 'btn-quiet btn-danger') ?>
<?php endif ?>
        </div>
        <noscript><p class="notice is-warning">Activa JavaScript en tu navegador para jugar este escenario.</p></noscript>
    </section>

    <section class="card stack" id="juego" aria-label="Simulación" hidden></section>
</div>
<?= $usesPuter ? \App\Core\View::partial('partials/puter_notice') : '' ?>
<script type="application/json" id="datos"><?= json_for_script([
    'startUrl' => url("/api/scenarios/{$id}/start"),
    'sessionUrl' => url('/api/sessions/'),
    'resultsUrl' => url('/sessions/'),
    'puter' => $usesPuter ? $puter : null,
    'scenario' => ['title' => $scenario['title'], 'description' => $scenario['description'], 'area' => label($scenario['area'])],
]) ?></script>
<script type="module" src="<?= e(asset('js/scenario.js')) ?>"></script>
