<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        return self::$connection ??= self::connect();
    }

    /**
     * Ejecuta el trabajo en una transacción y la revierte ante cualquier error.
     *
     * @template T
     * @param callable(): T $work
     * @return T
     */
    public static function transaction(callable $work): mixed
    {
        $connection = self::getConnection();
        if ($connection->inTransaction()) {
            return $work();
        }

        $connection->beginTransaction();
        try {
            $result = $work();
            $connection->commit();

            return $result;
        } catch (\Throwable $error) {
            $connection->rollBack();
            throw $error;
        }
    }

    private static function connect(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            Env::get('DB_HOST', '127.0.0.1'),
            (int) Env::get('DB_PORT', '3306'),
            Env::get('DB_DATABASE', 'rolplay_edu'),
        );

        try {
            $connection = new PDO($dsn, Env::get('DB_USERNAME'), Env::get('DB_PASSWORD'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (\PDOException $error) {
            error_log('Sin conexión a la base de datos: ' . $error->getMessage());
            throw new HttpException(503, 'La plataforma no está disponible en este momento. Si la administras, revisa los datos de conexión en el archivo .env.', $error);
        }
        // Las fechas guardadas por MySQL y las que muestra PHP usan la misma zona.
        $connection->exec("SET time_zone = '" . date('P') . "'");

        return $connection;
    }
}
