<?php

declare(strict_types=1);

namespace Tests;

use App\Core\Database;
use App\Models\SystemSetting;
use App\Models\User;
use PHPUnit\Framework\TestCase;

/** Cada prueba corre dentro de una transacción que se revierte al terminar. */
abstract class DatabaseTestCase extends TestCase
{
    private static int $sequence = 0;

    protected function setUp(): void
    {
        SystemSetting::clearMemory();
        Database::getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $db = Database::getConnection();
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        SystemSetting::clearMemory();
    }

    /** @param array<string, mixed> $data */
    protected function createUser(array $data = []): int
    {
        $n = ++self::$sequence;

        return (new User())->create([
            'name' => "Persona {$n}", 'email' => "persona{$n}@example.test", 'password' => 'sin-uso', 'role' => 'aprendiz', ...$data,
        ]);
    }

    /** @param list<mixed>|null $steps */
    protected function createScenario(?array $steps = null, string $area = 'salud', string $difficulty = 'basico'): int
    {
        $this->execute(
            'INSERT INTO scenarios (title, description, area, difficulty, steps_json) VALUES (?, "Descripción", ?, ?, ?)',
            ['Escenario de prueba', $area, $difficulty, json_encode($steps ?? self::steps(), JSON_THROW_ON_ERROR)],
        );

        return (int) Database::getConnection()->lastInsertId();
    }

    protected function createProgram(int $instructorId, bool $withSkills = true): int
    {
        $this->execute('INSERT INTO programs (instructor_id, title, sector, status) VALUES (?, "Programa de prueba", "salud", "completed")', [$instructorId]);
        $id = (int) Database::getConnection()->lastInsertId();
        foreach ($withSkills ? ['Comunicación Efectiva', 'Liderazgo', 'Empatía'] : [] as $skill) {
            $this->execute('INSERT INTO program_soft_skills (program_id, soft_skill_name, criteria_json, description) VALUES (?, ?, "[]", "Descripción")', [$id, $skill]);
        }

        return $id;
    }

    /** @param list<mixed> $params */
    protected function execute(string $sql, array $params = []): void
    {
        Database::getConnection()->prepare($sql)->execute($params);
    }

    /** @param list<mixed> $params */
    protected function value(string $sql, array $params = []): mixed
    {
        $statement = Database::getConnection()->prepare($sql);
        $statement->execute($params);

        return $statement->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    protected static function steps(): array
    {
        $options = [
            ['text' => 'Buena', 'scores' => ['Comunicacion' => 10, 'liderazgo' => 5], 'feedbackText' => 'Escuchaste primero.'],
            ['text' => 'Regular', 'scores' => ['Comunicacion' => 4, 'liderazgo' => 2]],
            ['text' => 'Mala', 'scores' => ['Comunicacion' => -5, 'liderazgo' => 0]],
        ];

        return [
            ['text' => 'Situación 1', 'options' => $options],
            ['text' => 'Situación 2', 'options' => $options],
            ['text' => 'Situación 3', 'options' => $options],
        ];
    }
}
