<?php
/**
 * @var list<array<string, mixed>> $achievements
 * @var array<string, mixed> $stats
 */
?>
<div class="stack">
    <div class="page-head">
        <div><h1><?= icon('trophy', 'h1-icon') ?>Gestionar logros</h1><p>Reconoce el avance de los aprendices con metas claras.</p></div>
        <a class="btn" href="<?= e(url('/achievements/create')) ?>"><?= icon('plus') ?>Crear logro</a>
    </div>
    <dl class="grid-stats">
        <div class="stat"><dt>Logros activos</dt><dd><?= (int) ($stats['total_achievements'] ?? 0) ?></dd></div>
        <div class="stat"><dt>Puntos posibles</dt><dd><?= (int) ($stats['total_possible_points'] ?? 0) ?></dd></div>
        <div class="stat"><dt>Personas con logros</dt><dd><?= (int) ($stats['users_with_achievements'] ?? 0) ?></dd></div>
        <div class="stat"><dt>Veces obtenidos</dt><dd><?= (int) ($stats['total_unlocks'] ?? 0) ?></dd></div>
    </dl>
    <div class="card table-wrap">
        <table class="table">
            <caption class="sr-only">Logros</caption>
            <thead><tr><th scope="col">Logro</th><th scope="col">Requisito</th><th scope="col" class="num">Puntos</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
            <tbody>
<?php foreach ($achievements as $achievement): $id = (int) $achievement['id']; $active = (bool) $achievement['is_active']; ?>
                <tr>
                    <th scope="row"><span class="flex items-center gap-2"><?= icon($achievement['icon'], 'text-brand') ?><?= e($achievement['name']) ?></span></th>
                    <td data-label="Requisito"><span><?= e(\App\Models\Achievement::REQUIREMENTS[$achievement['requirement_type']] ?? 'Requisito retirado') ?>: <?= (int) $achievement['requirement_value'] ?></span></td>
                    <td data-label="Puntos" class="num"><?= (int) $achievement['points'] ?></td>
                    <td data-label="Estado"><span><?= $active ? badge('Activo', 'good') : badge('Inactivo') ?></span></td>
                    <td><div class="actions">
                        <a class="btn btn-quiet" href="<?= e(url("/achievements/{$id}/edit")) ?>" aria-label="Editar: <?= e($achievement['name']) ?>"><?= icon('pencil') ?>Editar</a>
                        <?= $active ? action_button("/achievements/{$id}/delete", 'Desactivar', 'close', 'Nadie más podrá obtener «' . $achievement['name'] . '». Quien ya lo tiene lo conserva.', 'btn-quiet btn-danger', about: $achievement['name']) : '' ?>
                    </div></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
