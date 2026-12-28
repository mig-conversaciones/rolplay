<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class GameSession extends Model
{
    private const string COLUMNS = 's.id, s.user_id, s.scenario_id, s.program_id, s.started_at, s.completed_at,
        s.final_score, s.score_percent, s.decisions_count, s.completion_percentage, s.scores_json, s.context_json,
        s.is_dynamic, s.current_stage, s.stage1_json, s.stage2_json, s.stage3_json, s.status,
        s.skills_percent_json, s.expedition_id';

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $this->query(
            'INSERT INTO sessions (user_id, scenario_id, program_id, is_dynamic, current_stage, stage1_json, context_json, status, expedition_id, scores_json, started_at)
             VALUES (:user_id, :scenario_id, :program_id, :is_dynamic, :current_stage, :stage1_json, :context_json, :status, :expedition_id, :scores_json, NOW())',
            [
                'user_id' => (int) $data['user_id'],
                'scenario_id' => $data['scenario_id'] ?? null,
                'program_id' => $data['program_id'] ?? null,
                'is_dynamic' => (bool) ($data['is_dynamic'] ?? false),
                'current_stage' => (int) ($data['current_stage'] ?? 0),
                'stage1_json' => $data['stage1_json'] ?? null,
                'context_json' => $data['context_json'] ?? null,
                'status' => $data['status'] ?? 'in_progress',
                'expedition_id' => $data['expedition_id'] ?? null,
                'scores_json' => '{}',
            ],
        );

        return (int) $this->db->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function findByIdForUser(int $sessionId, int $userId): ?array
    {
        $row = $this->fetchOne(
            'SELECT ' . self::COLUMNS . ', COALESCE(sc.title, p.title) AS scenario_title, sc.area, sc.difficulty, sc.description
             FROM sessions s
             LEFT JOIN scenarios sc ON sc.id = s.scenario_id
             LEFT JOIN programs p ON p.id = s.program_id
             WHERE s.id = :id AND s.user_id = :user_id',
            ['id' => $sessionId, 'user_id' => $userId],
        );

        return $row === null ? null : self::hydrate($row);
    }

    /** Bloquea la fila hasta el final de la transacción: dos envíos simultáneos se procesan uno tras otro.
     * @return array<string, mixed>|null */
    public function lockForUser(int $sessionId, int $userId): ?array
    {
        $row = $this->fetchOne(
            'SELECT ' . self::COLUMNS . ' FROM sessions s WHERE s.id = :id AND s.user_id = :user_id FOR UPDATE',
            ['id' => $sessionId, 'user_id' => $userId],
        );

        return $row === null ? null : self::hydrate($row);
    }

    /** @return array<string, mixed>|null */
    public function findResumable(int $userId, int $scenarioId): ?array
    {
        $row = $this->fetchOne(
            'SELECT ' . self::COLUMNS . '
             FROM sessions s
             WHERE s.user_id = :user_id AND s.scenario_id = :scenario_id AND s.status = "in_progress"
               AND s.context_json IS NOT NULL AND s.expedition_id IS NULL AND s.started_at > NOW() - INTERVAL 14 DAY
             ORDER BY s.id DESC LIMIT 1',
            ['user_id' => $userId, 'scenario_id' => $scenarioId],
        );

        return $row === null ? null : self::hydrate($row);
    }

    /** @param array<string, int> $scores */
    public function saveProgress(int $sessionId, array $scores, int $decisions, float $completion): void
    {
        $this->query(
            'UPDATE sessions
             SET scores_json = :scores, final_score = :final_score, decisions_count = :decisions, completion_percentage = :completion
             WHERE id = :id',
            [
                'scores' => json_encode((object) $scores, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'final_score' => array_sum($scores),
                'decisions' => $decisions,
                'completion' => (string) $completion,
                'id' => $sessionId,
            ],
        );
    }

    /** @param array<string, mixed> $context */
    public function saveContext(int $sessionId, array $context): void
    {
        $this->query('UPDATE sessions SET context_json = :context WHERE id = :id', [
            'context' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'id' => $sessionId,
        ]);
    }

    /**
     * Las partidas antiguas se leen sobre el escenario actual. Antes de editarlo, se les guarda el contenido que se jugó.
     *
     * @param list<array<string, mixed>> $steps
     */
    public function freezeLegacyContent(int $scenarioId, array $steps): void
    {
        $this->query(
            'UPDATE sessions SET context_json = :context WHERE scenario_id = :id AND is_dynamic = 0 AND status = "completed" AND context_json IS NULL',
            ['context' => json_encode(['steps' => $steps, 'closing' => ''], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'id' => $scenarioId],
        );
    }

    /** @param array<string, mixed> $content */
    public function saveStage(int $sessionId, int $stage, array $content, bool $makeCurrent = true): void
    {
        if (!in_array($stage, [1, 2, 3], true)) {
            throw new \InvalidArgumentException("Etapa inválida: {$stage}");
        }

        $this->query(
            "UPDATE sessions SET stage{$stage}_json = :content, current_stage = IF(:make_current, :stage, current_stage) WHERE id = :id",
            [
                'content' => json_encode($content, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'make_current' => $makeCurrent,
                'stage' => $stage,
                'id' => $sessionId,
            ],
        );
    }

    /**
     * Devuelve false si la sesión ya estaba cerrada.
     *
     * @param array<string, float> $skills
     */
    public function complete(int $sessionId, float $percent, array $skills): bool
    {
        return $this->query(
            'UPDATE sessions
             SET status = "completed", completion_percentage = 100, score_percent = :percent, skills_percent_json = :skills, completed_at = NOW()
             WHERE id = :id AND status <> "completed"',
            ['percent' => (string) $percent, 'skills' => json_encode((object) $skills, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'id' => $sessionId],
        )->rowCount() === 1;
    }

    public function deleteForUser(int $sessionId, int $userId): bool
    {
        return $this->query('DELETE FROM sessions WHERE id = :id AND user_id = :user_id', ['id' => $sessionId, 'user_id' => $userId])->rowCount() === 1;
    }

    /** @return list<array<string, mixed>> */
    public function historyByUser(int $userId, int $limit = 20, ?int $scenarioId = null): array
    {
        $params = ['user_id' => $userId, 'limit' => max(1, min(200, $limit))];
        $filter = '';
        if ($scenarioId !== null) {
            $filter = 'AND s.scenario_id = :scenario_id';
            $params['scenario_id'] = $scenarioId;
        }

        return array_map(self::hydrate(...), $this->fetchAll(
            "SELECT s.id, s.scenario_id, s.expedition_id, s.is_dynamic, s.program_id, s.status,
                    COALESCE(sc.title, p.title, 'Escenario dinámico') AS scenario_title,
                    COALESCE(sc.area, 'dinamico') AS area, COALESCE(sc.difficulty, 'dinamico') AS difficulty,
                    s.final_score, s.score_percent, s.decisions_count, s.completion_percentage, s.started_at, s.completed_at, s.scores_json
             FROM sessions s
             LEFT JOIN scenarios sc ON sc.id = s.scenario_id
             LEFT JOIN programs p ON p.id = s.program_id
             WHERE s.user_id = :user_id {$filter}
             ORDER BY s.started_at DESC, s.id DESC
             LIMIT :limit",
            $params,
        ));
    }

    /** @return array{total_sessions: int, completed_sessions: int, total_points: int, average_score: ?float, best_score: ?float, last_activity: ?string} */
    public function aggregateStatsByUser(int $userId): array
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total_sessions,
                    COALESCE(SUM(status = "completed"), 0) AS completed_sessions,
                    COALESCE(SUM(final_score), 0) AS total_points,
                    AVG(score_percent) AS average_score,
                    MAX(score_percent) AS best_score,
                    MAX(started_at) AS last_activity
             FROM sessions WHERE user_id = :user_id',
            ['user_id' => $userId],
        ) ?? [];

        return [
            'total_sessions' => (int) $row['total_sessions'],
            'completed_sessions' => (int) $row['completed_sessions'],
            'total_points' => (int) $row['total_points'],
            'average_score' => $row['average_score'] === null ? null : round((float) $row['average_score'], 1),
            'best_score' => $row['best_score'] === null ? null : (float) $row['best_score'],
            'last_activity' => $row['last_activity'],
        ];
    }

    /** @return list<int> */
    public function completedScenarioIdsByUser(int $userId): array
    {
        return array_map(static fn(array $r): int => (int) $r['scenario_id'], $this->fetchAll(
            'SELECT DISTINCT scenario_id FROM sessions
             WHERE user_id = :user_id AND scenario_id IS NOT NULL AND status = "completed"',
            ['user_id' => $userId],
        ));
    }

    /** @return array<int, int> Veces que la persona terminó cada escenario */
    public function timesCompletedByScenario(int $userId): array
    {
        return array_map(intval(...), array_column($this->fetchAll(
            'SELECT scenario_id, COUNT(*) AS times FROM sessions
             WHERE user_id = :user_id AND scenario_id IS NOT NULL AND status = "completed" GROUP BY scenario_id',
            ['user_id' => $userId],
        ), 'times', 'scenario_id'));
    }

    public function completedBefore(int $userId, int $scenarioId, int $sessionId): bool
    {
        return $this->fetchOne(
            'SELECT id FROM sessions WHERE user_id = :user_id AND scenario_id = :scenario_id AND status = "completed" AND id <> :id LIMIT 1',
            ['user_id' => $userId, 'scenario_id' => $scenarioId, 'id' => $sessionId],
        ) !== null;
    }

    /** @return array{total_sessions: int, completed_sessions: int, active_sessions: int, dynamic_sessions: int, avg_score: float} */
    public function getGlobalStats(): array
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total_sessions,
                    COALESCE(SUM(status = "completed"), 0) AS completed_sessions,
                    COALESCE(SUM(status <> "completed"), 0) AS active_sessions,
                    COALESCE(SUM(is_dynamic = 1), 0) AS dynamic_sessions,
                    COALESCE(AVG(score_percent), 0) AS avg_score
             FROM sessions',
        ) ?? [];

        return [
            'total_sessions' => (int) $row['total_sessions'],
            'completed_sessions' => (int) $row['completed_sessions'],
            'active_sessions' => (int) $row['active_sessions'],
            'dynamic_sessions' => (int) $row['dynamic_sessions'],
            'avg_score' => (float) $row['avg_score'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function hydrate(array $row): array
    {
        $row['scores'] = self::decode($row['scores_json'] ?? null);
        $row['context'] = self::decode($row['context_json'] ?? null);
        $row['skills_percent'] = self::decode($row['skills_percent_json'] ?? null);
        unset($row['scores_json'], $row['context_json'], $row['skills_percent_json']);

        return $row;
    }
}
