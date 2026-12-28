<?php
/**
 * @var array<string, mixed> $old
 * @var array<string, list<string>> $errors
 * @var ?array{type: string, program: array<string, mixed>} $duplicate
 * @var array<string, mixed> $puter
 */
?>
<div class="mx-auto max-w-3xl stack">
    <a class="back" href="<?= e(url('/instructor/programs')) ?>"><?= icon('back') ?>Programas</a>
    <div class="page-head"><div><h1><?= icon('book', 'h1-icon') ?>Cargar programa</h1><p>Escribe los datos o complétalos a partir del PDF del programa.</p></div></div>
    <form class="card form" method="post" enctype="multipart/form-data" action="<?= e(url('/instructor/programs')) ?>" id="programa" data-once>
        <?= csrf_field() ?>
        <input type="hidden" name="analysis_json" id="analysis-json" value="<?= e($old['analysis_json'] ?? '') ?>">
        <?= field('program_pdf', 'PDF del programa', ['type' => 'file', 'errors' => $errors, 'hint' => 'Máximo 20 MB.', 'attrs' => ['accept' => 'application/pdf,.pdf']]) ?>
<?php if ($puter['enabled']): ?>
        <div>
            <button type="button" class="btn btn-secondary" id="analizar"><?= icon('sparkles') ?>Completar con IA desde el PDF</button>
            <p class="hint mt-2">Lee el PDF en tu navegador y usa Puter para proponer los datos. Revísalos antes de guardar.</p>
        </div>
<?php endif ?>
        <div id="estado" aria-live="polite"></div>
        <?= field('title', 'Nombre del programa', ['value' => $old['title'] ?? '', 'errors' => $errors, 'attrs' => ['required' => true, 'minlength' => 4, 'maxlength' => 255]]) ?>
<?php if ($duplicate !== null && $duplicate['type'] === 'title'): ?>
        <label class="check"><input type="checkbox" name="confirm_duplicate_title" value="1"><span>Crear otro programa con el mismo nombre</span></label>
<?php endif ?>
<?php if ($duplicate !== null): ?>
        <p><a href="<?= e(url('/instructor/programs/' . (int) $duplicate['program']['id'])) ?>">Abrir el programa que ya existe</a></p>
<?php endif ?>
        <?= field('codigo_programa', 'Código', ['value' => $old['codigo_programa'] ?? '', 'errors' => $errors, 'attrs' => ['maxlength' => 50]]) ?>
        <?= field('competencias', 'Competencias', ['type' => 'textarea', 'value' => $old['competencias'] ?? '', 'errors' => $errors, 'hint' => 'Una por línea.', 'attrs' => ['required' => true, 'minlength' => 20, 'maxlength' => 20000, 'rows' => 7]]) ?>
        <?= field('perfil_egreso', 'Perfil de egreso', ['type' => 'textarea', 'value' => $old['perfil_egreso'] ?? '', 'errors' => $errors, 'attrs' => ['required' => true, 'minlength' => 20, 'maxlength' => 20000, 'rows' => 5]]) ?>
        <div class="row"><button class="btn">Guardar programa</button><a class="btn btn-secondary" href="<?= e(url('/instructor/programs')) ?>">Cancelar</a></div>
    </form>
</div>
<?php if ($puter['enabled']): ?>
<?= \App\Core\View::partial('partials/puter_notice') ?>
<script type="application/json" id="datos"><?= json_for_script(['puter' => $puter]) ?></script>
<script type="module" src="<?= e(asset('js/program-create.js')) ?>"></script>
<?php endif ?>
