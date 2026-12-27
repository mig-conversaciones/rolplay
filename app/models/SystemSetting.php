<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class SystemSetting
{
    /** @var array<string, string>|null */
    private static ?array $cache = null;

    public static function get(string $key, string $default = ''): string
    {
        return self::all()[$key] ?? $default;
    }

    /**
     * @param list<string> $keys
     * @return array<string, string>
     */
    public static function getMany(array $keys): array
    {
        return array_intersect_key(self::all(), array_flip($keys));
    }

    /** @param array<string, string> $values */
    public static function setMany(array $values): void
    {
        $statement = Database::getConnection()->prepare(
            'INSERT INTO system_settings (setting_key, setting_value) VALUES (:key, :value)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        );
        foreach ($values as $key => $value) {
            $statement->execute(['key' => $key, 'value' => $value]);
        }
        self::$cache = null;
    }

    public static function delete(string $key): void
    {
        Database::getConnection()->prepare('DELETE FROM system_settings WHERE setting_key = :key')->execute(['key' => $key]);
        self::$cache = null;
    }

    public static function clearMemory(): void
    {
        self::$cache = null;
    }

    /** @return array<string, string> */
    private static function all(): array
    {
        return self::$cache ??= Database::getConnection()
            ->query('SELECT setting_key, setting_value FROM system_settings')
            ->fetchAll(\PDO::FETCH_KEY_PAIR);
    }
}
