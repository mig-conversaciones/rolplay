<?php
/**
 * @var array<string, mixed> $stats
 * @var list<array<string, mixed>> $recentUsers
 */
?>
<div class="stack">
    <div class="page-head"><h1><?= icon('gauge', 'h1-icon') ?>Panel de administración</h1><a class="btn" href="<?= e(url('/admin/users/create')) ?>"><?= icon('plus') ?>Crear usuario</a></div>
    <dl class="grid-stats">
        <div class="stat"><dt>Aprendices</dt><dd><?= (int) $stats['total_aprendices'] ?></dd></div>
        <div class="stat"><dt>Instructores</dt><dd><?= (int) $stats['total_instructores'] ?></dd></div>
        <div class="stat"><dt>Administradores</dt><dd><?= (int) $stats['total_admins'] ?></dd></div>
        <div class="stat"><dt>Escenarios activos</dt><dd><?= (int) $stats['total_scenarios'] ?></dd></div>
        <div class="stat"><dt>Simulaciones terminadas</dt><dd><?= (int) $stats['completed_sessions'] ?></dd></div>
        <div class="stat"><dt>Simulaciones en curso</dt><dd><?= (int) $stats['active_sessions'] ?></dd></div>
        <div class="stat"><dt>Promedio sobre 100</dt><dd><?= percent($stats['avg_score']) ?></dd></div>
        <div class="stat"><dt>Logros activos</dt><dd><?= (int) $stats['total_achievements'] ?></dd></div>
    </dl>
    <section class="card table-wrap">
        <table class="table">
            <caption>Cuentas recientes</caption>
            <thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col">Registro</th></tr></thead>
            <tbody>
<?php foreach ($recentUsers as $row): ?>
                <tr><th scope="row"><a href="<?= e(url('/admin/users/' . (int) $row['id'] . '/edit')) ?>"><?= e($row['name']) ?></a></th><td data-label="Correo"><span class="min-w-0 wrap-anywhere"><?= e($row['email']) ?></span></td><td data-label="Rol"><?= e(label($row['role'])) ?></td><td data-label="Registro"><?= e(format_date($row['created_at'])) ?></td></tr>
<?php endforeach ?>
            </tbody>
        </table>
    </section>
</div>
