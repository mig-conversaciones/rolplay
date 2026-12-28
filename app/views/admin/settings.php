<?php
/** @var array<string, string> $settings */
$switch = static fn(string $key, string $label, string $hint): string => '<label class="check"><input type="checkbox" name="' . $key . '" value="1"' . ($settings[$key] === '1' ? ' checked' : '') . '><span>' . e($label) . '<br><span class="hint">' . e($hint) . '</span></span></label>';
?>
<div class="mx-auto max-w-3xl stack">
    <div class="page-head"><h1><?= icon('settings', 'h1-icon') ?>Ajustes</h1><a class="btn btn-secondary" href="<?= e(url('/admin/logs')) ?>"><?= icon('file') ?>Ver registros</a></div>
    <form class="card form" method="post" action="<?= e(url('/admin/settings')) ?>" data-once>
        <?= csrf_field() ?>
        <?= field('app_name', 'Nombre de la plataforma', ['value' => $settings['app_name'], 'attrs' => ['required' => true, 'maxlength' => 100]]) ?>
        <fieldset>
            <legend>Funciones</legend>
            <?= $switch('gamification_achievements_enabled', 'Logros', 'Los aprendices ganan reconocimientos al terminar simulaciones.') ?>
            <?= $switch('gamification_ranking_enabled', 'Ranking', 'Los aprendices ven la tabla de posiciones.') ?>
            <?= $switch('gamification_notifications_enabled', 'Notificaciones', 'Avisa cuando alguien obtiene un logro.') ?>
            <?= $switch('gamification_expeditions_enabled', 'Modo Expedición', 'Si lo apagas, esas rutas se muestran como lista y nadie empieza expediciones nuevas. Las que están en curso se pueden terminar y no se pierde nada.') ?>
            <?= $switch('maintenance_mode', 'Modo mantenimiento', 'Solo las cuentas de administración podrán usar la plataforma.') ?>
        </fieldset>
        <fieldset class="form">
            <legend>Inteligencia artificial</legend>
            <?= $switch('puter_enabled', 'Usar Puter', 'Cada persona inicia sesión con su propia cuenta. Sin él, la plataforma usa plantillas.') ?>
            <div class="form-grid">
                <?= field('puter_login_hint', 'Usuario sugerido', ['value' => $settings['puter_login_hint'], 'attrs' => ['maxlength' => 100, 'autocomplete' => 'off']]) ?>
                <?= field('puter_prompt_mode', 'Ventana de acceso', ['type' => 'select', 'value' => $settings['puter_prompt_mode'], 'choices' => ['login' => 'Pedir inicio de sesión', 'consent' => 'Pedir permiso', 'select_account' => 'Elegir cuenta'], 'attrs' => ['required' => true]]) ?>
            </div>
        </fieldset>
        <div><button class="btn">Guardar ajustes</button></div>
    </form>
    <section class="card stack" aria-labelledby="mantenimiento">
        <h2 id="mantenimiento">Mantenimiento</h2>
        <ul class="plain-list">
<?php foreach ([
    ['backup_db', 'Crear copia de la base de datos', 'database', 'Se guarda en el servidor, en storage/backup.', ''],
    ['export_data', 'Exportar usuarios', 'download', 'Descarga un CSV con nombres, correos, roles y fichas.', ''],
    ['retroactive_achievements', 'Revisar logros', 'trophy', 'Recalcula las estadísticas y entrega los logros pendientes.', 'Se revisarán todas las cuentas. Puede tardar un poco.'],
    ['clear_cache', 'Limpiar caché', 'trash', 'Elimina los archivos temporales.', ''],
] as [$action, $text, $iconName, $hint, $confirm]): ?>
            <li class="flex flex-wrap items-center justify-between gap-3"><p class="min-w-0 flex-1 basis-64 text-muted"><?= e($hint) ?></p><?= action_button('/admin/settings/action', $text, $iconName, $confirm, 'btn-secondary', ['action' => $action]) ?></li>
<?php endforeach ?>
        </ul>
    </section>
</div>
