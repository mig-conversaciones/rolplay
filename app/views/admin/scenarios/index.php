<?php
/** @var list<array<string, mixed>> $scenarios */
?>
<div class="stack">
    <div class="page-head"><div><h1><?= icon('clipboard', 'h1-icon') ?>Escenarios</h1><p>Abre uno para leerlo completo, corregirlo o aprobarlo. Los borradores no se muestran a los aprendices. Para crear uno, abre un programa.</p></div></div>
    <section class="card table-wrap" aria-label="Escenarios">
        <table class="table">
            <caption class="sr-only">Escenarios</caption>
            <thead><tr><th scope="col">Escenario</th><th scope="col">Área</th><th scope="col">Dificultad</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
<?php foreach ($scenarios as $scenario): $id = (int) $scenario['id']; $active = (bool) $scenario['is_active']; $draft = !$active && $scenario['approved_at'] === null; ?>
                <tr>
                    <th scope="row"><a href="<?= e(url("/scenarios/{$id}/review")) ?>"><?= e($scenario['title']) ?></a></th>
                    <td data-label="Área"><?= e(label($scenario['area'])) ?></td>
                    <td data-label="Dificultad"><?= e(label($scenario['difficulty'])) ?></td>
                    <td data-label="Estado"><span><?= badge(...\App\Services\ScenarioReviewService::status($scenario)) ?></span></td>
                    <td><div class="actions">
<?php if ($draft): ?>
                        <a class="btn btn-quiet" href="<?= e(url("/scenarios/{$id}/review")) ?>" aria-label="Revisar: <?= e($scenario['title']) ?>"><?= icon('search') ?>Revisar</a>
<?php else: ?>
                        <?= action_button("/admin/scenarios/{$id}/toggle", $active ? 'Ocultar' : 'Mostrar', $active ? 'eye-off' : 'eye', about: $scenario['title']) ?>
<?php endif ?>
                        <?= action_button("/scenarios/{$id}/delete", 'Eliminar', 'trash', 'Se eliminará «' . $scenario['title'] . '» y dejará de aparecer en las rutas. No se puede deshacer.', 'btn-quiet btn-danger', about: $scenario['title']) ?>
                    </div></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
    </section>
</div>
