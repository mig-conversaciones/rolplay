<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Achievement;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserStats;
use PDO;
use PDOException;

final class AdminMaintenanceService
{
    public function loadSettings(): array
    {
        $defaults = [
            'app_name' => $_ENV['APP_NAME'] ?? 'RolPlay EDU',
            'maintenance_mode' => '0',
            'gamification_achievements_enabled' => '1',
            'gamification_ranking_enabled' => '1',
            'gamification_notifications_enabled' => '1',
            'puter_enabled' => '1',
            'puter_auto_login' => '0',
            'puter_login_hint' => '',
            'puter_prompt_mode' => 'login',
        ];

        $settings = SystemSetting::getMany(array_keys($defaults));

        return [
            'settings' => array_merge($defaults, $settings),
            'status' => [
                'db_connected' => $this->isDatabaseConnected(),
                'tcpdf_available' => class_exists('TCPDF'),
            ],
        ];
    }

    public function saveSettings(array $input): void
    {
        $appName = trim((string) ($input['app_name'] ?? 'RolPlay EDU'));
        if ($appName === '') {
            $appName = 'RolPlay EDU';
        }

        $puterPromptMode = (string) ($input['puter_prompt_mode'] ?? 'login');
        if (!in_array($puterPromptMode, ['login', 'consent', 'select_account'], true)) {
            $puterPromptMode = 'login';
        }

        SystemSetting::setMany([
            'app_name' => $appName,
            'maintenance_mode' => isset($input['maintenance_mode']) ? '1' : '0',
            'gamification_achievements_enabled' => isset($input['gamification_achievements_enabled']) ? '1' : '0',
            'gamification_ranking_enabled' => isset($input['gamification_ranking_enabled']) ? '1' : '0',
            'gamification_notifications_enabled' => isset($input['gamification_notifications_enabled']) ? '1' : '0',
            'puter_enabled' => isset($input['puter_enabled']) ? '1' : '0',
            'puter_auto_login' => isset($input['puter_auto_login']) ? '1' : '0',
            'puter_login_hint' => trim((string) ($input['puter_login_hint'] ?? '')),
            'puter_prompt_mode' => $puterPromptMode,
        ]);

        SystemSetting::delete('puter_password');
    }

    public function clearCache(): int
    {
        $cacheDir = dirname(__DIR__, 2) . '/storage/cache';
        if (!is_dir($cacheDir)) {
            return 0;
        }

        $deleted = 0;
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($cacheDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
                continue;
            }

            if (@unlink($item->getPathname())) {
                $deleted++;
            }
        }

        return $deleted;
    }

    public function backupDatabase(): ?string
    {
        try {
            $db = Database::getConnection();
            $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_NUM);
            $tableNames = array_map(static fn(array $row): string => (string) $row[0], $tables);

            $backupDir = dirname(__DIR__, 2) . '/storage/backup';
            if (!is_dir($backupDir)) {
                @mkdir($backupDir, 0775, true);
            }

            $filePath = $backupDir . DIRECTORY_SEPARATOR . 'rolplay-backup-' . date('Ymd-His') . '.sql';
            $handle = fopen($filePath, 'wb');
            if ($handle === false) {
                return null;
            }

            fwrite($handle, "-- RolPlay EDU Backup\n");
            fwrite($handle, '-- Generated at ' . date('c') . "\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            foreach ($tableNames as $table) {
                $createRow = $db->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_ASSOC);
                if (!empty($createRow['Create Table'])) {
                    fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                    fwrite($handle, $createRow['Create Table'] . ";\n\n");
                }

                $rows = $db->query('SELECT * FROM `' . $table . '`')->fetchAll(PDO::FETCH_ASSOC);
                if ($rows === []) {
                    continue;
                }

                $columnsSql = implode(', ', array_map(static fn(string $col): string => "`{$col}`", array_keys($rows[0])));
                foreach ($rows as $row) {
                    $values = array_map(
                        static fn(mixed $value): string => $value === null ? 'NULL' : $db->quote((string) $value),
                        array_values($row)
                    );
                    fwrite($handle, "INSERT INTO `{$table}` ({$columnsSql}) VALUES (" . implode(', ', $values) . ");\n");
                }

                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($handle);

            return $filePath;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function buildUsersCsvRows(): array
    {
        $db = Database::getConnection();
        return $db->query('SELECT id, name, email, role, ficha, created_at FROM users ORDER BY id ASC')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listLogs(): array
    {
        $logDir = dirname(__DIR__, 2) . '/storage/logs';
        $files = [];

        if (is_dir($logDir)) {
            foreach (scandir($logDir) ?: [] as $file) {
                if ($file === '.' || $file === '..') {
                    continue;
                }

                $path = $logDir . DIRECTORY_SEPARATOR . $file;
                if (!is_file($path)) {
                    continue;
                }

                $files[] = [
                    'name' => $file,
                    'path' => $path,
                    'modified' => filemtime($path) ?: 0,
                ];
            }
        }

        usort($files, static fn(array $a, array $b): int => $b['modified'] <=> $a['modified']);

        $latestLog = $files[0]['path'] ?? null;
        $logContent = '';
        if ($latestLog !== null && is_readable($latestLog)) {
            $lines = file($latestLog, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines !== false) {
                $logContent = implode("\n", array_slice($lines, -200));
            }
        }

        return [
            'files' => $files,
            'logContent' => $logContent,
        ];
    }

    /**
     * @return array{users_processed:int,total_unlocked:int}
     */
    public function runRetroactiveAchievements(): array
    {
        $userModel = new User();
        $usersProcessed = 0;
        $totalUnlocked = 0;

        $achievementModel = new Achievement();
        $statsModel = new UserStats();

        foreach ($userModel->findAll() as $userRow) {
            $userId = (int) ($userRow['id'] ?? 0);
            if ($userId <= 0) {
                continue;
            }

            try {
                $statsModel->recalculateForUser($userId);
                $totalUnlocked += count($achievementModel->checkAndUnlockAchievements($userId));
                $usersProcessed++;
            } catch (\Throwable $e) {
                error_log("Retroactive achievements error for user {$userId}: " . $e->getMessage());
            }
        }

        return [
            'users_processed' => $usersProcessed,
            'total_unlocked' => $totalUnlocked,
        ];
    }

    private function isDatabaseConnected(): bool
    {
        try {
            Database::getConnection();
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
}
