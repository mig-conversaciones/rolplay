<?php
/**
 * @var array<string, string> $avatar
 * @var array<string, string> $locked
 * @var bool $isNew
 * @var array{from: string, path: string} $back
 */
use App\Services\AvatarCatalog;

?>
<div class="screen" data-screen="avatar">
    <header class="bar">
        <a class="tool"<?= $back['from'] === '' ? ' data-exit' : '' ?> href="<?= e(url($back['path'])) ?>"><?= icon('back') ?><span class="bar-text">Volver</span></a>
        <h1 class="bar-title"><?= $isNew ? 'Crea tu personaje' : 'Mi personaje' ?></h1>
    </header>
    <form method="post" action="<?= e(url('/avatar')) ?>" class="wardrobe">
        <?= csrf_field() ?><input type="hidden" name="desde" value="<?= e($back['from']) ?>">
        <div class="mirror">
            <div class="scene scene-avatar"><canvas aria-hidden="true"></canvas></div>
            <div class="row"><button type="button" class="btn btn-alt" id="azar" hidden><?= icon('retry') ?>Al azar</button><button class="btn"><?= icon('check') ?>Guardar</button></div>
        </div>
        <div class="racks">
<?php foreach (AvatarCatalog::PARTS as $part => $choices): ?>
            <fieldset class="rack is-<?= in_array($part, ['skin', 'hairColor', 'color'], true) ? 'color' : 'text' ?>">
                <legend><?= e(AvatarCatalog::LABELS[$part]) ?></legend>
<?php foreach ($choices as $key => $name): $closed = $locked[$key] ?? null; ?>
                <label<?= $closed === null ? '' : ' class="is-closed"' ?>>
                    <input type="radio" name="<?= e($part) ?>" value="<?= e($key) ?>"<?= attrs(['checked' => $avatar[$part] === $key, 'disabled' => $closed !== null]) ?>>
                    <span class="chip"<?= in_array($part, ['skin', 'hairColor', 'color'], true) ? ' data-swatch="' . e("{$part}.{$key}") . '"' : '' ?>><?= $closed === null ? '' : icon('lock') ?><span><?= e($name) ?></span></span>
<?php if ($closed !== null): ?>
                    <span class="chip-how"><?= e($closed) ?></span>
<?php endif ?>
                </label>
<?php endforeach ?>
            </fieldset>
<?php endforeach ?>
        </div>
    </form>
</div>
