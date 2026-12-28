<?php
/**
 * @var list<array<string, mixed>> $learners
 * @var array<string, string> $filters
 * @var array{page: int, total: int, totalPages: int} $pagination
 */
?>
<div class="stack">
    <div class="page-head"><div><h1><?= icon('graduation', 'h1-icon') ?>Aprendices</h1><p>Actualiza sus datos, su ficha o su contraseña.</p></div></div>
    <search class="card"><form class="filters" method="get" action="<?= e(url('/instructor/aprendices')) ?>">
        <div class="field"><label for="name">Nombre</label><input class="input" id="name" name="name" value="<?= e($filters['name']) ?>"></div>
        <div class="field"><label for="email">Correo</label><input class="input" id="email" name="email" value="<?= e($filters['email']) ?>"></div>
        <div class="field"><label for="ficha">Ficha</label><input class="input" id="ficha" name="ficha" value="<?= e($filters['ficha']) ?>"></div>
        <div class="field"><label for="status">Estado</label><select class="input" id="status" name="status"><?php foreach (['' => 'Todos', 'active' => 'Activos', 'inactive' => 'Inactivos'] as $key => $text): ?><option<?= attrs(['value' => $key, 'selected' => $key === $filters['status']]) ?>><?= $text ?></option><?php endforeach ?></select></div>
        <button class="btn btn-secondary"><?= icon('search') ?>Buscar</button>
    </form></search>
    <section class="card stack table-wrap" aria-label="Resultados">
<?php if ($learners === []): ?>
        <div class="empty"><?= icon('users') ?><p>Nadie coincide con esa búsqueda.</p><a href="<?= e(url('/instructor/aprendices')) ?>">Quitar filtros</a></div>
<?php else: ?>
        <table class="table">
            <caption class="sr-only">Aprendices</caption>
            <thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Ficha</th><th scope="col">Estado</th><th scope="col">Registro</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
<?php foreach ($learners as $learner): $id = (int) $learner['id']; ?>
                <tr>
                    <th scope="row"><?= e($learner['name']) ?></th>
                    <td data-label="Correo"><span class="min-w-0 wrap-anywhere"><?= e($learner['email']) ?></span></td>
                    <td data-label="Ficha"><?= e($learner['ficha'] ?: '—') ?></td>
                    <td data-label="Estado"><span><?= (bool) $learner['active'] ? badge('Activo', 'good') : badge('Inactivo') ?></span></td>
                    <td data-label="Registro"><?= e(format_date($learner['created_at'])) ?></td>
                    <td><div class="actions">
                        <a class="btn btn-quiet" href="<?= e(url("/instructor/aprendices/{$id}/edit")) ?>" aria-label="Editar a <?= e($learner['name']) ?>"><?= icon('pencil') ?>Editar</a>
                        <a class="btn btn-quiet" href="<?= e(url("/instructor/reports/individual/{$id}")) ?>" aria-label="PDF: informe de <?= e($learner['name']) ?>"><?= icon('download') ?>PDF</a>
                    </div></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
        <?= \App\Core\View::partial('partials/pager', ['pagination' => $pagination, 'filters' => array_diff_key($filters, ['role' => '']), 'path' => '/instructor/aprendices']) ?>
<?php endif ?>
    </section>
</div>
