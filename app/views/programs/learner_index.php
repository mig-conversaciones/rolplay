<?php
/** @var list<array<string, mixed>> $programs */
?>
<div class="stack">
    <div class="page-head"><div><h1><?= icon('book', 'h1-icon') ?>Simulaciones de tu programa</h1><p>Tres etapas en las que cada decisión cambia la situación siguiente.</p></div></div>
<?php if ($programs === []): ?>
    <div class="card empty"><?= icon('book') ?><p>Todavía no hay programas listos. Puedes practicar con los escenarios.</p><a class="btn" href="<?= e(url('/scenarios')) ?>">Ver escenarios</a></div>
<?php else: ?>
    <ul class="grid-cards">
<?php foreach ($programs as $program): ?>
        <li class="card flex flex-col gap-3">
            <?= ($program['sector'] ?? '') !== '' ? '<div>' . badge(label($program['sector'])) . '</div>' : '' ?>
            <h2><?= e($program['title']) ?></h2>
            <p class="text-muted">Practicas: <?= e(implode(', ', array_map(label(...), $program['sample_skills']))) ?></p>
            <div class="mt-auto"><?= action_button('/learner/programs/' . (int) $program['id'] . '/start-dynamic', 'Empezar simulación', 'play', '', '', about: $program['title']) ?></div>
        </li>
<?php endforeach ?>
    </ul>
<?php endif ?>
</div>
