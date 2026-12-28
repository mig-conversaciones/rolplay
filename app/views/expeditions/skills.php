<?php
/**
 * @var array{free: int, owned: list<string>, branches: list<array<string, mixed>>} $tree
 * @var string $unlocked
 * @var array{from: string, path: string} $back
 */
$states = ['owned' => 'Desbloqueada', 'ready' => 'Lista para desbloquear', 'short' => 'Falta experiencia', 'locked' => 'Bloqueada'];
$total = count($tree['branches']) * 3;
?>
<div class="screen" data-screen="tree">
    <header class="bar">
        <a class="tool"<?= $back['from'] === '' ? ' data-exit' : '' ?> href="<?= e(url($back['path'])) ?>"><?= icon('back') ?><span class="bar-text">Volver</span></a>
        <h1 class="bar-title">Árbol de habilidades</h1>
    </header>
    <p class="lead">Ganas experiencia en la rama de cada competencia que practicas. Las habilidades te ayudan a jugar; tu nota no cambia. Las nuevas funcionan desde tu próxima expedición.</p>
    <p class="wallet"><span><strong><?= count($tree['owned']) ?></strong> de <?= $total ?> habilidades</span><span><?= icon('star') ?><strong><?= $tree['free'] ?></strong> de experiencia libre, ya sumada a todas las ramas</span></p>
    <div class="tree"><canvas aria-hidden="true"></canvas>
<?php foreach ($tree['branches'] as $branch): ?>
        <section class="branch is-<?= e($branch['key']) ?>" aria-labelledby="rama-<?= e($branch['key']) ?>">
            <h2 id="rama-<?= e($branch['key']) ?>"><?= e($branch['label']) ?></h2>
            <p class="branch-xp"><?= icon('star') ?><strong><?= $branch['available'] ?></strong><span class="sr-only"> de experiencia disponible</span></p>
            <ol>
<?php foreach ($branch['perks'] as $perk): ?>
                <li><button type="button" class="node is-<?= e($perk['state']) ?>" data-perk="<?= e($perk['key']) ?>" data-open-dialog="habilidad-<?= e($perk['key']) ?>">
                    <span class="node-art"><canvas data-icon="<?= e($perk['key']) ?>" aria-hidden="true"></canvas><?= $perk['state'] === 'locked' ? icon('lock') : '' ?></span>
                    <span class="node-name"><?= e($perk['name']) ?></span><span class="sr-only">. <?= e($states[$perk['state']]) ?></span>
                </button></li>
<?php endforeach ?>
            </ol>
        </section>
<?php endforeach ?>
    </div>
<?php foreach ($tree['branches'] as $branch): foreach ($branch['perks'] as $i => $perk): $key = $perk['key']; ?>
    <dialog class="pop pop-perk is-<?= e($perk['state']) ?>" id="habilidad-<?= e($key) ?>" aria-labelledby="habilidad-<?= e($key) ?>-titulo">
        <canvas class="pop-art" data-icon="<?= e($key) ?>" aria-hidden="true"></canvas>
        <p class="kicker"><?= e($branch['label']) ?> · Nivel <?= $perk['level'] ?></p>
        <h2 id="habilidad-<?= e($key) ?>-titulo"><?= e($perk['name']) ?></h2>
        <p><?= e($perk['effect']) ?></p>
<?php if ($perk['state'] === 'owned'): ?>
        <p class="price is-owned"><?= icon('check') ?>Ya es tuya</p>
<?php else: ?>
        <p class="price"><?= icon('star') ?><span>Cuesta <strong><?= $perk['cost'] ?></strong> · tienes <strong><?= $branch['available'] ?></strong></span></p>
<?php if ($perk['state'] === 'locked'): ?>
        <p>Primero desbloquea «<?= e($branch['perks'][$i - 1]['name']) ?>».</p>
<?php elseif ($perk['state'] === 'short'): ?>
        <p>Te faltan <?= $perk['cost'] - $branch['available'] ?>. Practica casos de <?= e(mb_strtolower($branch['label'])) ?>.</p>
<?php endif ?>
<?php endif ?>
        <div class="row">
<?php if ($perk['state'] === 'ready'): ?>
            <?= action_button('/skills', 'Desbloquear', 'sparkles', '', '', ['perk' => $key, 'desde' => $back['from']], $perk['name']) ?>
<?php endif ?>
            <button type="button" class="btn btn-alt" data-close-dialog>Cerrar</button>
        </div>
    </dialog>
<?php endforeach; endforeach ?>
    <script type="application/json" id="datos"><?= json_for_script(['unlocked' => $unlocked]) ?></script>
</div>
