<?php
/**
 * @var list<array{name: string, size: int, modified: int}> $files
 * @var string $content
 */
?>
<div class="stack">
    <a class="back" href="<?= e(url('/admin/settings')) ?>"><?= icon('back') ?>Ajustes</a>
    <h1><?= icon('file', 'h1-icon') ?>Registros del sistema</h1>
<?php if ($files === []): ?>
    <div class="card empty"><?= icon('check') ?><p>No hay registros. Aquí aparecen los errores del sistema.</p></div>
<?php else: ?>
    <section class="card stack">
        <h2><?= e($files[0]['name']) ?>: últimas líneas</h2>
        <pre class="max-h-[32rem] overflow-auto well rounded-2xl p-4 text-sm" tabindex="0" aria-label="Contenido del registro"><?= e($content) ?></pre>
    </section>
    <section class="card table-wrap"><table class="table">
        <caption>Archivos</caption>
        <thead><tr><th scope="col">Nombre</th><th scope="col" class="num">Tamaño</th><th scope="col">Modificado</th></tr></thead>
        <tbody><?php foreach ($files as $file): ?><tr><th scope="row"><?= e($file['name']) ?></th><td data-label="Tamaño" class="num"><?= e(number_format($file['size'] / 1024, 1, ',', '.')) ?> KB</td><td data-label="Modificado"><?= e(date('d/m/Y H:i', $file['modified'])) ?></td></tr><?php endforeach ?></tbody>
    </table></section>
<?php endif ?>
</div>
