<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Achievement;
use App\Models\GameSession;
use App\Models\Notification;
use App\Models\SystemSetting;
use App\Models\UserStats;

/** Cierre común de una partida: resultado, estadísticas, logros y avisos. */
final class SessionCompletionService
{
    public function __construct(
        private readonly GameSession $sessions = new GameSession(),
        private readonly UserStats $stats = new UserStats(),
        private readonly Achievement $achievements = new Achievement(),
    ) {}

    /**
     * @param list<array{options: list<array<string, mixed>>, chosen: int}> $answers
     * @return list<array<string, mixed>> Logros nuevos
     */
    public function complete(int $userId, int $sessionId, array $answers): array
    {
        if (!$this->sessions->complete($sessionId, ScoreCalculator::percent($answers), self::skills($answers))) {
            return [];
        }
        $this->stats->recalculateForUser($userId);

        return $this->award($userId);
    }

    /**
     * Entrega los logros pendientes y avisa.
     *
     * @return list<array<string, mixed>> Logros nuevos
     */
    public function award(int $userId): array
    {
        $unlocked = $this->achievements->checkAndUnlockAchievements($userId);
        if (SystemSetting::get('gamification_notifications_enabled', '1') === '1') {
            foreach ($unlocked as $achievement) {
                (new Notification())->create($userId, 'achievement', 'Nuevo logro: ' . $achievement['name'], (string) $achievement['description'], '/achievements');
            }
        }

        return $unlocked;
    }

    /**
     * Resultado por competencia con la clave común, para comparar partidas de distinto origen.
     *
     * @param list<array{options: list<array<string, mixed>>, chosen: int}> $answers
     * @return array<string, float>
     */
    public static function skills(array $answers): array
    {
        $grouped = [];
        foreach (ScoreCalculator::percentBySkill($answers) as $skill => $percent) {
            $grouped[SkillName::canonical((string) $skill)][] = $percent;
        }

        return array_map(static fn(array $v): float => round(array_sum($v) / count($v), 1), $grouped);
    }
}
