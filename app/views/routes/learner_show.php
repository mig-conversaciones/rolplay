<?php
/**
 * @var array<string, mixed> $route
 * @var list<array<string, mixed>> $scenarios
 * @var list<int> $completedIds
 */
?>
<div class="mx-auto max-w-3xl stack">
    <a class="back" href="<?= e(url('/routes')) ?>"><?= icon('back') ?>Mis rutas</a>
    <div class="page-head"><div><h1><?= icon('route', 'h1-icon') ?><?= e($route['name']) ?></h1><p><?= e($route['description']) ?></p></div></div>
    <section class="card" aria-label="Escenarios de la ruta">
        <ol class="trail">
<?php foreach ($scenarios as $scenario): $done = in_array((int) $scenario['id'], $completedIds, true); ?>
            <li>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0 flex-1 basis-56"><h2 class="text-lg"><?= e($scenario['title']) ?></h2><p class="hint"><?= e(label($scenario['area'])) ?> · <?= e(label($scenario['difficulty'])) ?></p></div>
                    <?= $done ? badge('Completado', 'good') : '' ?>
                    <a class="btn<?= $done ? ' btn-secondary' : '' ?>" href="<?= e(url('/scenarios/' . (int) $scenario['id'])) ?>" aria-label="<?= $done ? 'Repetir' : 'Empezar' ?>: <?= e($scenario['title']) ?>"><?= $done ? 'Repetir' : 'Empezar' ?></a>
                </div>
            </li>
<?php endforeach ?>
        </ol>
    </section>
</div>
