<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\ExpeditionRules;

final class Expedition extends Model
{
    private const string SELECT = 'SELECT e.id, e.user_id, e.route_id, e.status, e.confidence, e.current_stop, e.map_json, e.perks_json, e.xp_json,
            e.started_at, e.ended_at, r.name AS route_name
        FROM expeditions e LEFT JOIN routes r ON r.id = e.route_id';

    /** Serializa las acciones de una misma persona: evita dos expediciones o dos compras a la vez. */
    public function lockUser(int $userId): void
    {
        $this->fetchOne('SELECT id FROM users WHERE id = :id FOR UPDATE', ['id' => $userId]);
    }

    /**
     * @param array{stops: list<array<string, mixed>>, pool: list<int>} $map
     * @param array<string, mixed> $perks
     */
    public function create(int $userId, int $routeId, array $map, array $perks, int $confidence): int
    {
        $this->query(
            'INSERT INTO expeditions (user_id, route_id, confidence, map_json, perks_json, xp_json) VALUES (:user_id, :route_id, :confidence, :map, :perks, "{}")',
            ['user_id' => $userId, 'route_id' => $routeId, 'confidence' => $confidence, 'map' => self::encode($map), 'perks' => self::encode($perks)],
        );

        return (int) $this->db->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function findForUser(int $id, int $userId): ?array
    {
        return self::hydrate($this->fetchOne(self::SELECT . ' WHERE e.id = :id AND e.user_id = :user_id', ['id' => $id, 'user_id' => $userId]));
    }

    /** @return array<string, mixed>|null */
    public function lockForUser(int $id, int $userId): ?array
    {
        // Sin JOIN: así solo se bloquea esta fila, también en MariaDB.
        return self::hydrate($this->fetchOne(
            'SELECT id, user_id, route_id, status, confidence, current_stop, map_json, perks_json, xp_json, started_at, ended_at
             FROM expeditions WHERE id = :id AND user_id = :user_id FOR UPDATE',
            ['id' => $id, 'user_id' => $userId],
        ));
    }

    public function findActiveId(int $userId, int $routeId): ?int
    {
        $row = $this->fetchOne('SELECT id FROM expeditions WHERE user_id = :user_id AND route_id = :route_id AND status = "active" ORDER BY id DESC LIMIT 1', ['user_id' => $userId, 'route_id' => $routeId]);

        return $row === null ? null : (int) $row['id'];
    }

    /** @return array<string, int> Experiencia ganada en todas las expediciones, por rama */
    public function experience(int $userId): array
    {
        $total = [];
        foreach ($this->fetchAll('SELECT xp_json FROM expeditions WHERE user_id = :user_id', ['user_id' => $userId]) as $row) {
            $total = ExpeditionRules::addExperience($total, self::decode($row['xp_json']));
        }

        return $total;
    }

    /** @return array{finished: int, won: int} Las abandonadas no cuentan */
    public function totals(int $userId): array
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS finished, COALESCE(SUM(status = "won"), 0) AS won FROM expeditions WHERE user_id = :user_id AND status IN ("won", "lost")', ['user_id' => $userId]);

        return ['finished' => (int) ($row['finished'] ?? 0), 'won' => (int) ($row['won'] ?? 0)];
    }

    /** @return list<array<string, mixed>> Expediciones terminadas, de la más reciente a la más antigua */
    public function finishedByRoute(int $userId, int $routeId, int $limit = 10): array
    {
        return array_values(array_filter(array_map(self::hydrate(...), $this->fetchAll(
            self::SELECT . ' WHERE e.user_id = :user_id AND e.route_id = :route_id AND e.status <> "active" ORDER BY e.id DESC LIMIT :limit',
            ['user_id' => $userId, 'route_id' => $routeId, 'limit' => $limit],
        ))));
    }

    /** @return list<array<string, mixed>> Todas las expediciones de una persona en una ruta, también la que está en curso */
    public function listByRoute(int $userId, int $routeId, int $limit = 20): array
    {
        return array_values(array_filter(array_map(self::hydrate(...), $this->fetchAll(
            self::SELECT . ' WHERE e.user_id = :user_id AND e.route_id = :route_id ORDER BY e.id DESC LIMIT :limit',
            ['user_id' => $userId, 'route_id' => $routeId, 'limit' => $limit],
        ))));
    }

    /** @param array<string, mixed> $expedition */
    public function save(array $expedition): void
    {
        $this->query(
            'UPDATE expeditions SET status = :status, confidence = :confidence, current_stop = :stop, map_json = :map, perks_json = :perks, xp_json = :xp,
                    ended_at = IF(:ended, COALESCE(ended_at, NOW()), NULL)
             WHERE id = :id',
            [
                'status' => $expedition['status'],
                'confidence' => (int) $expedition['confidence'],
                'stop' => (int) $expedition['current_stop'],
                'map' => self::encode($expedition['map']),
                'perks' => self::encode($expedition['perks']),
                'xp' => self::encode((object) $expedition['xp']),
                'ended' => $expedition['status'] !== 'active',
                'id' => (int) $expedition['id'],
            ],
        );
    }

    private static function encode(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed>|null $row
     * @return array<string, mixed>|null
     */
    private static function hydrate(?array $row): ?array
    {
        if ($row === null) {
            return null;
        }
        foreach (['id', 'user_id', 'confidence', 'current_stop'] as $key) {
            $row[$key] = (int) $row[$key];
        }
        $row['map'] = self::decode($row['map_json']);
        $row['perks'] = self::decode($row['perks_json']);
        $row['xp'] = self::decode($row['xp_json']);
        unset($row['map_json'], $row['perks_json'], $row['xp_json']);

        return $row;
    }
}
