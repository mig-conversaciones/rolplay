<?php
/**
 * @var array<string, mixed> $achievement
 * @var bool $isUnlocked
 */
?>
<div class="mx-auto max-w-xl stack">
    <a class="back" href="<?= e(url('/achievements')) ?>"><?= icon('back') ?>Mis logros</a>
    <section class="card stack">
        <span class="medal<?= $isUnlocked ? '' : ' is-locked' ?>"><?= icon($achievement['icon']) ?></span>
        <div><h1><?= e($achievement['name']) ?></h1><p class="mt-2"><?= e($achievement['description']) ?></p></div>
        <div class="row"><?= badge((int) $achievement['points'] . ' puntos') ?><?= $isUnlocked ? badge('Obtenido', 'good') : badge('Pendiente') ?></div>
    </section>
</div>
