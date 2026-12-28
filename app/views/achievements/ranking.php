<?php
/**
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $ranking
 * @var string $type
 * @var string $skill
 * @var list<string> $skills
 * @var ?int $position
 */
$unit = $type === 'general' ? 'Puntos' : 'Promedio sobre 100';
?>
<div class="mx-auto max-w-4xl stack">
    <div class="page-head"><div><h1><?= icon('medal', 'h1-icon') ?>Ranking</h1><p><?= $position === null ? 'Termina una simulación para aparecer aquí.' : "Estás en el puesto {$position}." ?></p></div></div>
    <div class="card stack">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <nav aria-label="Tipo de ranking"><ul class="flex flex-wrap gap-1">
                <li><a class="nav-link"<?= attrs(['href' => url('/achievements/ranking'), 'aria-current' => $type === 'general' ? 'page' : null]) ?>>General</a></li>
                <li><a class="nav-link"<?= attrs(['href' => url('/achievements/ranking') . '?type=dynamic', 'aria-current' => $type === 'dynamic' ? 'page' : null]) ?>>Simulaciones de programa</a></li>
            </ul></nav>
            <form class="filters" method="get" action="<?= e(url('/achievements/ranking')) ?>">
                <div class="field"><label for="skill">Por competencia</label><select class="input" id="skill" name="skill" required><option value="">Elige una</option><?php foreach ($skills as $name): ?><option<?= attrs(['value' => $name, 'selected' => $name === $skill]) ?>><?= e(label($name)) ?></option><?php endforeach ?></select></div>
                <button class="btn btn-secondary">Ver</button>
            </form>
        </div>
<?php if ($ranking === []): ?>
        <div class="empty"><?= icon('chart') ?><p>Aún no hay resultados para mostrar.</p></div>
<?php else: ?>
        <div class="table-wrap"><table class="table">
            <caption class="sr-only">Ranking de aprendices</caption>
            <thead><tr><th scope="col">Puesto</th><th scope="col">Aprendiz</th><th scope="col">Ficha</th><th scope="col" class="num"><?= $unit ?></th><th scope="col" class="num">Simulaciones</th><th scope="col" class="num">Logros</th></tr></thead>
            <tbody>
<?php foreach ($ranking as $index => $row): $mine = (int) $row['id'] === $user['id']; ?>
                <tr<?= $mine ? ' class="bg-brand-soft"' : '' ?>>
                    <td data-label="Puesto"><?= $index + 1 ?></td>
                    <th scope="row"><?= e($row['name']) ?><?= $mine ? ' ' . badge('Tú', 'good') : '' ?></th>
                    <td data-label="Ficha"><?= e($row['ficha'] ?: '—') ?></td>
                    <td data-label="<?= $unit ?>" class="num"><?= percent($row['value']) ?></td>
                    <td data-label="Simulaciones" class="num"><?= (int) $row['completed_sessions'] ?></td>
                    <td data-label="Logros" class="num"><?= (int) $row['achievements_unlocked'] ?></td>
                </tr>
<?php endforeach ?>
            </tbody>
        </table></div>
<?php endif ?>
    </div>
</div>
