<?php
/**
 * @var array<string, mixed> $scenario
 * @var bool $done
 */
?>
<li class="card flex flex-col gap-3" data-area="<?= e(label($scenario['area'])) ?>">
    <div class="row">
        <?= badge(label($scenario['area'])) ?>
        <?= badge(label($scenario['difficulty'])) ?>
        <?= $done ? badge('Completado', 'good') : '' ?>
    </div>
    <h2><?= e($scenario['title']) ?></h2>
    <p class="line-clamp-4 text-muted"><?= e($scenario['description']) ?></p>
    <div class="row mt-auto justify-between">
        <span class="hint inline-flex items-center gap-1"><?= icon('clock') ?><?= (int) ($scenario['estimated_duration'] ?: 15) ?> min</span>
        <a class="btn" href="<?= e(url('/scenarios/' . (int) $scenario['id'])) ?>" aria-label="<?= $done ? 'Repetir' : 'Empezar' ?>: <?= e($scenario['title']) ?>"><?= $done ? 'Repetir' : 'Empezar' ?></a>
    </div>
</li>
