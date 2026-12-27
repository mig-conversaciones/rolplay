<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class InstructorReport extends Model
{
    /** Resumen por aprendiz. Los promedios son sobre 100 y solo cuentan partidas terminadas. */
    private const string LEARNERS = 'SELECT u.id AS user_id, u.name, u.email, u.ficha,
            COUNT(s.id) AS total_sessions,
            COALESCE(SUM(s.status = "completed"), 0) AS completed_sessions,
            ROUND(AVG(s.score_percent), 1) AS average_score,
            ROUND(MAX(s.score_percent), 1) AS best_score,
            COALESCE(MAX(us.total_points), 0) AS total_points,
            COALESCE(MAX(us.achievements_unlocked), 0) AS achievements_count
        FROM users u
        LEFT JOIN sessions s ON s.user_id = u.id
        LEFT JOIN user_stats us ON us.user_id = u.id
        WHERE u.role = "aprendiz" AND u.active = 1';
    private const string GROUP = ' GROUP BY u.id, u.name, u.email, u.ficha';

    /** @return array<string, mixed> */
    public function platformSummary(): array
    {
        return $this->fetchOne(
            'SELECT (SELECT COUNT(*) FROM users WHERE role = "aprendiz" AND active = 1) AS total_learners,
                    COUNT(*) AS total_sessions, COALESCE(SUM(status = "completed"), 0) AS completed_sessions,
                    ROUND(AVG(score_percent), 1) AS average_score
             FROM sessions',
        ) ?? [];
    }

    /** @return list<array<string, mixed>> */
    public function learnerPerformance(int $limit, string $ficha = ''): array
    {
        [$filter, $params] = self::fichaFilter($ficha);

        return $this->fetchAll(self::LEARNERS . $filter . self::GROUP . ' ORDER BY total_points DESC, average_score DESC, u.name LIMIT :limit', [...$params, 'limit' => $limit]);
    }

    /** @return array<string, mixed>|null */
    public function learnerSummary(int $userId): ?array
    {
        return $this->fetchOne(self::LEARNERS . ' AND u.id = :id' . self::GROUP, ['id' => $userId]);
    }

    /** @return array<string, float> Promedio sobre 100 por competencia */
    public function learnerSkills(int $userId): array
    {
        $values = [];
        foreach ($this->fetchAll('SELECT skills_percent_json FROM sessions WHERE user_id = :id AND skills_percent_json IS NOT NULL', ['id' => $userId]) as $row) {
            foreach (self::decode($row['skills_percent_json']) as $skill => $percent) {
                $values[$skill][] = (float) $percent;
            }
        }

        return array_map(static fn(array $v): float => round(array_sum($v) / count($v), 1), $values);
    }

    /** @return list<array<string, mixed>> */
    public function lowPerformanceAlerts(int $minSessions, float $maxAverage, int $limit, string $ficha = ''): array
    {
        [$filter, $params] = self::fichaFilter($ficha);

        return $this->fetchAll(
            self::LEARNERS . $filter . self::GROUP . ' HAVING completed_sessions >= :min AND average_score <= :max ORDER BY average_score, u.name LIMIT :limit',
            [...$params, 'min' => $minSessions, 'max' => (string) $maxAverage, 'limit' => $limit],
        );
    }

    /** @return list<array<string, mixed>> */
    public function scenarioPerformance(int $limit, string $area = ''): array
    {
        return $this->fetchAll(
            'SELECT sc.id, sc.title, sc.area, sc.difficulty, COUNT(s.id) AS sessions_count,
                    COALESCE(SUM(s.status = "completed"), 0) AS completed_count, ROUND(AVG(s.score_percent), 1) AS avg_score
             FROM scenarios sc LEFT JOIN sessions s ON s.scenario_id = sc.id
             WHERE sc.is_active = 1' . ($area === '' ? '' : ' AND sc.area = :area') . '
             GROUP BY sc.id, sc.title, sc.area, sc.difficulty
             ORDER BY sessions_count DESC, sc.title LIMIT :limit',
            [...($area === '' ? [] : ['area' => $area]), 'limit' => $limit],
        );
    }

    /** @return list<string> */
    public function availableFichas(): array
    {
        return array_column($this->fetchAll('SELECT DISTINCT ficha FROM users WHERE role = "aprendiz" AND ficha <> "" ORDER BY ficha'), 'ficha');
    }

    /** @return list<string> */
    public function availableAreas(): array
    {
        return array_column($this->fetchAll('SELECT DISTINCT area FROM scenarios WHERE is_active = 1 AND area <> "" ORDER BY area'), 'area');
    }

    /** @return array{0: string, 1: array<string, string>} */
    private static function fichaFilter(string $ficha): array
    {
        return $ficha === '' ? ['', []] : [' AND u.ficha = :ficha', ['ficha' => $ficha]];
    }
}
