<?php
/**
 * @var array<string, mixed> $session
 * @var array{trail: list<array<string, mixed>>, skills: array<string, float>, closing: string} $review
 * @var list<array<string, mixed>> $achievements
 */
$score = $session['score_percent'] ?? null;
$message = match (true) {
    $score === null => 'Terminaste la simulación.',
    $score >= 80 => 'Muy buen manejo del caso. Tus decisiones cuidaron a las personas y resolvieron el problema.',
    $score >= 50 => 'Resolviste parte del caso. Revisa las decisiones marcadas para ver qué alternativa funcionaba mejor.',
    default => 'El caso se complicó. Lee las consecuencias de cada decisión y vuelve a intentarlo.',
};
$isDynamic = (bool) $session['is_dynamic'];
$tones = ['good' => 'good', 'neutral' => 'warn', 'bad' => 'bad'];
?>
<div class="mx-auto max-w-4xl stack">
    <div class="page-head">
        <div>
            <h1><?= icon('flag', 'h1-icon') ?>Tus resultados</h1>
            <p><?= e($session['scenario_title'] ?? 'Simulación dinámica') ?></p>
        </div>
        <button type="button" class="btn btn-secondary no-print" data-print><?= icon('print') ?>Imprimir</button>
    </div>

    <section class="card grid gap-8 md:grid-cols-2" aria-label="Resumen">
        <div>
            <p class="score"><?= percent($score) ?> <small>sobre 100</small></p>
            <p class="mt-4"><?= e($message) ?></p>
        </div>
<?php if ($review['skills'] !== []): ?>
        <div class="grid content-start gap-4">
            <h2>Por competencia</h2>
<?php foreach ($review['skills'] as $skill => $value): ?>
            <div class="skill"><span><?= e(label($skill)) ?></span><span class="tabular-nums"><?= percent($value) ?></span><?= meter($value, label($skill)) ?></div>
<?php endforeach ?>
        </div>
<?php endif ?>
    </section>

<?php if ($achievements !== []): ?>
    <section class="card" aria-labelledby="nuevos-logros">
        <h2 id="nuevos-logros">Logros obtenidos</h2>
        <ul class="mt-4 grid gap-4 sm:grid-cols-2">
<?php foreach ($achievements as $achievement): ?>
            <li class="flex items-center gap-3"><span class="medal"><?= icon($achievement['icon']) ?></span><span><strong><?= e($achievement['name']) ?></strong><br><span class="hint"><?= (int) $achievement['points'] ?> puntos</span></span></li>
<?php endforeach ?>
        </ul>
    </section>
<?php endif ?>

<?php if ($review['closing'] !== ''): ?>
    <section class="card"><h2>Cierre del caso</h2><p class="situation mt-3"><?= e($review['closing']) ?></p></section>
<?php endif ?>

    <section class="card" aria-labelledby="recorrido">
        <h2 id="recorrido">Tus decisiones</h2>
        <ol class="trail mt-5">
<?php foreach ($review['trail'] as $step): ?>
            <li>
                <div class="grid gap-2">
                    <p class="text-muted whitespace-pre-line"><?= e($step['text']) ?></p>
                    <p><strong>Elegiste:</strong> <?= e($step['choice']) ?></p>
                    <div><?= badge(label($step['type']), $tones[$step['type']] ?? '') ?></div>
<?php if ($step['feedback'] !== ''): ?>
                    <p><?= e($step['feedback']) ?></p>
<?php endif ?>
<?php if ($step['better'] !== null): ?>
                    <p><strong>Funcionaba mejor:</strong> <?= e($step['better']) ?></p>
<?php endif ?>
                </div>
            </li>
<?php endforeach ?>
        </ol>
    </section>

    <div class="row no-print">
<?php if ($session['expedition_id'] !== null): ?>
        <a class="btn" href="<?= e(url('/expeditions/' . (int) $session['expedition_id'])) ?>"><?= icon('compass') ?>Volver al mapa</a>
<?php elseif ($isDynamic && (int) ($session['program_id'] ?? 0) > 0): ?>
        <?= action_button('/learner/programs/' . (int) $session['program_id'] . '/start-dynamic', 'Intentar de nuevo', 'retry', '', '') ?>
<?php elseif ((int) ($session['scenario_id'] ?? 0) > 0): ?>
        <a class="btn" href="<?= e(url('/scenarios/' . (int) $session['scenario_id'])) ?>"><?= icon('retry') ?>Intentar de nuevo</a>
<?php endif ?>
<?php if ($session['expedition_id'] === null): ?>
        <a class="btn btn-secondary" href="<?= e(url('/scenarios')) ?>">Elegir otro escenario</a>
<?php endif ?>
    </div>
</div>
