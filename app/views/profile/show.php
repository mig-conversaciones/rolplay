<?php
/**
 * @var array<string, mixed> $user
 * @var array<string, mixed> $stats
 * @var list<array<string, mixed>> $history
 * @var list<array<string, mixed>> $achievements
 * @var int $unlockedCount
 * @var array<string, list<string>> $errors
 * @var array<string, string> $old
 */
$recent = array_slice(array_filter($achievements, static fn(array $a): bool => (bool) $a['is_unlocked']), 0, 4);
?>
<div class="stack">
    <div class="page-head">
        <div>
            <h1><?= e($user['name']) ?></h1>
            <p><?= e(label($user['role'])) ?><?= ($user['ficha'] ?? '') !== '' ? ' · Ficha ' . e($user['ficha']) : '' ?></p>
        </div>
    </div>

    <dl class="grid-stats">
        <div class="stat"><dt>Simulaciones terminadas</dt><dd><?= (int) $stats['completed_sessions'] ?></dd></div>
        <div class="stat"><dt>Promedio sobre 100</dt><dd><?= percent($stats['average_score']) ?></dd></div>
        <div class="stat"><dt>Mejor resultado</dt><dd><?= percent($stats['best_score']) ?></dd></div>
        <div class="stat"><dt>Logros</dt><dd><?= $unlockedCount ?> de <?= count($achievements) ?></dd></div>
    </dl>

    <div class="grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
        <section class="card" aria-labelledby="historial">
            <h2 id="historial">Tu historial</h2>
<?php if ($history === []): ?>
            <div class="empty"><?= icon('clipboard') ?><p>Aquí verás cada simulación que juegues.</p><a class="btn" href="<?= e(url('/scenarios')) ?>">Elegir un escenario</a></div>
<?php else: ?>
            <ul class="plain-list mt-4">
<?php foreach ($history as $group):
    $last = $group['attempts'][0];
    $scores = array_filter(array_column($group['attempts'], 'score_percent'), static fn(mixed $v): bool => $v !== null);
    $completed = $last['status'] === 'completed';
    $count = count($group['attempts']);
    ?>
                <li class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h3><?= e($group['title']) ?></h3>
                        <p class="hint"><?= e(label($group['area'])) ?> · <?= $count ?> <?= $count === 1 ? 'intento' : 'intentos' ?> · Último: <?= e(format_date($last['started_at'])) ?><?= $scores !== [] ? ' · Mejor: ' . percent(max($scores)) : '' ?></p>
                    </div>
                    <div class="row">
<?php if ($completed): ?>
                        <a class="btn btn-secondary" href="<?= e(url('/sessions/' . (int) $last['id'] . '/results')) ?>" aria-label="Ver resultado: <?= e($group['title']) ?>">Ver resultado</a>
<?php else: ?>
                        <a class="btn" href="<?= e(url(match (true) {
                            (bool) $group['is_dynamic'] => '/sessions/' . (int) $last['id'] . '/play',
                            $last['expedition_id'] !== null => '/expeditions/' . (int) $last['expedition_id'],
                            default => '/scenarios/' . (int) $group['scenario_id'],
                        })) ?>" aria-label="Continuar: <?= e($group['title']) ?>">Continuar</a>
<?php endif ?>
<?php if (!$group['is_dynamic'] && $count > 1): ?>
                        <a class="btn btn-quiet" href="<?= e(url('/profile/scenarios/' . (int) $group['scenario_id'] . '/history')) ?>" aria-label="Ver intentos: <?= e($group['title']) ?>">Intentos</a>
<?php elseif ($count === 1): ?>
                        <?= action_button('/sessions/' . (int) $last['id'] . '/delete', 'Eliminar', 'trash', 'Se eliminará este intento de «' . $group['title'] . '». No se puede deshacer.', 'btn-quiet btn-danger', about: $group['title']) ?>
<?php endif ?>
                    </div>
                </li>
<?php endforeach ?>
            </ul>
<?php endif ?>
        </section>

        <div class="stack">
<?php if ($recent !== []): ?>
            <section class="card" aria-labelledby="logros">
                <h2 id="logros">Tus logros</h2>
                <ul class="mt-4 grid gap-4">
<?php foreach ($recent as $achievement): ?>
                    <li class="flex items-center gap-3"><span class="medal"><?= icon($achievement['icon']) ?></span><span><strong><?= e($achievement['name']) ?></strong><br><span class="hint"><?= (int) $achievement['points'] ?> puntos</span></span></li>
<?php endforeach ?>
                </ul>
                <p class="mt-4"><a href="<?= e(url('/achievements')) ?>">Ver todos</a></p>
            </section>
<?php endif ?>
            <section class="card" aria-labelledby="datos-personales">
                <h2 id="datos-personales">Tus datos</h2>
                <form class="form mt-4" method="post" action="<?= e(url('/profile/update')) ?>" data-once>
                    <?= csrf_field() ?>
                    <?= field('name', 'Nombre completo', ['value' => $old['name'] ?? $user['name'], 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'name', 'minlength' => 3, 'maxlength' => 100]]) ?>
                    <?= field('email', 'Correo electrónico', ['type' => 'email', 'value' => $old['email'] ?? $user['email'], 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'email', 'maxlength' => 150]]) ?>
                    <button class="btn">Guardar datos</button>
                </form>
            </section>
            <section class="card" aria-labelledby="cambiar-clave">
                <h2 id="cambiar-clave">Cambiar contraseña</h2>
                <form class="form mt-4" method="post" action="<?= e(url('/profile/password')) ?>" data-once>
                    <?= csrf_field() ?>
                    <input type="text" name="username" value="<?= e($user['email']) ?>" autocomplete="username" hidden readonly>
                    <?= field('current_password', 'Contraseña actual', ['type' => 'password', 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'current-password']]) ?>
                    <?= field('new_password', 'Contraseña nueva', ['type' => 'password', 'errors' => $errors, 'hint' => 'Usa al menos 8 caracteres.', 'attrs' => ['required' => true, 'autocomplete' => 'new-password', 'minlength' => 8]]) ?>
                    <?= field('password_confirmation', 'Repite la contraseña nueva', ['type' => 'password', 'errors' => $errors, 'attrs' => ['required' => true, 'autocomplete' => 'new-password', 'minlength' => 8]]) ?>
                    <button class="btn">Cambiar contraseña</button>
                </form>
            </section>
        </div>
    </div>
</div>
