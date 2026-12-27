<?php

declare(strict_types=1);

/**
 * Aplica las migraciones pendientes de database/migrations en orden.
 *
 *   php scripts/migrate.php              aplica lo pendiente
 *   php scripts/migrate.php --status     solo muestra el estado
 *   php scripts/migrate.php --backfill   además calcula el resultado sobre 100 de partidas anteriores
 *   php scripts/migrate.php --decode     informa de textos guardados con códigos HTML, sin cambiarlos
 *   php scripts/migrate.php --decode --apply   los corrige
 */

use App\Core\Database;
use App\Services\EncodedTextRepair;
use App\Services\LegacyScoreBackfill;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$options = array_slice($_SERVER['argv'], 1);
$db = Database::getConnection();
$db->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
    name VARCHAR(190) NOT NULL PRIMARY KEY,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
$applied = $db->query('SELECT name FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);

foreach (glob(dirname(__DIR__) . '/database/migrations/*.sql') ?: [] as $file) {
    $name = basename($file, '.sql');
    if (in_array($name, $applied, true)) {
        echo "ya aplicada  {$name}\n";
        continue;
    }
    if (in_array('--status', $options, true)) {
        echo "pendiente    {$name}\n";
        continue;
    }

    // Una sentencia por bloque: el punto y coma siempre cierra la línea.
    $sql = preg_replace('/^--.*$/m', '', (string) file_get_contents($file));
    foreach (array_filter(array_map(trim(...), preg_split('/;\s*$/m', (string) $sql) ?: [])) as $statement) {
        $db->exec($statement);
    }
    $db->prepare('INSERT INTO schema_migrations (name) VALUES (?)')->execute([$name]);
    echo "aplicada     {$name}\n";
}

if (in_array('--backfill', $options, true)) {
    $result = (new LegacyScoreBackfill())->run();
    echo "resultado sobre 100: {$result['updated']} partidas calculadas, {$result['skipped']} sin datos suficientes\n";
}

if (in_array('--decode', $options, true)) {
    $repair = new EncodedTextRepair();
    foreach ($repair->find() as $item) {
        // Solo la ubicación: el contenido puede incluir datos personales.
        echo "codificado   {$item['table']}.{$item['column']} #{$item['id']}\n";
    }
    echo in_array('--apply', $options, true)
        ? 'textos corregidos: ' . $repair->apply() . "\n"
        : "no se cambió nada; añade --apply para corregirlos\n";
}
