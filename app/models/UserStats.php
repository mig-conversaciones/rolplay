<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class UserStats extends Model
{
    /** Recalcula desde los datos de origen: repetirlo no suma puntos de más. */
    public function recalculateForUser(int $userId): void
    {
        $summary = $this->fetchOne(
            'SELECT COUNT(*) AS total, COALESCE(SUM(status = "completed"), 0) AS completed,
                    COALESCE(SUM(final_score), 0) AS points, COALESCE(AVG(score_percent), 0) AS average
             FROM sessions WHERE user_id = :id',
            ['id' => $userId],
        ) ?? [];
        $unlocked = $this->fetchOne(
            'SELECT COUNT(*) AS total, COALESCE(SUM(a.points), 0) AS points
             FROM user_achievements ua INNER JOIN achievements a ON a.id = ua.achievement_id WHERE ua.user_id = :id',
            ['id' => $userId],
        ) ?? [];

        $skills = [];
        $scenarioIds = [];
        foreach ($this->fetchAll('SELECT scenario_id, skills_percent_json FROM sessions WHERE user_id = :id AND status = "completed"', ['id' => $userId]) as $row) {
            foreach (self::decode($row['skills_percent_json']) as $skill => $percent) {
                $skills[$skill][] = (float) $percent;
            }
            if ($row['scenario_id'] !== null) {
                $scenarioIds[(int) $row['scenario_id']] = true;
            }
        }
        $averages = array_map(static fn(array $v): float => array_sum($v) / count($v), $skills);
        arsort($averages);
        $best = array_key_first($averages);

        $this->query(
            'INSERT INTO user_stats (user_id, total_sessions, completed_sessions, total_points, average_score, best_competence, achievements_unlocked, scenarios_completed_ids, last_activity)
             VALUES (:user_id, :total, :completed, :points, :average, :best, :unlocked, :ids, NOW())
             ON DUPLICATE KEY UPDATE total_sessions = VALUES(total_sessions), completed_sessions = VALUES(completed_sessions),
                total_points = VALUES(total_points), average_score = VALUES(average_score), best_competence = VALUES(best_competence),
                achievements_unlocked = VALUES(achievements_unlocked), scenarios_completed_ids = VALUES(scenarios_completed_ids), last_activity = NOW()',
            [
                'user_id' => $userId,
                'total' => (int) $summary['total'],
                'completed' => (int) $summary['completed'],
                'points' => (int) $summary['points'] + (int) $unlocked['points'],
                'average' => (string) round((float) $summary['average'], 2),
                'best' => $best === null ? null : mb_substr((string) $best, 0, 50),
                'unlocked' => (int) $unlocked['total'],
                'ids' => json_encode(array_keys($scenarioIds), JSON_THROW_ON_ERROR),
            ],
        );
    }
}
