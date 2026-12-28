<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Seguimiento de una ruta en modo Expedición. Solo cuenta a aprendices con la cuenta activa. */
final class ExpeditionReport extends Model
{
    private const string LEARNER = 'SELECT u.id AS user_id, u.name, u.ficha,
            COUNT(e.id) AS attempts,
            COALESCE(SUM(e.status = "won"), 0) AS won,
            COALESCE(SUM(e.status = "lost"), 0) AS lost,
            COALESCE(SUM(e.status = "active"), 0) AS active,
            MAX(e.current_stop) + 1 AS furthest_stop,
            MAX(e.started_at) AS last_started';
    private const string GROUP = ' GROUP BY u.id, u.name, u.ficha';
    private const string CASES = ' FROM sessions s
        JOIN expeditions e ON e.id = s.expedition_id
        JOIN users u ON u.id = e.user_id
        LEFT JOIN scenarios sc ON sc.id = s.scenario_id
        WHERE e.route_id = :route AND s.status = "completed" AND u.role = "aprendiz" AND u.active = 1';
    private const array PLAYED = ['si' => ' HAVING attempts > 0', 'no' => ' HAVING attempts = 0'];

    /**
     * @param array<string, mixed> $route
     * @return array{learners: int, players: int, won: int, lost: int, active: int}
     */
    public function summary(array $route, string $ficha = ''): array
    {
        [$from, $params] = self::learnersOf($route, $ficha);
        $row = $this->fetchOne(
            'SELECT COUNT(DISTINCT u.id) AS learners, COUNT(DISTINCT e.user_id) AS players, COALESCE(SUM(e.status = "won"), 0) AS won,
                    COALESCE(SUM(e.status = "lost"), 0) AS lost, COALESCE(SUM(e.status = "active"), 0) AS active' . $from,
            $params,
        ) ?? [];

        return [
            'learners' => (int) $row['learners'], 'players' => (int) $row['players'],
            'won' => (int) $row['won'], 'lost' => (int) $row['lost'], 'active' => (int) $row['active'],
        ];
    }

    /**
     * @param array<string, mixed> $route
     * @return list<array<string, mixed>> Primero quienes jugaron hace menos
     */
    public function learners(array $route, string $ficha, string $played, int $page, int $perPage): array
    {
        [$from, $params] = self::learnersOf($route, $ficha);

        return $this->fetchAll(
            self::LEARNER . $from . self::GROUP . (self::PLAYED[$played] ?? '') . ' ORDER BY last_started DESC, u.name, u.id LIMIT :limit OFFSET :offset',
            [...$params, 'limit' => $perPage, 'offset' => ($page - 1) * $perPage],
        );
    }

    /** @param array<string, mixed> $route */
    public function countLearners(array $route, string $ficha, string $played): int
    {
        [$from, $params] = self::learnersOf($route, $ficha);
        $row = $this->fetchOne('SELECT COUNT(*) AS total FROM (SELECT u.id, COUNT(e.id) AS attempts' . $from . ' GROUP BY u.id' . (self::PLAYED[$played] ?? '') . ') t', $params);

        return (int) ($row['total'] ?? 0);
    }

    /**
     * @param array<string, mixed> $route
     * @return array<string, mixed>|null Null si la ruta no es para esa persona y tampoco la jugó
     */
    public function learner(array $route, int $userId): ?array
    {
        [$from, $params] = self::learnersOf($route, '');

        return $this->fetchOne(self::LEARNER . $from . ' AND u.id = :user' . self::GROUP, [...$params, 'user' => $userId]);
    }

    /**
     * Terminaron dos o más expediciones y aún no superan ninguna.
     *
     * @param array<string, mixed> $route
     * @return list<array<string, mixed>>
     */
    public function needSupport(array $route, string $ficha, int $limit = 10): array
    {
        [$from, $params] = self::learnersOf($route, $ficha);

        return $this->fetchAll(self::LEARNER . $from . self::GROUP . ' HAVING won = 0 AND lost >= 2 ORDER BY lost DESC, u.name LIMIT :limit', [...$params, 'limit' => $limit]);
    }

    /** @return list<array{skill: string, average: float, cases: int}> De la más baja a la más alta */
    public function skills(int $routeId, string $ficha = '', ?int $userId = null): array
    {
        [$filter, $params] = self::caseFilter($routeId, $ficha, $userId);
        $values = [];
        foreach ($this->fetchAll('SELECT s.skills_percent_json' . self::CASES . $filter, $params) as $row) {
            foreach (self::decode($row['skills_percent_json']) as $skill => $percent) {
                $values[(string) $skill][] = (float) $percent;
            }
        }
        $skills = [];
        foreach ($values as $skill => $list) {
            $skills[] = ['skill' => (string) $skill, 'average' => round(array_sum($list) / count($list), 1), 'cases' => count($list)];
        }
        usort($skills, static fn(array $a, array $b): int => $a['average'] <=> $b['average']);

        return $skills;
    }

    /** @return list<array<string, mixed>> Casos de la ruta con el promedio más bajo */
    public function hardestCases(int $routeId, string $ficha = '', int $limit = 5): array
    {
        [$filter, $params] = self::caseFilter($routeId, $ficha, null);

        return $this->fetchAll(
            'SELECT sc.id, sc.title, sc.area, sc.difficulty, COUNT(*) AS plays, ROUND(AVG(s.score_percent), 1) AS average' . self::CASES . $filter . '
                AND sc.id IS NOT NULL GROUP BY sc.id, sc.title, sc.area, sc.difficulty ORDER BY average, plays DESC, sc.title LIMIT :limit',
            [...$params, 'limit' => $limit],
        );
    }

    /**
     * @param array<string, mixed> $route
     * @return list<string> Fichas de quienes tienen o jugaron la ruta
     */
    public function fichas(array $route): array
    {
        [$from, $params] = self::learnersOf($route, '');

        return array_column($this->fetchAll('SELECT DISTINCT u.ficha' . $from . ' AND u.ficha <> "" ORDER BY u.ficha', $params), 'ficha');
    }

    /**
     * Aprendices a quienes se asignó la ruta y quienes la jugaron, aunque después cambiaran de ficha.
     *
     * @param array<string, mixed> $route
     * @return array{0: string, 1: array<string, int|string>}
     */
    private static function learnersOf(array $route, string $ficha): array
    {
        $params = ['route' => (int) $route['id']];
        $names = [];
        foreach ($route['groups'] as $i => $group) {
            $names[] = ":group{$i}";
            $params["group{$i}"] = $group;
        }
        $sql = ' FROM users u LEFT JOIN expeditions e ON e.user_id = u.id AND e.route_id = :route WHERE u.role = "aprendiz" AND u.active = 1'
            . ($names === [] ? '' : ' AND (e.id IS NOT NULL OR u.ficha IN (' . implode(', ', $names) . '))');
        if ($ficha !== '') {
            $sql .= ' AND u.ficha = :ficha';
            $params['ficha'] = $ficha;
        }

        return [$sql, $params];
    }

    /** @return array{0: string, 1: array<string, int|string>} */
    private static function caseFilter(int $routeId, string $ficha, ?int $userId): array
    {
        $sql = '';
        $params = ['route' => $routeId];
        if ($ficha !== '') {
            $sql .= ' AND u.ficha = :ficha';
            $params['ficha'] = $ficha;
        }
        if ($userId !== null) {
            $sql .= ' AND u.id = :user';
            $params['user'] = $userId;
        }

        return [$sql, $params];
    }
}
