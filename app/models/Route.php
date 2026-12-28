<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Route extends Model
{
    private const string SELECT = 'SELECT id, name, description, instructor_id, mode, scenarios_json, assigned_groups, start_date, end_date, active, created_at FROM routes';

    /** @return list<array<string, mixed>> */
    public function listAll(): array
    {
        return array_map(self::hydrate(...), $this->fetchAll(self::SELECT . ' ORDER BY created_at DESC, id DESC'));
    }

    /** @return list<array<string, mixed>> */
    public function listByInstructor(int $instructorId): array
    {
        return array_map(self::hydrate(...), $this->fetchAll(self::SELECT . ' WHERE instructor_id = :id ORDER BY created_at DESC, id DESC', ['id' => $instructorId]));
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $row = $this->fetchOne(self::SELECT . ' WHERE id = :id', ['id' => $id]);

        return $row === null ? null : self::hydrate($row);
    }

    /** @return array<string, mixed>|null Administración gestiona todas las rutas; cada instructor, las suyas */
    public function findManageable(int $id, int $userId, string $role): ?array
    {
        $route = $this->findById($id);

        return $route !== null && ($role === 'admin' || (int) $route['instructor_id'] === $userId) ? $route : null;
    }

    /**
     * Rutas vigentes para la ficha. Una ruta sin fichas asignadas es para todos.
     *
     * @return list<array<string, mixed>>
     */
    public function listForLearnerByFicha(string $ficha): array
    {
        $routes = array_map(self::hydrate(...), $this->fetchAll(
            self::SELECT . ' WHERE active = 1 AND (start_date IS NULL OR start_date <= CURDATE()) AND (end_date IS NULL OR end_date >= CURDATE())
             ORDER BY created_at DESC, id DESC',
        ));

        return array_values(array_filter($routes, static fn(array $r): bool => $r['groups'] === [] || ($ficha !== '' && in_array($ficha, $r['groups'], true))));
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $this->query(
            'INSERT INTO routes (name, description, instructor_id, mode, scenarios_json, assigned_groups, start_date, end_date, active)
             VALUES (:name, :description, :instructor_id, :mode, :scenarios_json, :assigned_groups, :start_date, :end_date, 1)',
            [...self::values($data), 'instructor_id' => (int) $data['instructor_id']],
        );

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $this->query(
            'UPDATE routes SET name = :name, description = :description, mode = :mode, scenarios_json = :scenarios_json,
                    assigned_groups = :assigned_groups, start_date = :start_date, end_date = :end_date
             WHERE id = :id',
            [...self::values($data), 'id' => $id],
        );
    }

    public function removeScenarioFromAllRoutes(int $scenarioId): void
    {
        foreach ($this->listAll() as $route) {
            $remaining = array_values(array_diff($route['scenario_ids'], [$scenarioId]));
            if (count($remaining) !== count($route['scenario_ids'])) {
                $this->query('UPDATE routes SET scenarios_json = :ids WHERE id = :id', ['ids' => json_encode($remaining, JSON_THROW_ON_ERROR), 'id' => (int) $route['id']]);
            }
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private static function values(array $data): array
    {
        return [
            'name' => $data['name'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'mode' => $data['mode'] ?? 'lista',
            'scenarios_json' => json_encode($data['scenario_ids'], JSON_THROW_ON_ERROR),
            'assigned_groups' => json_encode($data['groups'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'start_date' => $data['start_date'] !== '' ? $data['start_date'] : null,
            'end_date' => $data['end_date'] !== '' ? $data['end_date'] : null,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function hydrate(array $row): array
    {
        $row['scenario_ids'] = array_values(array_map(intval(...), self::decode($row['scenarios_json'])));
        $row['groups'] = array_values(array_map(strval(...), self::decode($row['assigned_groups'])));
        unset($row['scenarios_json'], $row['assigned_groups']);

        return $row;
    }
}
