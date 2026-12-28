<?php
/**
 * @var array<string, mixed> $scenario
 * @var list<array<string, mixed>> $decisions
 * @var string $closing
 * @var array{blocking: list<string>, warnings: list<string>} $issues
 * @var array{0: string, 1: string} $status
 * @var string $revision
 * @var ?string $approver
 * @var bool $canManage
 * @var string $back
 */
use App\Services\ScoreCalculator;

$id = (int) $scenario['id'];
$active = (bool) $scenario['is_active'];
$approved = $scenario['approved_at'] !== null;
$program = (int) ($scenario['program_id'] ?? 0);
$tones = ['good' => 'good', 'neutral' => 'warn', 'bad' => 'bad'];
?>
<div class="mx-auto max-w-4xl stack">
    <a class="back no-print" href="<?= e(url($back)) ?>"><?= icon('back') ?><?= $program > 0 ? 'Programa' : 'Escenarios' ?></a>
    <section class="card stack">
        <div>
            <div class="row mb-3"><?= badge(...$status) ?><?= badge(label($scenario['area'])) ?><?= badge(label($scenario['difficulty'])) ?><?= (bool) $scenario['is_ai_generated'] ? badge('Creado con IA') : '' ?></div>
            <h1><?= e($scenario['title']) ?></h1>
            <p class="situation mt-3"><?= e($scenario['description']) ?></p>
            <p class="hint mt-3"><?= count($decisions) ?> <?= count($decisions) === 1 ? 'decisión' : 'decisiones' ?>, unos <?= (int) ($scenario['estimated_duration'] ?: 15) ?> minutos.<?= $approved ? ' Aprobado el ' . e(format_date($scenario['approved_at'])) . ($approver === null ? '' : ' por ' . e($approver)) . '.' : ' Nadie lo ha aprobado todavía.' ?></p>
        </div>
<?php foreach (['blocking' => ['Corrige esto antes de aprobarlo', 'is-error'], 'warnings' => ['Conviene revisar', 'is-warning']] as $kind => [$heading, $class]): ?>
<?php if ($issues[$kind] !== []): ?>
        <div class="notice <?= $class ?>"><?= icon('alert') ?><div><strong><?= $heading ?></strong><ul class="mt-1 list-disc ps-5"><?php foreach ($issues[$kind] as $issue): ?><li><?= e($issue) ?></li><?php endforeach ?></ul></div></div>
<?php endif ?>
<?php endforeach ?>
<?php if ($canManage): ?>
        <div class="row no-print">
<?php if ((!$approved || !$active) && $issues['blocking'] === []): ?>
            <?= action_button("/scenarios/{$id}/approve", $approved ? 'Volver a mostrar' : 'Aprobar caso', 'check', class: '', fields: ['revision' => $revision]) ?>
<?php endif ?>
            <a class="btn btn-secondary" href="<?= e(url("/scenarios/{$id}/edit")) ?>"><?= icon('pencil') ?>Editar</a>
<?php if ($active): ?>
            <?= action_button("/scenarios/{$id}/hide", 'Ocultar', 'eye-off', 'Los aprendices dejarán de ver este caso en el catálogo y en las rutas.' . ($approved ? '' : ' Para volver a mostrarlo habrá que aprobarlo.')) ?>
<?php endif ?>
            <?= action_button("/scenarios/{$id}/delete", 'Eliminar', 'trash', 'Se eliminará «' . $scenario['title'] . '» y dejará de aparecer en las rutas. No se puede deshacer.', 'btn-quiet btn-danger') ?>
        </div>
<?php else: ?>
        <p class="hint">Solo lo puede cambiar o aprobar <?= $program > 0 ? 'quien creó su programa o administración' : 'administración, porque no pertenece a un programa' ?>.</p>
<?php endif ?>
    </section>

    <p class="hint">Durante la partida, el aprendiz ve las opciones en un orden al azar y no ve los puntos.</p>
<?php foreach ($decisions as $index => $decision): ?>
    <section class="card stack" aria-labelledby="decision-<?= $index + 1 ?>">
        <div><h2 id="decision-<?= $index + 1 ?>">Decisión <?= $index + 1 ?></h2><p class="mt-3 whitespace-pre-line"><?= e($decision['text']) ?></p></div>
        <ul class="plain-list">
<?php foreach ($decision['options'] as $number => $option): $type = ScoreCalculator::feedbackType($decision['options'], $number); ?>
            <li class="grid gap-2">
                <div class="row"><?= badge(label($type), $tones[$type]) ?><span class="hint">Suma <?= (int) array_sum($option['scores']) ?></span></div>
                <h3><?= e($option['text']) ?></h3>
                <p><?= $option['feedbackText'] !== '' ? e($option['feedbackText']) : '<span class="hint">Sin explicación propia.</span>' ?></p>
                <p class="hint"><?= $option['scores'] === [] ? 'No puntúa ninguna competencia.' : e(implode(' · ', array_map(static fn(int|string $skill, int $points): string => label($skill) . ' ' . ($points > 0 ? '+' : '') . $points, array_keys($option['scores']), $option['scores']))) ?></p>
            </li>
<?php endforeach ?>
        </ul>
    </section>
<?php endforeach ?>
<?php if ($closing !== ''): ?>
    <section class="card"><h2>Cierre</h2><p class="mt-3 whitespace-pre-line"><?= e($closing) ?></p></section>
<?php endif ?>
</div>
