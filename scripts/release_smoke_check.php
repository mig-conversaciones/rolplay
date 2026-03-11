<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$errors = [];
$warnings = [];

$requiredDeployIgnoreEntries = [
    'docs/',
    'tests/',
    'landing/',
    'database/seeders/',
    'vendor/**/.git/',
];

$deployIgnorePath = $root . '/.deployignore';
if (!is_file($deployIgnorePath)) {
    $errors[] = '.deployignore no existe.';
} else {
    $deployIgnore = (string) file_get_contents($deployIgnorePath);
    foreach ($requiredDeployIgnoreEntries as $entry) {
        if (!str_contains($deployIgnore, $entry)) {
            $errors[] = ".deployignore no incluye '{$entry}'.";
        }
    }
}

foreach (['/public/uploads/.htaccess', '/public/reports/.htaccess'] as $relativePath) {
    $path = $root . $relativePath;
    if (!is_file($path)) {
        $errors[] = "{$relativePath} no existe.";
        continue;
    }

    $contents = (string) file_get_contents($path);
    if (!str_contains($contents, 'Require all denied') && !str_contains($contents, 'Deny from all')) {
        $errors[] = "{$relativePath} no bloquea acceso directo.";
    }
}

$vendorGitDirs = [];
if (is_dir($root . '/vendor')) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root . '/vendor', FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $item) {
        if ($item->isDir() && $item->getFilename() === '.git') {
            $vendorGitDirs[] = $item->getPathname();
            if (count($vendorGitDirs) >= 5) {
                break;
            }
        }
    }
}

if ($vendorGitDirs !== []) {
    $warnings[] = 'Se detectaron directorios .git dentro de vendor/. Conviene purgarlos antes del release.';
}

foreach ([
    '/public/uploads/programs' => 'PDFs de programas expuestos en public/uploads/programs',
    '/public/reports' => 'Reportes temporales expuestos en public/reports',
] as $relativePath => $message) {
    $path = $root . $relativePath;
    if (!is_dir($path)) {
        continue;
    }

    $files = array_values(array_filter(scandir($path) ?: [], static function (string $entry): bool {
        return $entry !== '.' && $entry !== '..' && $entry !== '.htaccess' && $entry !== '.gitkeep';
    }));

    if ($files !== []) {
        $warnings[] = $message . ': ' . count($files) . ' archivo(s).';
    }
}

$secretPatterns = [
    'AIzaSy' => 'Posible API key de Google/Gemini',
    'sk-' => 'Posible API key secreta',
];

$scanDirectories = ['app', 'config', 'public', 'docs'];
foreach ($scanDirectories as $directory) {
    $path = $root . '/' . $directory;
    if (!is_dir($path)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if (!$file->isFile()) {
            continue;
        }

        $content = @file_get_contents($file->getPathname());
        if (!is_string($content) || $content === '') {
            continue;
        }

        foreach ($secretPatterns as $pattern => $label) {
            if (str_contains($content, $pattern)) {
                $warnings[] = "{$label} detectada en " . str_replace($root . DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }
    }
}

if ($errors === [] && $warnings === []) {
    fwrite(STDOUT, "OK: release smoke check sin hallazgos.\n");
    exit(0);
}

foreach ($warnings as $warning) {
    fwrite(STDOUT, "WARN: {$warning}\n");
}

foreach ($errors as $error) {
    fwrite(STDERR, "ERROR: {$error}\n");
}

exit($errors === [] ? 0 : 1);
