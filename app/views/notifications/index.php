<?php
/**
 * @var list<array<string, mixed>> $notifications
 * @var bool $showAll
 */
$hasUnread = array_any($notifications, static fn(array $n): bool => !(bool) $n['is_read']);
?>
<div class="mx-auto max-w-3xl stack">
    <div class="page-head">
        <h1><?= icon('bell', 'h1-icon') ?>Notificaciones</h1>
<?php if ($hasUnread): ?>
        <?= action_button('/notifications/read-all', 'Marcar todas como leídas', 'check', '', 'btn-secondary') ?>
<?php endif ?>
    </div>
    <nav aria-label="Filtro"><ul class="flex gap-1">
        <li><a class="nav-link"<?= attrs(['href' => url('/notifications'), 'aria-current' => $showAll ? null : 'page']) ?>>Sin leer</a></li>
        <li><a class="nav-link"<?= attrs(['href' => url('/notifications') . '?all=1', 'aria-current' => $showAll ? 'page' : null]) ?>>Todas</a></li>
    </ul></nav>
<?php if ($notifications === []): ?>
    <div class="card empty"><?= icon('bell') ?><p><?= $showAll ? 'Aún no tienes notificaciones.' : 'Estás al día.' ?></p></div>
<?php else: ?>
    <ul class="card plain-list">
<?php foreach ($notifications as $item): ?>
        <li class="flex flex-wrap items-center justify-between gap-3">
            <div class="min-w-0 flex-1 basis-64">
                <h2 class="text-base"><?= e($item['title']) ?> <?= (bool) $item['is_read'] ? '' : badge('Nueva', 'good') ?></h2>
                <p><?= e($item['message']) ?></p>
                <p class="hint"><?= e(format_date($item['created_at'], true)) ?></p>
            </div>
            <?= (bool) $item['is_read'] ? '' : action_button('/notifications/' . (int) $item['id'] . '/read', 'Marcar como leída', 'check', about: (string) $item['title']) ?>
        </li>
<?php endforeach ?>
    </ul>
<?php endif ?>
</div>
