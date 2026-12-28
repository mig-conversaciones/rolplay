<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Database
{
    /** Sin acceso al servidor, demasiadas conexiones y tope de conexiones de la cuenta: suelen durar un instante. */
    private const array TRANSIENT = [2002, 1040, 1203];
    private const int ATTEMPTS = 8;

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

    /**
     * El alojamiento rechaza conexiones cuando llegan muchas a la vez, por ejemplo si una ficha entra al mismo tiempo.
     * Se reintenta con esperas al azar, para que no vuelvan a coincidir, unos dos segundos de media y tres y medio como máximo.
     *
     * @template T
     * @param callable(): T $open
     * @return T
     */
    public static function retry(callable $open): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $open();
            } catch (\PDOException $error) {
                if ($attempt >= self::ATTEMPTS || !in_array((int) $error->getCode(), self::TRANSIENT, true)) {
                    throw $error;
                }
                usleep(random_int(100_000, 500_000));
            }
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
            $connection = self::retry(static fn(): PDO => new PDO($dsn, Env::get('DB_USERNAME'), Env::get('DB_PASSWORD'), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]));
        } catch (\PDOException $error) {
            error_log('Sin conexión a la base de datos: ' . $error->getMessage());
            throw new HttpException(503, 'La plataforma no está disponible en este momento. Si la administras, revisa los datos de conexión en el archivo .env.', $error);
        }
        // Las fechas guardadas por MySQL y las que muestra PHP usan la misma zona.
        $connection->exec("SET time_zone = '" . date('P') . "'");

        return $connection;
    }
}
