<?php
/**
 * @var array<string, mixed> $expedition
 * @var list<array<string, mixed>> $lessons
 * @var int $ready
 * @var bool $enabled
 */
use App\Services\ExpeditionRules;

$stops = $expedition['map']['stops'];
$played = array_filter($stops, static fn(array $s): bool => $s['result'] !== null);
$message = match ($expedition['status']) {
    'won' => ['¡Completaste la expedición!', 'Llegaste hasta el caso final y lo superaste. El próximo mapa será distinto.'],
    'lost' => $expedition['confidence'] > 0 ? ['¡Casi lo logras!', 'Llegaste al caso final, pero necesitabas al menos ' . ExpeditionRules::FINAL_MIN . ' sobre 100 en él. Tu experiencia se queda contigo: mira qué puedes hacer distinto y vuelve a intentarlo.'] : ['De vuelta al campamento', 'Te quedaste sin confianza, pero lo que aprendiste se queda contigo. Mira qué puedes hacer distinto y vuelve a intentarlo.'],
    default => ['Dejaste esta expedición', 'Conservas la experiencia que ganaste.' . ($enabled ? ' Puedes empezar otra cuando quieras.' : '')],
};
$routeId = $expedition['route_id'];
$xp = array_sum($expedition['xp']);
?>
<div class="screen" data-screen="summary" data-status="<?= e($expedition['status']) ?>">
    <header class="bar"><a class="tool"<?= $routeId === null || !$enabled ? ' data-exit' : '' ?> href="<?= e(url($routeId === null ? '/routes' : '/routes/' . (int) $routeId)) ?>"><?= icon('back') ?><?= $routeId === null ? 'Mis rutas' : 'Volver a la ruta' ?></a></header>
    <div class="scene scene-end"><canvas aria-hidden="true"></canvas>
        <div class="cover"><h1><?= e($message[0]) ?></h1></div>
    </div>
    <p class="lead"><?= e($message[1]) ?></p>
<?php if (!$enabled): ?>
    <p class="note"><?= icon('alert') ?><span>El modo Expedición está apagado por ahora, así que no puedes empezar otra. Tu experiencia y tus habilidades se conservan.</span></p>
<?php endif ?>
    <div class="dock">
<?php if ($routeId !== null && !$enabled): ?>
        <a class="btn" data-exit href="<?= e(url('/routes/' . (int) $routeId)) ?>"><?= icon('route') ?>Practicar los escenarios</a>
<?php elseif ($routeId !== null): ?>
        <a class="btn" href="<?= e(url('/routes/' . (int) $routeId)) ?>"><?= icon('retry') ?>Preparar otra expedición</a>
<?php endif ?>
        <a class="btn btn-alt" href="<?= e(url('/skills' . ($routeId === null ? '' : '?desde=ruta-' . (int) $routeId))) ?>"><?= icon('sparkles') ?>Usar mi experiencia<?php if ($ready > 0): ?><span class="count"><?= $ready ?><span class="sr-only"> habilidades por desbloquear</span></span><?php endif ?></a>
    </div>
    <div class="columns">
        <section class="panel" aria-labelledby="botin">
            <h2 id="botin">Experiencia ganada</h2>
            <p class="big"><?= icon('star') ?><?= $xp ?></p>
<?php if ($expedition['xp'] !== []): ?>
            <dl class="tally">
<?php foreach ($expedition['xp'] as $branch => $points): ?>
                <div><dt><?= e($branch === ExpeditionRules::FREE_XP ? 'Experiencia libre' : label($branch)) ?></dt><dd>+<?= (int) $points ?></dd></div>
<?php endforeach ?>
            </dl>
<?php endif ?>
            <p>Llegaste a la parada <?= $expedition['current_stop'] + 1 ?> de <?= count($stops) ?> con <?= $expedition['confidence'] ?> de confianza.</p>
        </section>
<?php if ($lessons !== []): ?>
        <section class="panel" aria-labelledby="practicar">
            <h2 id="practicar">Para tu próximo intento</h2>
            <ul class="lessons">
<?php foreach (array_slice($lessons, 0, 3) as $lesson): ?>
                <li><p class="kicker"><?= e($lesson['case']) ?></p><p><strong>Elegiste:</strong> <?= e($lesson['choice']) ?></p><p><strong>Funcionaba mejor:</strong> <?= e($lesson['better']) ?></p></li>
<?php endforeach ?>
            </ul>
        </section>
<?php endif ?>
    </div>
<?php if ($played !== []): ?>
    <section class="panel" aria-labelledby="recorrido">
        <h2 id="recorrido">Tu recorrido</h2>
        <ol class="log">
<?php foreach ($played as $stop): $option = $stop['options'][$stop['chosen']]; $isCase = $option['type'] === 'case'; ?>
            <li><span><strong><?= e($isCase ? $option['title'] : 'Pausa de reflexión') ?></strong><br><?= $isCase ? percent($stop['result']['percent']) . ' sobre 100 · ' : '' ?>Confianza al salir: <?= (int) $stop['result']['confidence'] ?></span>
<?php if ($isCase): ?>
                <a class="link" data-exit href="<?= e(url('/sessions/' . (int) $stop['session_id'] . '/results')) ?>" aria-label="Ver decisiones: <?= e($option['title']) ?>">Ver decisiones</a>
<?php endif ?>
            </li>
<?php endforeach ?>
        </ol>
    </section>
<?php endif ?>
</div>
