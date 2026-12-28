<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Database;
use PHPUnit\Framework\TestCase;

final class DatabaseRetryTest extends TestCase
{
    public function testReintentaUnRechazoPasajero(): void
    {
        $calls = 0;
        $result = Database::retry(static function () use (&$calls): string {
            return ++$calls < 3 ? throw new \PDOException('Operation not permitted', 2002) : 'conectada';
        });

        self::assertSame(['conectada', 3], [$result, $calls]);
    }

    public function testSeRindeTrasOchoIntentos(): void
    {
        self::assertSame(8, self::callsUntilFailure(2002));
    }

    public function testUnaClaveIncorrectaNoSeReintenta(): void
    {
        self::assertSame(1, self::callsUntilFailure(1045));
    }

    private static function callsUntilFailure(int $code): int
    {
        $calls = 0;
        try {
            Database::retry(static function () use (&$calls, $code): never {
                $calls++;
                throw new \PDOException('Sin conexión', $code);
            });
        } catch (\PDOException $error) {
            self::assertSame($code, $error->getCode());
        }

        return $calls;
    }
}
