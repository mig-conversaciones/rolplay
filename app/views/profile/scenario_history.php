<?php
/**
 * @var int $scenarioId
 * @var array<string, mixed> $scenario
 * @var list<array<string, mixed>> $attempts
 */
?>
<div class="mx-auto max-w-4xl stack">
    <a class="back" href="<?= e(url('/profile')) ?>"><?= icon('back') ?>Mi perfil</a>
    <div class="page-head">
        <div><h1><?= e($scenario['scenario_title']) ?></h1><p>Todos tus intentos en este escenario.</p></div>
        <a class="btn" href="<?= e(url("/scenarios/{$scenarioId}")) ?>"><?= icon('play') ?>Jugar</a>
    </div>
    <div class="card table-wrap">
        <table class="table">
            <caption class="sr-only">Intentos</caption>
            <thead><tr><th scope="col">Fecha</th><th scope="col">Estado</th><th scope="col" class="num">Resultado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
<?php foreach ($attempts as $attempt): $done = $attempt['status'] === 'completed'; ?>
                <tr>
                    <th scope="row"><?= e(format_date($attempt['started_at'], true)) ?></th>
                    <td data-label="Estado"><?= badge(label($attempt['status']), $done ? 'good' : '') ?></td>
                    <td data-label="Resultado" class="num"><?= percent($attempt['score_percent']) ?></td>
                    <td><div class="actions">
<?php if ($done): ?>
                        <a class="btn btn-quiet" href="<?= e(url('/sessions/' . (int) $attempt['id'] . '/results')) ?>" aria-label="Ver resultado: intento del <?= e(format_date($attempt['started_at'], true)) ?>">Ver resultado</a>
<?php endif ?>
                        <?= action_button('/sessions/' . (int) $attempt['id'] . '/delete', 'Eliminar', 'trash', 'Se eliminará el intento del ' . format_date($attempt['started_at'], true) . '. No se puede deshacer.', 'btn-quiet btn-danger', ['return_to' => 'history'], 'intento del ' . format_date($attempt['started_at'], true)) ?>
                    </div></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
