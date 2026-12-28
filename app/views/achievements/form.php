<?php
/**
 * @var ?int $achievementId
 * @var array<string, mixed> $old
 * @var array<string, list<string>> $errors
 */
use App\Models\Achievement;

$iconNames = ['trophy' => 'Trofeo', 'star' => 'Estrella', 'medal' => 'Medalla', 'flag' => 'Bandera', 'flame' => 'Llama', 'compass' => 'Brújula', 'clock' => 'Reloj', 'sun' => 'Sol', 'moon' => 'Luna', 'users' => 'Equipo', 'message' => 'Mensaje', 'bulb' => 'Bombillo', 'laptop' => 'Computador', 'store' => 'Tienda', 'heart' => 'Salud', 'factory' => 'Fábrica', 'leaf' => 'Hoja', 'check' => 'Visto bueno', 'graduation' => 'Birrete', 'award' => 'Insignia'];
$currentIcon = $old['icon'] ?? 'trophy';
?>
<div class="mx-auto max-w-3xl stack">
    <a class="back" href="<?= e(url('/achievements/manage')) ?>"><?= icon('back') ?>Gestionar logros</a>
    <h1><?= icon('trophy', 'h1-icon') ?><?= $achievementId === null ? 'Crear logro' : 'Editar logro' ?></h1>
    <form class="card form" method="post" action="<?= e(url('/achievements' . ($achievementId === null ? '' : "/{$achievementId}"))) ?>" data-once>
        <?= csrf_field() ?>
        <?= field('name', 'Nombre', ['value' => $old['name'] ?? '', 'errors' => $errors, 'attrs' => ['required' => true, 'minlength' => 3, 'maxlength' => 100]]) ?>
        <?= field('description', 'Descripción', ['value' => $old['description'] ?? '', 'errors' => $errors, 'hint' => 'Explica qué hay que hacer para obtenerlo.', 'attrs' => ['required' => true, 'minlength' => 10, 'maxlength' => 255]]) ?>
        <div class="form-grid">
            <?= field('requirement_type', 'Requisito', ['type' => 'select', 'value' => $old['requirement_type'] ?? '', 'errors' => $errors, 'choices' => ['' => 'Elige uno', ...Achievement::REQUIREMENTS], 'attrs' => ['required' => true]]) ?>
            <?= field('requirement_value', 'Meta', ['type' => 'number', 'value' => $old['requirement_value'] ?? 1, 'errors' => $errors, 'attrs' => ['required' => true, 'min' => 1, 'max' => 100000]]) ?>
            <?= field('category', 'Categoría', ['type' => 'select', 'value' => $old['category'] ?? 'progreso', 'errors' => $errors, 'choices' => array_combine(Achievement::CATEGORIES, array_map(label(...), Achievement::CATEGORIES)), 'attrs' => ['required' => true]]) ?>
            <?= field('points', 'Puntos', ['type' => 'number', 'value' => $old['points'] ?? 10, 'errors' => $errors, 'attrs' => ['required' => true, 'min' => 0, 'max' => 10000]]) ?>
        </div>
        <fieldset>
            <legend>Icono</legend>
            <div class="mt-2 grid grid-cols-[repeat(auto-fill,minmax(9rem,1fr))] gap-x-3">
<?php foreach (Achievement::ICONS as $name): ?>
                <label class="check items-center"><input type="radio" name="icon" value="<?= e($name) ?>" required<?= $name === $currentIcon ? ' checked' : '' ?>><?= icon($name, 'text-brand') ?><span><?= e($iconNames[$name] ?? $name) ?></span></label>
<?php endforeach ?>
            </div>
<?php if (isset($errors['icon'])): ?><p class="error"><?= e(implode(' ', $errors['icon'])) ?></p><?php endif ?>
        </fieldset>
        <label class="check"><input type="checkbox" name="is_active" value="1"<?= ($old['is_active'] ?? true) ? ' checked' : '' ?>><span>Activo: los aprendices pueden obtenerlo</span></label>
        <div class="row"><button class="btn">Guardar logro</button><a class="btn btn-secondary" href="<?= e(url('/achievements/manage')) ?>">Cancelar</a></div>
    </form>
</div>
