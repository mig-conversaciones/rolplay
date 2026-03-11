<?php

declare(strict_types=1);

use App\Core\Router;

$files = $files ?? [];
$logContent = $logContent ?? '';
$fileCount = count($files);
$latestTimestamp = 0;

foreach ($files as $file) {
    $modified = (int) ($file['modified'] ?? 0);
    if ($modified > $latestTimestamp) {
        $latestTimestamp = $modified;
    }
}

$logLineCount = $logContent === '' ? 0 : substr_count($logContent, "\n") + 1;
?>

<div class="mb-8">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-3xl md:text-4xl font-bold text-neu-text-main mb-2">
                <i class="fas fa-chart-bar text-sena-yellow mr-2"></i>
                Logs del Sistema
            </h1>
            <p class="text-neu-text-light">
                Revision rapida de los registros recientes del sistema.
            </p>
        </div>
        <a href="<?= Router::url('/admin/settings') ?>" class="neu-flat px-4 py-2 rounded-full">
            <i class="fas fa-arrow-left"></i> Configuracion
        </a>
    </div>
</div>

<div class="grid md:grid-cols-3 gap-4 mb-6">
    <div class="neu-flat p-4">
        <p class="text-sm text-neu-text-light mb-1">Archivos detectados</p>
        <p class="text-2xl font-bold text-sena-blue"><?= number_format($fileCount) ?></p>
    </div>
    <div class="neu-flat p-4">
        <p class="text-sm text-neu-text-light mb-1">Ultima actualizacion</p>
        <p class="text-lg font-bold text-neu-text-main">
            <?= $latestTimestamp > 0 ? date('d/m/Y H:i', $latestTimestamp) : 'Sin registros' ?>
        </p>
    </div>
    <div class="neu-flat p-4">
        <p class="text-sm text-neu-text-light mb-1">Lineas cargadas</p>
        <p class="text-2xl font-bold text-sena-green"><?= number_format($logLineCount) ?></p>
    </div>
</div>

<div class="grid md:grid-cols-3 gap-6">
    <div class="neu-flat p-6">
        <h2 class="text-lg font-bold text-neu-text-main mb-4">
            <i class="fas fa-folder-open text-sena-blue mr-2"></i>
            Archivos disponibles
        </h2>
        <?php if (empty($files)): ?>
            <div class="rounded-xl border border-dashed border-neu-shadow-dark bg-gray-50 px-4 py-8 text-center">
                <i class="fas fa-folder-open text-3xl text-neu-text-light mb-3"></i>
                <p class="font-semibold text-neu-text-main mb-1">No hay archivos en `storage/logs`</p>
                <p class="text-neu-text-light text-sm">Cuando el sistema registre eventos, apareceran aqui para revision.</p>
            </div>
        <?php else: ?>
            <ul class="space-y-2 text-sm">
                <?php foreach ($files as $file): ?>
                    <li class="neu-flat px-3 py-2 rounded-lg flex items-center justify-between">
                        <span class="text-neu-text-main truncate font-medium"><?= htmlspecialchars($file['name']) ?></span>
                        <span class="text-xs text-neu-text-light ml-2">
                            <?= date('d/m/Y H:i', (int) ($file['modified'] ?? 0)) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="neu-flat p-6 md:col-span-2">
        <h2 class="text-lg font-bold text-neu-text-main mb-4">
            <i class="fas fa-file-alt text-sena-green mr-2"></i>
            Ultimas 200 lineas
        </h2>
        <?php if ($logContent === ''): ?>
            <div class="rounded-xl border border-dashed border-neu-shadow-dark bg-gray-50 px-4 py-10 text-center">
                <i class="fas fa-file-circle-xmark text-3xl text-neu-text-light mb-3"></i>
                <p class="font-semibold text-neu-text-main mb-1">No hay contenido para mostrar</p>
                <p class="text-neu-text-light text-sm">Genera o revisa registros del sistema para inspeccionar eventos desde aqui.</p>
            </div>
        <?php else: ?>
            <div class="flex items-center justify-between mb-3 text-xs text-neu-text-light">
                <span>Vista limitada a las ultimas 200 lineas disponibles.</span>
                <span><?= number_format($logLineCount) ?> linea(s)</span>
            </div>
            <pre class="text-xs text-neu-text-main bg-gray-50 p-4 rounded-lg overflow-auto max-h-[60vh] border border-neu-shadow-dark/40"><?= htmlspecialchars($logContent) ?></pre>
        <?php endif; ?>
    </div>
</div>
