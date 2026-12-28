<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Model;
use App\Models\Decision;
use App\Models\Scenario;
use App\Models\User;
use App\Models\UserStats;

/** Calcula el resultado sobre 100 de las partidas completadas antes de que existiera ese dato. */
final class LegacyScoreBackfill extends Model
{
    /** @return array{updated: int, skipped: int} */
    public function run(): array
    {
        $scenarios = new Scenario();
        $decisions = new Decision();
        $updated = $skipped = 0;

        foreach ($this->fetchAll('SELECT * FROM sessions WHERE status = "completed" AND score_percent IS NULL') as $session) {
            $steps = (bool) $session['is_dynamic']
                ? array_map(static fn(string $c): array => ['options' => self::decode($session[$c])['options'] ?? []], ['stage1_json', 'stage2_json', 'stage3_json'])
                : (self::decode($session['context_json'])['steps'] ?? $scenarios->findById((int) $session['scenario_id'])['steps'] ?? []);

            $answers = [];
            foreach ($decisions->listBySession((int) $session['id']) as $decision) {
                $options = $steps[(int) $decision['step_number'] - 1]['options'] ?? [];
                $chosen = (int) $decision['option_chosen'];
                // Solo cuenta si la decisión guardada coincide con la opción del escenario actual.
                if (isset($options[$chosen]) && self::matches($options[$chosen]['scores'] ?? [], $decision['scores_impact'])) {
                    $answers[] = ['options' => $options, 'chosen' => $chosen];
                }
            }
            if ($answers === []) {
                $skipped++;
                continue;
            }

            $this->query('UPDATE sessions SET score_percent = :percent, skills_percent_json = :skills WHERE id = :id', [
                'percent' => (string) ScoreCalculator::percent($answers),
                'skills' => json_encode((object) SessionCompletionService::skills($answers), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'id' => (int) $session['id'],
            ]);
            $updated++;
        }

        // El promedio guardado era de puntos sin límite: se recalcula para todas las cuentas.
        $stats = new UserStats();
        foreach ((new User())->allIds() as $userId) {
            $stats->recalculateForUser($userId);
        }

        return ['updated' => $updated, 'skipped' => $skipped];
    }

    /**
     * @param array<string, mixed> $option
     * @param array<string, mixed> $saved
     */
    private static function matches(array $option, array $saved): bool
    {
        return (int) array_sum($option) === (int) array_sum(array_map(intval(...), $saved));
    }
}
