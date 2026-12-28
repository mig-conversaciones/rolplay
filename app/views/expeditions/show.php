<?php
/**
 * @var array<string, mixed> $expedition
 * @var bool $paused
 * @var list<array<string, mixed>> $lessons
 * @var int $ready
 */
use App\Core\View;
use App\Services\ExpeditionRules;

$id = $expedition['id'];
$perks = $expedition['perks'];
$stops = $expedition['map']['stops'];
$current = $expedition['current_stop'];
$stop = $stops[$current];
$recovery = ExpeditionRules::pauseRecovery($perks);
$lesson = $lessons[0] ?? null;
$back = $expedition['route_id'] === null ? '/routes' : '/routes/' . (int) $expedition['route_id'];
$showsSkills = ExpeditionRules::has($perks, 'explorar');
$showsAll = ExpeditionRules::has($perks, 'anticipar');
$canSwap = ExpeditionRules::canSwap($perks);
$final = count($stops) - 1;

$place = static fn(array $option): string => $option['type'] === 'pause' ? 'pausa' : ExpeditionRules::place((string) ($option['area'] ?? ''));
$optionName = static fn(array $option): string => $option['type'] === 'pause' ? 'Pausa de reflexión' : (string) $option['title'];
$skillList = static fn(array $option): string => implode(', ', array_map(label(...), $option['skills'] ?? []));

$marks = [];
foreach ($stops as $index => $item) {
    $chosen = $item['chosen'] === null ? null : $item['options'][$item['chosen']];
    $marks[] = match (true) {
        $chosen !== null => $place($chosen),
        $index === $final => 'final',
        $index > $current && !$showsAll => 'niebla',
        count($item['options']) > 1 => 'cruce',
        default => $place($item['options'][0]),
    };
}
$last = $current > 0 ? $stops[$current - 1] : null;
$cleared = $last !== null && $last['options'][$last['chosen']]['type'] === 'case' ? $last : null;
?>
<div class="screen" data-screen="<?= $paused ? 'camp' : 'map' ?>">
    <header class="bar">
        <a class="tool" href="<?= e(url($back)) ?>"><?= icon('back') ?><span class="bar-text">Salir del mapa</span></a>
        <h1 class="bar-title"><?= e($expedition['route_name'] ?? 'Expedición') ?></h1>
    </header>
    <section class="hud" aria-label="Tu estado">
        <p class="hud-stop">Parada <?= $current + 1 ?> de <?= count($stops) ?></p>
        <?= View::partial('partials/confidence', ['confidence' => $expedition['confidence']]) ?>
        <p class="hud-xp"><?= icon('star') ?><strong><?= array_sum($expedition['xp']) ?></strong><span class="sr-only"> de experiencia en esta expedición</span></p>
    </section>
<?php if ($paused): ?>
    <div class="scene"><canvas aria-hidden="true"></canvas></div>
    <section class="panel" aria-labelledby="pausa">
        <h2 id="pausa">Pausa de reflexión</h2>
<?php if ($lesson !== null): ?>
        <p>Mira de nuevo una decisión de «<?= e($lesson['case']) ?>»:</p>
        <p class="quote"><?= e($lesson['text']) ?></p>
        <dl class="compare">
            <div class="is-<?= e($lesson['type']) ?>"><dt>Elegiste</dt><dd><?= e($lesson['choice']) ?></dd></div>
            <div class="is-good"><dt>Funcionaba mejor</dt><dd><?= e($lesson['better']) ?></dd></div>
        </dl>
        <p><?= e($lesson['feedback']) ?></p>
        <p><strong>¿Qué te diría esa opción si te pasara en el trabajo?</strong> Piénsalo con calma antes de seguir.</p>
<?php else: ?>
        <p>Hasta aquí, todas tus decisiones fueron acertadas. Toma aire y piensa qué te ha funcionado.</p>
<?php endif ?>
        <?= action_button("/expeditions/{$id}/pause", "Seguir (+{$recovery} de confianza)", 'next', '', '', ['stop' => $current]) ?>
    </section>
<?php else: ?>
    <section class="world" aria-labelledby="mapa">
        <h2 id="mapa" class="sr-only">Mapa</h2>
        <canvas aria-hidden="true"></canvas>
        <ol class="stops">
<?php foreach ($stops as $index => $item):
    $state = $index < $current ? 'done' : ($index === $current ? 'current' : 'next');
    $chosen = $item['chosen'] === null ? null : $item['options'][$item['chosen']];
    $name = match (true) {
        $state === 'done' && $chosen !== null => 'superada: ' . $optionName($chosen),
        $state === 'current' => 'estás aquí',
        $index === $final => 'caso final',
        default => 'por descubrir',
    };
?>
            <li class="stop is-<?= $state ?>"<?= $state === 'current' ? ' aria-current="step"' : '' ?>>
<?php if ($state === 'current'): ?>
                <a class="stop-dot" href="#caminos" aria-label="Parada <?= $index + 1 ?>, <?= e($name) ?>. Ir a los caminos"><?= $index + 1 ?></a>
<?php else: ?>
                <button type="button" class="stop-dot" data-open-dialog="parada-<?= $index ?>" aria-label="Parada <?= $index + 1 ?>, <?= e($name) ?>"><?= $state === 'done' ? icon('check') : $index + 1 ?></button>
<?php endif ?>
            </li>
<?php endforeach ?>
        </ol>
    </section>
    <section class="hand" id="caminos" tabindex="-1" aria-labelledby="caminos-titulo">
<?php if ($stop['chosen'] !== null): $chosen = $stop['options'][$stop['chosen']]; ?>
        <h2 id="caminos-titulo">Caso a la mitad</h2>
        <div class="deck">
            <article class="ticket"><canvas class="ticket-art" data-place="<?= e($place($chosen)) ?>" aria-hidden="true"></canvas>
                <h3><?= e($chosen['title']) ?></h3><p>Tus decisiones están guardadas.</p>
                <a class="btn" href="<?= e(url("/expeditions/{$id}/play")) ?>"><?= icon('play') ?>Continuar el caso</a>
            </article>
        </div>
<?php else: ?>
        <h2 id="caminos-titulo"><?= $current === $final ? 'Caso final' : (count($stop['options']) > 1 ? 'Elige tu camino' : 'Tu siguiente parada') ?></h2>
<?php if ($current === $final): ?>
        <p>Para ganar, saca al menos <?= ExpeditionRules::FINAL_MIN ?> sobre 100 y conserva algo de confianza.</p>
<?php endif ?>
        <div class="deck">
<?php foreach ($stop['options'] as $number => $option): $isPause = $option['type'] === 'pause'; ?>
            <article class="ticket<?= $isPause ? ' is-pause' : ($current === $final ? ' is-final' : '') ?>"><canvas class="ticket-art" data-place="<?= e($isPause ? 'campamento' : $place($option)) ?>" aria-hidden="true"></canvas>
                <p class="ticket-kind"><?= $isPause ? 'Descanso' : e(label($option['difficulty'])) . (($option['area'] ?? '') !== '' ? ' · ' . e(label($option['area'])) : '') ?></p>
                <h3><?= e($optionName($option)) ?></h3>
<?php if ($isPause): ?>
                <p>Repasa una decisión y recupera <?= $recovery ?> de confianza. No da experiencia.</p>
<?php else: ?>
                <p><?= icon('star') ?>Hasta <?= 10 * ExpeditionRules::level((string) $option['difficulty']) ?> de experiencia por competencia</p>
<?php if ($showsSkills && ($option['skills'] ?? []) !== []): ?>
                <p><strong>Practica:</strong> <?= e($skillList($option)) ?></p>
<?php endif ?>
<?php endif ?>
                <form method="post" action="<?= e(url("/expeditions/{$id}/choose")) ?>" data-go>
                    <?= csrf_field() ?><input type="hidden" name="stop" value="<?= $current ?>"><input type="hidden" name="option" value="<?= $number ?>">
                    <button class="btn" aria-label="Ir a: <?= e($optionName($option)) ?>">Ir aquí<?= icon('next') ?></button>
                </form>
<?php if (!$isPause && $canSwap): ?>
                <?= action_button("/expeditions/{$id}/swap", 'Usar Relevo', 'retry', 'Cambiarás este caso por otro de la ruta. Solo puedes hacerlo una vez en esta expedición.', 'btn-alt btn-small', ['stop' => $current, 'option' => $number], $optionName($option)) ?>
<?php endif ?>
            </article>
<?php endforeach ?>
        </div>
<?php endif ?>
    </section>
<?php foreach ($stops as $index => $item): if ($index === $current) { continue; }
    $chosen = $item['chosen'] === null ? null : $item['options'][$item['chosen']]; ?>
    <dialog class="pop" id="parada-<?= $index ?>" aria-labelledby="parada-<?= $index ?>-titulo">
        <p class="kicker">Parada <?= $index + 1 ?> · Nivel <?= e(mb_strtolower(label(ExpeditionRules::levelName($item['level'])))) ?></p>
<?php if ($index < $current && $chosen !== null): ?>
        <h2 id="parada-<?= $index ?>-titulo"><?= e($optionName($chosen)) ?></h2>
        <p><?= $chosen['type'] === 'pause' ? 'Aquí te detuviste a pensar y recuperaste confianza.' : 'Resultado: ' . percent($item['result']['percent'] ?? null) . ' sobre 100. Ganaste ' . (int) ($item['result']['xp'] ?? 0) . ' de experiencia.' ?></p>
<?php elseif ($showsAll): ?>
        <h2 id="parada-<?= $index ?>-titulo"><?= $index === $final ? 'Caso final' : 'Caminos de esta parada' ?></h2>
        <ul class="rules">
<?php foreach ($item['options'] as $option): ?>
            <li><?= icon($option['type'] === 'pause' ? 'leaf' : 'clipboard') ?><span><strong><?= e($optionName($option)) ?></strong><?= $showsSkills && ($option['skills'] ?? []) !== [] ? '<br>Practica: ' . e($skillList($option)) : '' ?></span></li>
<?php endforeach ?>
        </ul>
<?php else: ?>
        <h2 id="parada-<?= $index ?>-titulo"><?= $index === $final ? 'Caso final' : 'Por descubrir' ?></h2>
        <p><?= $index === $final ? 'El reto más exigente te espera al final del camino. Para ganar necesitas al menos ' . ExpeditionRules::FINAL_MIN . ' sobre 100 en él.' : 'La niebla cubre este lugar. Verás sus caminos cuando llegues.' ?></p>
<?php endif ?>
        <form method="dialog" class="row"><button class="btn" autofocus>Volver al mapa</button></form>
    </dialog>
<?php endforeach ?>
    <div class="foot">
        <a class="btn btn-alt btn-small" href="<?= e(url("/skills?desde=expedicion-{$id}")) ?>"><?= icon('sparkles') ?>Habilidades<?php if ($ready > 0): ?><span class="count"><?= $ready ?><span class="sr-only"> por desbloquear</span></span><?php endif ?></a>
        <?= action_button("/expeditions/{$id}/abandon", 'Abandonar expedición', 'flag', 'La expedición terminará aquí. Conservas la experiencia que ya ganaste; si tienes un caso a la mitad, se descarta.', 'btn-alt btn-small') ?>
    </div>
    <script type="application/json" id="datos"><?= json_for_script([
        'seed' => $id, 'current' => $current, 'marks' => $marks,
        'cleared' => $cleared === null ? null : [
            'title' => $optionName($cleared['options'][$cleared['chosen']]), 'percent' => percent($cleared['result']['percent'] ?? null), 'confidence' => $expedition['confidence'],
            'branches' => array_map(static fn(string $b, int $v): array => [$b === ExpeditionRules::FREE_XP ? 'Experiencia libre' : label($b), $v], array_keys($cleared['result']['branches'] ?? []), array_values($cleared['result']['branches'] ?? [])),
        ],
    ]) ?></script>
<?php endif ?>
</div>
