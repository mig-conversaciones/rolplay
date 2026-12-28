<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Achievement;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserStats;

final class AdminMaintenanceService
{
    private const array SWITCHES = ['maintenance_mode', 'gamification_achievements_enabled', 'gamification_ranking_enabled', 'gamification_notifications_enabled', 'gamification_expeditions_enabled', 'puter_enabled'];
    private const array PROMPT_MODES = ['login', 'consent', 'select_account'];
    private const int LOG_LINES = 200;

    /** @return array{settings: array<string, string>} */
    public function loadSettings(): array
    {
        $defaults = [
            'app_name' => LayoutDataProvider::appName(),
            'maintenance_mode' => '0',
            'gamification_achievements_enabled' => '1',
            'gamification_ranking_enabled' => '1',
            'gamification_notifications_enabled' => '1',
            'gamification_expeditions_enabled' => '1',
            'puter_enabled' => '1',
            'puter_login_hint' => '',
            'puter_prompt_mode' => 'login',
        ];

        return ['settings' => [...$defaults, ...SystemSetting::getMany(array_keys($defaults))]];
    }

    /** @param array<string, mixed> $input */
    public function saveSettings(array $input): void
    {
        $text = static fn(string $key): string => is_string($input[$key] ?? null) ? mb_substr(trim($input[$key]), 0, 100) : '';
        $values = [
            'app_name' => $text('app_name') ?: 'RolPlay EDU',
            'puter_login_hint' => $text('puter_login_hint'),
            'puter_prompt_mode' => in_array($text('puter_prompt_mode'), self::PROMPT_MODES, true) ? $text('puter_prompt_mode') : 'login',
        ];
        foreach (self::SWITCHES as $switch) {
            $values[$switch] = isset($input[$switch]) ? '1' : '0';
        }
        SystemSetting::setMany($values);
        SystemSetting::delete('puter_password');
    }

    public function clearCache(): int
    {
        $directory = self::storage('cache');
        $deleted = 0;
        $items = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) {
            /** @var \SplFileInfo $item */
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } elseif ($item->getFilename() !== '.gitkeep') {
                unlink($item->getPathname());
                $deleted++;
            }
        }

        return $deleted;
    }

    /** Devuelve el nombre del archivo creado en storage/backup. */
    public function backupDatabase(): string
    {
        $db = Database::getConnection();
        $name = 'rolplay-backup-' . date('Ymd-His') . '.sql';
        $handle = fopen(self::storage('backup') . '/' . $name, 'xb');
        if ($handle === false) {
            throw new \RuntimeException('No se pudo crear el archivo de la copia.');
        }

        fwrite($handle, "-- RolPlay EDU\n-- " . date('c') . "\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        $views = [];
        foreach (self::rows($db, 'SHOW FULL TABLES', \PDO::FETCH_NUM) as [$table, $type]) {
            $quoted = '`' . str_replace('`', '``', (string) $table) . '`';
            if ($type === 'VIEW') {
                $create = (string) iterator_to_array(self::rows($db, "SHOW CREATE VIEW {$quoted}"))[0]['Create View'];
                $views[] = "DROP VIEW IF EXISTS {$quoted};\n" . preg_replace('/ DEFINER=\S+ SQL SECURITY DEFINER/', '', $create) . ";\n\n";
                continue;
            }

            $create = iterator_to_array(self::rows($db, "SHOW CREATE TABLE {$quoted}"))[0]['Create Table'];
            fwrite($handle, "DROP TABLE IF EXISTS {$quoted};\n{$create};\n\n");
            foreach (self::rows($db, "SELECT * FROM {$quoted}") as $row) {
                $columns = implode(', ', array_map(static fn(string $c): string => "`{$c}`", array_keys($row)));
                $values = implode(', ', array_map(static fn(mixed $v): string => $v === null ? 'NULL' : $db->quote((string) $v), $row));
                fwrite($handle, "INSERT INTO {$quoted} ({$columns}) VALUES ({$values});\n");
            }
            fwrite($handle, "\n");
        }
        fwrite($handle, implode('', $views) . "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);

        return $name;
    }

    /** @return list<array<string, mixed>> */
    public function usersForExport(): array
    {
        return (new User())->listForExport();
    }

    /** @return array{files: list<array{name: string, size: int, modified: int}>, content: string} */
    public function listLogs(): array
    {
        $files = [];
        foreach (glob(self::storage('logs') . '/*.log') ?: [] as $path) {
            $files[] = ['name' => basename($path), 'size' => (int) filesize($path), 'modified' => (int) filemtime($path)];
        }
        usort($files, static fn(array $a, array $b): int => $b['modified'] <=> $a['modified']);

        $content = '';
        if ($files !== []) {
            // Solo el final del archivo: un registro grande no debe agotar la memoria.
            $content = (string) file_get_contents(self::storage('logs') . '/' . $files[0]['name'], offset: max(0, $files[0]['size'] - 200_000));
            $content = mb_scrub(implode("\n", array_slice(explode("\n", trim($content)), -self::LOG_LINES)), 'UTF-8');
        }

        return ['files' => $files, 'content' => $content];
    }

    /** @return array{users_processed: int, total_unlocked: int} */
    public function runRetroactiveAchievements(): array
    {
        $stats = new UserStats();
        $achievements = new Achievement();
        $ids = (new User())->allIds();
        $unlocked = 0;
        foreach ($ids as $id) {
            $stats->recalculateForUser($id);
            $unlocked += count($achievements->checkAndUnlockAchievements($id));
        }

        return ['users_processed' => count($ids), 'total_unlocked' => $unlocked];
    }

    private static function storage(string $name): string
    {
        $directory = dirname(__DIR__, 2) . '/storage/' . $name;
        if (!is_dir($directory) && !mkdir($directory, 0775, true)) {
            throw new \RuntimeException("No se pudo crear storage/{$name}.");
        }

        return $directory;
    }

    /** @return \Generator<int, array<array-key, mixed>> */
    private static function rows(\PDO $db, string $sql, int $mode = \PDO::FETCH_ASSOC): \Generator
    {
        $statement = $db->query($sql, $mode);
        if ($statement === false) {
            throw new \RuntimeException('No se pudo leer la base de datos para la copia.');
        }
        foreach ($statement as $row) {
            yield $row;
        }
    }
}
