<?php
/** @var list<array<string, mixed>> $programs */
$tones = ['completed' => 'good', 'error' => 'bad'];
$states = ['pending' => 'Sin analizar', 'analyzing' => 'Analizando', 'completed' => 'Analizado', 'error' => 'Con error'];
?>
<div class="stack">
    <div class="page-head">
        <div><h1><?= icon('book', 'h1-icon') ?>Programas de formación</h1><p>Crea simulaciones a partir de las competencias de cada programa.</p></div>
        <a class="btn" href="<?= e(url('/instructor/programs/create')) ?>"><?= icon('plus') ?>Cargar programa</a>
    </div>
<?php if ($programs === []): ?>
    <div class="card empty"><?= icon('book') ?><p>Aún no hay programas. Carga el primero con su PDF o escribiendo sus datos.</p></div>
<?php else: ?>
    <ul class="grid-cards">
<?php foreach ($programs as $program): ?>
        <li class="card flex flex-col gap-3">
            <div class="row"><?= badge($states[$program['status']] ?? label($program['status']), $tones[$program['status']] ?? 'warn') ?><?= ($program['sector'] ?? '') !== '' ? badge(label($program['sector'])) : '' ?></div>
            <h2><?= e($program['title']) ?></h2>
            <p class="hint"><?= ($program['codigo_programa'] ?? '') !== '' ? 'Código ' . e($program['codigo_programa']) . ' · ' : '' ?>Cargado por <?= e($program['instructor_name'] ?? 'una cuenta eliminada') ?> el <?= e(format_date($program['created_at'])) ?></p>
            <a class="btn btn-secondary mt-auto" href="<?= e(url('/instructor/programs/' . (int) $program['id'])) ?>" aria-label="Abrir programa: <?= e($program['title']) ?>">Abrir</a>
        </li>
<?php endforeach ?>
    </ul>
<?php endif ?>
</div>
