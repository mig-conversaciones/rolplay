<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\SkillName;

final class Scenario extends Model
{
    private const string SUMMARY = 'id, program_id, title, description, area, difficulty, estimated_duration, is_ai_generated, is_active, created_at';

    /**
     * Unifica los dos formatos guardados: {"steps": [...]} con "situation/impact" y lista con "text/scores".
     *
     * @return list<array{text: string, feedbackText: string, options: list<array{text: string, scores: array<string, int>, feedbackText: string}>}>
     */
    public static function normalizeStepsPayload(mixed $raw): array
    {
        $steps = is_array($raw) ? ($raw['steps'] ?? $raw) : [];
        $normalized = [];

        foreach (is_array($steps) ? $steps : [] as $step) {
            if (!is_array($step)) {
                continue;
            }

            $options = [];
            foreach (is_array($step['options'] ?? null) ? $step['options'] : [] as $option) {
                if (!is_array($option)) {
                    continue;
                }
                $impact = $option['scores'] ?? $option['impact'] ?? [];
                $scores = [];
                foreach (is_array($impact) ? $impact : [] as $skill => $points) {
                    if (is_numeric($points)) {
                        $scores[SkillName::canonical((string) $skill)] = (int) $points;
                    }
                }
                $options[] = [
                    'text' => self::text($option['text'] ?? ''),
                    'scores' => $scores,
                    'feedbackText' => self::text($option['feedbackText'] ?? $option['feedback_text'] ?? ''),
                ];
            }

            $normalized[] = [
                'text' => self::text($step['text'] ?? $step['situation'] ?? $step['context'] ?? ''),
                'feedbackText' => self::text($step['feedbackText'] ?? $step['feedback_text'] ?? ''),
                'options' => $options,
            ];
        }

        return $normalized;
    }

    /** @return list<array<string, mixed>> */
    public function listActive(): array
    {
        return $this->fetchAll('SELECT ' . self::SUMMARY . ' FROM scenarios WHERE is_active = 1 ORDER BY id DESC');
    }

    /** @return list<array<string, mixed>> */
    public function listAll(): array
    {
        return $this->fetchAll('SELECT ' . self::SUMMARY . ' FROM scenarios ORDER BY created_at DESC, id DESC');
    }

    /** @return list<array<string, mixed>> */
    public function listByProgram(int $programId): array
    {
        return $this->fetchAll('SELECT ' . self::SUMMARY . ' FROM scenarios WHERE program_id = :id ORDER BY created_at DESC, id DESC', ['id' => $programId]);
    }

    /** @return array<string, mixed>|null */
    public function findActiveById(int $id): ?array
    {
        $scenario = $this->findById($id);

        return $scenario !== null && (bool) $scenario['is_active'] ? $scenario : null;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $row = $this->fetchOne('SELECT ' . self::SUMMARY . ', steps_json FROM scenarios WHERE id = :id', ['id' => $id]);
        if ($row === null) {
            return null;
        }
        $row['steps'] = self::normalizeStepsPayload(self::decode($row['steps_json']));
        unset($row['steps_json']);

        return $row;
    }

    /**
     * @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    public function listActiveByIds(array $ids): array
    {
        $map = $this->findSummariesByIds($ids);
        $ordered = array_map(static fn(int $id): ?array => $map[$id] ?? null, $ids);

        return array_values(array_filter($ordered, static fn(?array $s): bool => $s !== null && (bool) $s['is_active']));
    }

    /**
     * @param list<int> $ids
     * @return array<int, array<string, mixed>>
     */
    public function findSummariesByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marks = implode(', ', array_fill(0, count($ids), '?'));

        return array_column($this->fetchAll('SELECT ' . self::SUMMARY . " FROM scenarios WHERE id IN ({$marks})", $ids), null, 'id');
    }

    public function updateStatus(int $id, bool $active): void
    {
        $this->query('UPDATE scenarios SET is_active = :active WHERE id = :id', ['active' => $active, 'id' => $id]);
    }

    /** @param array{title: string, description: string, area: string, difficulty: string, steps: list<mixed>} $scenario */
    public function createFromAI(int $programId, array $scenario): int
    {
        $this->query(
            'INSERT INTO scenarios (program_id, title, description, area, difficulty, steps_json, is_ai_generated, is_active)
             VALUES (:program_id, :title, :description, :area, :difficulty, :steps, 1, 1)',
            [
                ...$scenario,
                'program_id' => $programId,
                'steps' => json_encode($scenario['steps'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ],
        );

        return (int) $this->db->lastInsertId();
    }

    public function deleteByProgramId(int $programId): void
    {
        $this->query('DELETE FROM scenarios WHERE program_id = :id', ['id' => $programId]);
    }

    public function deleteById(int $id): void
    {
        $this->query('DELETE FROM scenarios WHERE id = :id', ['id' => $id]);
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
