<?php
/**
 * @var array<string, mixed> $program
 * @var list<array<string, mixed>> $scenarios
 * @var list<array<string, mixed>> $softSkills
 * @var bool $canManage
 * @var array<string, mixed> $puter
 */
$id = (int) $program['id'];
$analysis = $program['analysis'];
$canGenerate = $canManage && $puter['enabled'] && $softSkills !== [];
$lines = array_filter(array_map(trim(...), explode("\n", (string) $program['competencias_text'])));
?>
<div class="stack">
    <a class="back" href="<?= e(url('/instructor/programs')) ?>"><?= icon('back') ?>Programas</a>
    <div class="page-head">
        <div>
            <h1><?= e($program['title']) ?></h1>
            <p><?= ($program['codigo_programa'] ?? '') !== '' ? 'Código ' . e($program['codigo_programa']) . ' · ' : '' ?>Cargado por <?= e($program['instructor_name'] ?? 'una cuenta eliminada') ?></p>
        </div>
        <div class="row">
<?php if (($program['pdf_path'] ?? '') !== ''): ?>
            <a class="btn btn-secondary" href="<?= e(url("/instructor/programs/{$id}/download-pdf")) ?>"><?= icon('file') ?>Ver PDF</a>
<?php endif ?>
<?php if ($canManage): ?>
            <?= action_button("/instructor/programs/{$id}/analyze", $softSkills === [] ? 'Analizar programa' : 'Volver a analizar', 'search', '', $softSkills === [] ? '' : 'btn-secondary') ?>
<?php endif ?>
        </div>
    </div>
<?php if ($softSkills === []): ?>
    <p class="notice is-warning"><?= icon('alert') ?><span>Analiza el programa para identificar sus habilidades. Hasta entonces, los aprendices no lo verán.</span></p>
<?php endif ?>

    <div class="grid items-start gap-6 lg:grid-cols-2">
        <section class="card stack">
            <h2>Contenido del programa</h2>
            <div><h3>Perfil de egreso</h3><p class="mt-2 whitespace-pre-line"><?= e($program['perfil_egreso_text']) ?></p></div>
            <div><h3>Competencias</h3><ul class="mt-2 grid list-disc gap-2 ps-5"><?php foreach ($lines as $line): ?><li><?= e($line) ?></li><?php endforeach ?></ul></div>
<?php if (($analysis['contextos_laborales'] ?? []) !== []): ?>
            <div><h3>Contextos laborales</h3><ul class="mt-2 grid list-disc gap-2 ps-5"><?php foreach ($analysis['contextos_laborales'] as $line): ?><li><?= e($line) ?></li><?php endforeach ?></ul></div>
<?php endif ?>
        </section>
        <div class="stack">
<?php if ($softSkills !== []): ?>
            <section class="card">
                <h2>Habilidades que se practican</h2>
                <ul class="plain-list mt-4">
<?php foreach ($softSkills as $skill): ?>
                    <li><h3><?= e(label($skill['soft_skill_name'])) ?></h3><p class="text-muted"><?= e($skill['description']) ?></p></li>
<?php endforeach ?>
                </ul>
            </section>
<?php endif ?>
            <section class="card stack">
                <h2>Escenarios creados</h2>
<?php if ($scenarios === []): ?>
                <p class="text-muted">Este programa aún no tiene escenarios propios.</p>
<?php else: ?>
                <ul class="plain-list">
<?php foreach ($scenarios as $scenario): ?>
                    <li class="flex flex-wrap items-center justify-between gap-3"><div class="min-w-0"><h3><a href="<?= e(url('/scenarios/' . (int) $scenario['id'] . '/review')) ?>"><?= e($scenario['title']) ?></a></h3><p class="hint"><?= e(label($scenario['difficulty'])) ?> · <?= e(format_date($scenario['created_at'])) ?></p></div><?= badge(...\App\Services\ScenarioReviewService::status($scenario)) ?></li>
<?php endforeach ?>
                </ul>
<?php endif ?>
<?php if ($canGenerate): ?>
                <form class="form border-t border-line pt-5" id="generar">
                    <?= field('focus', 'Competencia que quieres enfatizar', ['hint' => 'Si la dejas vacía, se usan todas las del programa.', 'attrs' => ['maxlength' => 200]]) ?>
                    <button class="btn"><?= icon('sparkles') ?>Generar escenario con IA</button>
                    <p class="hint">Quedará como borrador. Los aprendices lo verán cuando lo apruebes.</p>
                    <div id="estado" aria-live="polite"></div>
                </form>
<?php endif ?>
            </section>
<?php if ($canManage): ?>
            <div><?= action_button("/instructor/programs/{$id}/delete", 'Eliminar programa', 'trash', 'Se eliminarán «' . $program['title'] . '», su PDF y los ' . count($scenarios) . ' escenarios creados con él. No se puede deshacer.', 'btn-danger') ?></div>
<?php endif ?>
        </div>
    </div>
</div>
<?php if ($canGenerate): ?>
<?= \App\Core\View::partial('partials/puter_notice') ?>
<script type="application/json" id="datos"><?= json_for_script([
    'puter' => $puter,
    'saveUrl' => url("/api/programs/{$id}/scenarios"),
    'scenarioUrl' => url('/scenarios/'),
    'program' => [
        'title' => $program['title'], 'sector' => $program['sector'], 'profile' => $program['perfil_egreso_text'],
        'competencies' => array_slice(array_values($lines), 0, 20), 'contexts' => $analysis['contextos_laborales'] ?? [],
        'skills' => array_column($softSkills, 'soft_skill_name'),
    ],
]) ?></script>
<script type="module" src="<?= e(asset('js/program-show.js')) ?>"></script>
<?php endif ?>
