<?php
/**
 * @var array<string, mixed> $route
 * @var int $scenarioCount
 * @var ?int $activeId
 * @var list<array<string, mixed>> $finished
 * @var bool $hasAvatar
 * @var int $ready
 */
use App\Services\ExpeditionRules;

$id = (int) $route['id'];
$possible = $activeId !== null || $scenarioCount >= ExpeditionRules::MIN_SCENARIOS;
?>
<div class="screen" data-screen="cover">
    <header class="bar"><a class="tool" data-exit href="<?= e(url('/routes')) ?>"><?= icon('back') ?>Mis rutas</a></header>
    <div class="scene scene-cover"><canvas aria-hidden="true"></canvas>
        <div class="cover"><p class="kicker">Modo expedición</p><h1><?= e($route['name']) ?></h1></div>
    </div>
    <div class="dock">
<?php if ($possible): ?>
<?php if (!$hasAvatar && $activeId === null): ?>
        <a class="btn" href="<?= e(url("/avatar?desde=ruta-{$id}")) ?>"><?= icon('user') ?>Crear mi personaje</a>
        <?= action_button("/routes/{$id}/expeditions", 'Jugar con este', 'play', '', 'btn-alt') ?>
<?php else: ?>
        <?= action_button("/routes/{$id}/expeditions", $activeId === null ? 'Empezar expedición' : 'Continuar expedición', 'play', '', '') ?>
        <a class="btn btn-alt" href="<?= e(url("/avatar?desde=ruta-{$id}")) ?>"><?= icon('user') ?>Mi personaje</a>
<?php endif ?>
<?php else: ?>
        <p class="note"><?= icon('alert') ?><span>Esta ruta aún no tiene casos suficientes para una expedición. Avísale a tu instructor.</span></p>
<?php endif ?>
        <a class="btn btn-alt" href="<?= e(url("/skills?desde=ruta-{$id}")) ?>"><?= icon('sparkles') ?>Habilidades<?php if ($ready > 0): ?><span class="count"><?= $ready ?><span class="sr-only"> por desbloquear</span></span><?php endif ?></a>
        <button type="button" class="btn btn-alt" data-open-dialog="ayuda"><?= icon('bulb') ?>Cómo se juega</button>
    </div>
<?php if (trim((string) $route['description']) !== ''): ?>
    <p class="lead"><?= e($route['description']) ?></p>
<?php endif ?>
<?php if ($finished !== []): ?>
    <section class="panel" aria-labelledby="anteriores">
        <h2 id="anteriores">Tus expediciones</h2>
        <ul class="log">
<?php foreach ($finished as $past): $xp = array_sum($past['xp']); ?>
            <li>
                <span class="tag is-<?= e($past['status']) ?>"><?= icon($past['status'] === 'won' ? 'trophy' : 'flag') ?><?= e(label($past['status'])) ?></span>
                <span><?= e(format_date($past['started_at'])) ?> · Parada <?= $past['current_stop'] + 1 ?> de <?= count($past['map']['stops']) ?> · <?= $xp ?> de experiencia</span>
                <a class="link" href="<?= e(url('/expeditions/' . $past['id'])) ?>" aria-label="Ver resumen: expedición del <?= e(format_date($past['started_at'], true)) ?>">Ver resumen</a>
            </li>
<?php endforeach ?>
        </ul>
    </section>
<?php endif ?>
    <dialog class="pop" id="ayuda" aria-labelledby="ayuda-titulo">
        <h2 id="ayuda-titulo">Cómo se juega</h2>
        <ul class="rules">
            <li><?= icon('route') ?><span>Recorres <strong>cinco paradas</strong>, cada vez más difíciles. En cada una eliges tu camino y el mapa cambia en cada intento.</span></li>
            <li><?= icon('shield') ?><span>Empiezas con <strong>100 de confianza</strong>. Una decisión acertada la sube; una equivocada la baja bastante.</span></li>
            <li><?= icon('trophy') ?><span>Ganas si llegas al <strong>caso final</strong> y sacas al menos <?= ExpeditionRules::FINAL_MIN ?> sobre 100 en él.</span></li>
            <li><?= icon('star') ?><span>Si se agota, la expedición termina, pero <strong>conservas la experiencia</strong>. Úsala en tu árbol de habilidades.</span></li>
            <li><?= icon('clock') ?><span>No hay límite de tiempo. Puedes salir y continuar otro día.</span></li>
        </ul>
        <form method="dialog" class="row"><button class="btn" autofocus>Entendido</button></form>
    </dialog>
</div>
