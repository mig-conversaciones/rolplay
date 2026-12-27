<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Decision extends Model
{
    /** @param array{session_id: int, stage: int, step_number: int, option_chosen: int, scores_impact: array<string, int>, feedback_type: string} $data */
    public function create(array $data): int
    {
        $this->query(
            'INSERT INTO decisions (session_id, stage, step_number, option_chosen, scores_impact, feedback_type, timestamp)
             VALUES (:session_id, :stage, :step_number, :option_chosen, :scores_impact, :feedback_type, NOW())',
            [...$data, 'scores_impact' => json_encode((object) $data['scores_impact'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)],
        );

        return (int) $this->db->lastInsertId();
    }

    public function countBySession(int $sessionId): int
    {
        return (int) ($this->fetchOne('SELECT COUNT(*) AS total FROM decisions WHERE session_id = :id', ['id' => $sessionId])['total'] ?? 0);
    }

    /** @return list<array<string, mixed>> */
    public function listBySession(int $sessionId): array
    {
        $rows = $this->fetchAll(
            'SELECT id, session_id, stage, step_number, option_chosen, scores_impact, feedback_type, timestamp
             FROM decisions
             WHERE session_id = :session_id
             ORDER BY stage ASC, step_number ASC, id ASC',
            ['session_id' => $sessionId],
        );

        return array_map(static fn(array $row): array => [...$row, 'scores_impact' => self::decode($row['scores_impact'])], $rows);
    }
}
