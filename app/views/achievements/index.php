<?php
/**
 * @var array<string, list<array<string, mixed>>> $achievements
 * @var int $total
 * @var int $unlocked
 */
?>
<div class="stack">
    <div class="page-head">
        <div><h1><?= icon('trophy', 'h1-icon') ?>Mis logros</h1><p>Se desbloquean al terminar simulaciones.</p></div>
        <div class="skill w-full max-w-xs"><span>Desbloqueados</span><span><?= $unlocked ?> de <?= $total ?></span><progress class="meter" max="<?= max(1, $total) ?>" value="<?= $unlocked ?>" aria-label="Logros desbloqueados"></progress></div>
    </div>
<?php foreach ($achievements as $category => $items): ?>
    <section class="card" aria-labelledby="cat-<?= e($category) ?>">
        <h2 id="cat-<?= e($category) ?>"><?= e(label($category)) ?></h2>
        <ul class="mt-5 grid gap-x-8 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
<?php foreach ($items as $achievement): $open = (bool) $achievement['is_unlocked']; ?>
            <li class="flex gap-3">
                <span class="medal<?= $open ? '' : ' is-locked' ?>"><?= icon($open ? $achievement['icon'] : 'lock') ?></span>
                <div class="min-w-0">
                    <h3><?= e($achievement['name']) ?></h3>
                    <p><?= e($achievement['description']) ?></p>
                    <p class="hint"><?= (int) $achievement['points'] ?> puntos · <?= $open ? 'Obtenido el ' . e(format_date($achievement['unlocked_at'])) : 'Pendiente' ?></p>
                </div>
            </li>
<?php endforeach ?>
        </ul>
    </section>
<?php endforeach ?>
<?php if ($achievements === []): ?>
    <div class="card empty"><?= icon('trophy') ?><p>Todavía no hay logros configurados.</p></div>
<?php endif ?>
</div>
