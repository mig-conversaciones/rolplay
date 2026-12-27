<?php
/**
 * @var array{page: int, total: int, totalPages: int} $pagination
 * @var array<string, string> $filters
 * @var string $path
 */
$link = static fn(int $page): string => url($path) . '?' . http_build_query([...array_filter($filters, static fn(string $v): bool => $v !== ''), 'page' => $page]);
?>
<nav class="pager" aria-label="Páginas">
    <span class="hint"><?= $pagination['total'] ?> <?= $pagination['total'] === 1 ? 'resultado' : 'resultados' ?> · Página <?= $pagination['page'] ?> de <?= $pagination['totalPages'] ?></span>
    <span class="row">
<?php if ($pagination['page'] > 1): ?><a class="btn btn-secondary" href="<?= e($link($pagination['page'] - 1)) ?>">Anterior</a><?php endif ?>
<?php if ($pagination['page'] < $pagination['totalPages']): ?><a class="btn btn-secondary" href="<?= e($link($pagination['page'] + 1)) ?>">Siguiente</a><?php endif ?>
    </span>
</nav>
