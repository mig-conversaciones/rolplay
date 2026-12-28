<?php
/** @var list<array<string, mixed>> $scenarios */
?>
<div class="stack">
    <div class="page-head"><div><h1><?= icon('clipboard', 'h1-icon') ?>Escenarios</h1><p>Oculta los que no quieras mostrar a los aprendices. Para crear uno, abre un programa.</p></div></div>
    <section class="card table-wrap" aria-label="Escenarios">
        <table class="table">
            <caption class="sr-only">Escenarios</caption>
            <thead><tr><th scope="col">Escenario</th><th scope="col">Área</th><th scope="col">Dificultad</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
<?php foreach ($scenarios as $scenario): $id = (int) $scenario['id']; $active = (bool) $scenario['is_active']; ?>
                <tr>
                    <th scope="row"><?= $active ? '<a href="' . e(url("/scenarios/{$id}")) . '">' . e($scenario['title']) . '</a>' : e($scenario['title']) ?></th>
                    <td data-label="Área"><?= e(label($scenario['area'])) ?></td>
                    <td data-label="Dificultad"><?= e(label($scenario['difficulty'])) ?></td>
                    <td data-label="Estado"><span><?= $active ? badge('Activo', 'good') : badge('Oculto') ?></span></td>
                    <td><div class="actions">
                        <?= action_button("/admin/scenarios/{$id}/toggle", $active ? 'Ocultar' : 'Mostrar', $active ? 'eye-off' : 'eye', about: $scenario['title']) ?>
                        <?= action_button("/scenarios/{$id}/delete", 'Eliminar', 'trash', 'Se eliminará «' . $scenario['title'] . '» y dejará de aparecer en las rutas. No se puede deshacer.', 'btn-quiet btn-danger', about: $scenario['title']) ?>
                    </div></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
    </section>
</div>
