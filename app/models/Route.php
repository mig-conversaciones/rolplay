<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Route extends Model
{
    public function listAll(): array
    {
        $rows = $this->fetchAll(
            'SELECT id, name, description, instructor_id, scenarios_json, assigned_groups, start_date, end_date, active, created_at
             FROM routes
             ORDER BY created_at DESC'
        );

        foreach ($rows as &$row) {
            $row = $this->normalizeRouteRow($row);
        }
        unset($row);

        return $rows;
    }

    public function listByInstructor(int $instructorId): array
    {
        $rows = $this->fetchAll(
            'SELECT id, name, description, instructor_id, scenarios_json, assigned_groups, start_date, end_date, active, created_at
             FROM routes
             WHERE instructor_id = :instructor_id
             ORDER BY created_at DESC',
            ['instructor_id' => $instructorId]
        );

        foreach ($rows as &$row) {
            $row = $this->normalizeRouteRow($row);
        }
        unset($row);

        return $rows;
    }

    public function findById(int $routeId): ?array
    {
        $row = $this->fetchOne(
            'SELECT id, name, description, instructor_id, scenarios_json, assigned_groups, start_date, end_date, active, created_at
             FROM routes
             WHERE id = :id
             LIMIT 1',
            ['id' => $routeId]
        );

        return $row ? $this->normalizeRouteRow($row) : null;
    }

    public function findByIdForInstructor(int $routeId, int $instructorId): ?array
    {
        $row = $this->fetchOne(
            'SELECT id, name, description, scenarios_json, assigned_groups, start_date, end_date, active, created_at
             FROM routes
             WHERE id = :id AND instructor_id = :instructor_id
             LIMIT 1',
            [
                'id' => $routeId,
                'instructor_id' => $instructorId,
            ]
        );

        return $row ? $this->normalizeRouteRow($row) : null;
    }

    public function findActiveById(int $routeId): ?array
    {
        $row = $this->fetchOne(
            'SELECT id, name, description, instructor_id, scenarios_json, assigned_groups, start_date, end_date, active, created_at
             FROM routes
             WHERE id = :id AND active = 1
             LIMIT 1',
            ['id' => $routeId]
        );

        return $row ? $this->normalizeRouteRow($row) : null;
    }

    public function findAvailableByIdForLearner(int $routeId): ?array
    {
        $row = $this->fetchOne(
            'SELECT id, name, description, instructor_id, scenarios_json, assigned_groups, start_date, end_date, active, created_at
             FROM routes
             WHERE id = :id
               AND active = 1
               AND (start_date IS NULL OR start_date <= CURDATE())
               AND (end_date IS NULL OR end_date >= CURDATE())
             LIMIT 1',
            ['id' => $routeId]
        );

        return $row ? $this->normalizeRouteRow($row) : null;
    }

    public function listForLearnerByFicha(string $ficha): array
    {
        $ficha = trim($ficha);
        if ($ficha === '') {
            return [];
        }

        $rows = $this->fetchAll(
            'SELECT id, name, description, scenarios_json, assigned_groups, start_date, end_date, active, created_at
             FROM routes
             WHERE active = 1
               AND (start_date IS NULL OR start_date <= CURDATE())
               AND (end_date IS NULL OR end_date >= CURDATE())
             ORDER BY created_at DESC'
        );

        $filtered = [];
        foreach ($rows as $row) {
            $normalized = $this->normalizeRouteRow($row);
            $groups = $normalized['groups'] ?? [];

            // Si no hay grupos asignados, la ruta es visible para todos.
            if (empty($groups) || in_array($ficha, array_map('strval', $groups), true)) {
                $filtered[] = $normalized;
            }
        }

        return $filtered;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO routes (name, description, instructor_id, scenarios_json, assigned_groups, start_date, end_date, active, created_at, updated_at)
                VALUES (:name, :description, :instructor_id, :scenarios_json, :assigned_groups, :start_date, :end_date, 1, NOW(), NOW())';

        $this->query($sql, [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'instructor_id' => $data['instructor_id'],
            'scenarios_json' => json_encode(array_values($data['scenario_ids'] ?? []), JSON_UNESCAPED_UNICODE),
            'assigned_groups' => json_encode(array_values($data['groups'] ?? []), JSON_UNESCAPED_UNICODE),
            'start_date' => $data['start_date'] ?: null,
            'end_date' => $data['end_date'] ?: null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $routeId, array $data): bool
    {
        $sql = 'UPDATE routes
                SET name = :name,
                    description = :description,
                    scenarios_json = :scenarios_json,
                    assigned_groups = :assigned_groups,
                    start_date = :start_date,
                    end_date = :end_date,
                    updated_at = NOW()
                WHERE id = :id';

        $this->query($sql, [
            'id' => $routeId,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'scenarios_json' => json_encode(array_values($data['scenario_ids'] ?? []), JSON_UNESCAPED_UNICODE),
            'assigned_groups' => json_encode(array_values($data['groups'] ?? []), JSON_UNESCAPED_UNICODE),
            'start_date' => $data['start_date'] ?: null,
            'end_date' => $data['end_date'] ?: null,
        ]);

        return true;
    }

    public function removeScenarioFromAllRoutes(int $scenarioId): void
    {
        $rows = $this->fetchAll('SELECT id, scenarios_json FROM routes');

        foreach ($rows as $row) {
            $routeId = (int) ($row['id'] ?? 0);
            if ($routeId <= 0) {
                continue;
            }

            $scenarioIds = $this->decodeJsonArray((string) ($row['scenarios_json'] ?? '[]'));
            $filtered = array_values(array_filter(
                array_map('intval', $scenarioIds),
                static fn (int $id): bool => $id > 0 && $id !== $scenarioId
            ));

            if (count($filtered) === count($scenarioIds)) {
                continue;
            }

            $this->query(
                'UPDATE routes SET scenarios_json = :scenarios_json, updated_at = NOW() WHERE id = :id',
                [
                    'id' => $routeId,
                    'scenarios_json' => json_encode($filtered, JSON_UNESCAPED_UNICODE),
                ]
            );
        }
    }

    private function decodeJsonArray(string $json): array
    {
        $decoded = json_decode($json, true);
        return is_array($decoded) ? array_values($decoded) : [];
    }

    private function normalizeRouteRow(array $row): array
    {
        $row['scenario_ids'] = $this->decodeJsonArray($row['scenarios_json'] ?? '[]');
        $row['groups'] = $this->decodeJsonArray($row['assigned_groups'] ?? '[]');
        unset($row['scenarios_json'], $row['assigned_groups']);

        return $row;
    }
}
