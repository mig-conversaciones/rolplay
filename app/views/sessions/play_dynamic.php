<?php
/**
 * @var array<string, mixed> $session
 * @var int $currentStage
 * @var array<string, mixed> $stageContent
 * @var list<array{stage: int, text: string, choice: string}> $history
 * @var array<string, mixed> $program
 * @var list<array<string, mixed>> $softSkills
 * @var array<string, mixed> $puter
 * @var bool $usesPuter
 */
$intro = (string) ($stageContent['context'] ?? $stageContent['consequence'] ?? $stageContent['resolution'] ?? '');
$situation = (string) ($stageContent['situation'] ?? $stageContent['new_situation'] ?? $stageContent['final_situation'] ?? '');
$options = array_column($stageContent['options'] ?? [], 'text');
?>
<div class="mx-auto max-w-3xl stack">
    <section class="card stack" id="juego">
        <div>
            <p class="hint"><?= e($program['title'] ?? 'Simulación') ?></p>
            <div class="mt-2 flex items-center gap-3">
                <progress class="meter" max="3" value="<?= $currentStage - 1 ?>" aria-label="Avance"></progress>
                <span class="hint whitespace-nowrap">Etapa <?= $currentStage ?> de 3</span>
            </div>
        </div>
        <h1><?= e($stageContent['title'] ?? 'Simulación') ?></h1>
<?php if ($intro !== ''): ?>
        <p class="text-muted"><?= e($intro) ?></p>
<?php endif ?>
        <p class="situation"><?= e($situation) ?></p>
        <form class="stack" id="decision">
            <fieldset class="options">
                <legend class="mb-3 text-lg font-semibold text-navy"><?= e($stageContent['question'] ?? '¿Qué haces?') ?></legend>
<?php foreach ($options as $index => $text): ?>
                <button type="button" class="option" data-option="<?= (int) $index ?>" aria-pressed="false"><span class="option-key" aria-hidden="true"><?= chr(65 + (int) $index) ?></span><span><?= e($text) ?></span></button>
<?php endforeach ?>
            </fieldset>
            <div id="consecuencia" aria-live="polite"></div>
            <div class="row justify-end"><button class="btn" id="confirmar-decision" disabled>Confirmar decisión</button></div>
        </form>
    </section>
<?php if ($history !== []): ?>
    <details class="card">
        <summary class="font-medium">Lo que has decidido hasta ahora</summary>
        <ol class="trail mt-4">
<?php foreach ($history as $item): ?>
            <li><div><p class="text-muted"><?= e($item['text']) ?></p><p class="mt-1 font-medium"><?= e($item['choice']) ?></p></div></li>
<?php endforeach ?>
        </ol>
    </details>
<?php endif ?>
</div>
<?= $usesPuter ? \App\Core\View::partial('partials/puter_notice') : '' ?>
<script type="application/json" id="datos"><?= json_for_script([
    'stage' => $currentStage,
    'stageUrl' => url('/api/sessions/' . (int) $session['id'] . '/stages'),
    'resultsUrl' => url('/sessions/' . (int) $session['id'] . '/results'),
    'puter' => $usesPuter ? $puter : null,
    'program' => ['title' => $program['title'] ?? '', 'sector' => $program['sector'] ?? ''],
    'skills' => array_column($softSkills, 'soft_skill_name'),
    'situation' => $situation,
    'history' => $history,
]) ?></script>
<script type="module" src="<?= e(asset('js/stages.js')) ?>"></script>
