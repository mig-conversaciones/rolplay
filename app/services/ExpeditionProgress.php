<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\Expedition;
use App\Models\GameSession;

/** Lo que ocurre en la expedición mientras se juega un caso: cambios de confianza y cierre de la parada. */
final class ExpeditionProgress
{
    public function __construct(
        private readonly Expedition $expeditions = new Expedition(),
        private readonly GameSession $sessions = new GameSession(),
    ) {}

    /**
     * Se llama dentro de la transacción que guarda la decisión. Devuelve cuánto cambió la confianza y qué habilidad intervino.
     *
     * @return array{delta: int, perk: ?string}
     */
    public function decide(int $userId, int $expeditionId, int $sessionId, string $type): array
    {
        $expedition = $this->expeditions->lockForUser($expeditionId, $userId);
        if ($expedition === null || $expedition['status'] !== 'active' || self::currentSession($expedition) !== $sessionId) {
            throw new HttpException(409, 'Esta expedición ya terminó.');
        }

        $result = ExpeditionRules::decide($expedition['confidence'], $type, $expedition['perks']);
        $this->expeditions->save([...$expedition, 'confidence' => $result['confidence'], 'perks' => $result['perks']]);

        return ['delta' => $result['delta'], 'perk' => $result['perk']];
    }

    /**
     * Datos que acompañan a la partida en pantalla.
     *
     * @return array{confidence: ?int, hint: ?array{left: int, skill: ?string}}
     */
    public function status(int $userId, int $expeditionId, int $stepNumber): array
    {
        $expedition = $this->expeditions->findForUser($expeditionId, $userId);
        if ($expedition === null) {
            return ['confidence' => null, 'hint' => null];
        }
        $stops = $expedition['map']['stops'];
        $skill = $stops[$expedition['current_stop']]['hints'][$stepNumber] ?? null;

        return ['confidence' => $expedition['confidence'], 'hint' => [
            'left' => $expedition['status'] === 'active' ? ExpeditionRules::hintsLeft($expedition['perks'], $stops, $expedition['current_stop']) : 0,
            'skill' => $skill === null ? null : label($skill),
        ]];
    }

    /**
     * Cierra la parada si su caso ya terminó. Repetirla no cambia nada: también se llama al abrir el mapa,
     * por si la conexión se cortó entre el final del caso y este paso. Devuelve true si con ella terminó la expedición.
     */
    public function closeStop(int $userId, int $expeditionId): bool
    {
        return Database::transaction(function () use ($userId, $expeditionId): bool {
            $expedition = $this->expeditions->lockForUser($expeditionId, $userId);
            $sessionId = $expedition === null || $expedition['status'] !== 'active' ? null : self::currentSession($expedition);
            $session = $sessionId === null ? null : $this->sessions->findByIdForUser($sessionId, $userId);
            if ($expedition === null || $session === null || $session['status'] !== 'completed') {
                return false;
            }

            $index = $expedition['current_stop'];
            $stop = $expedition['map']['stops'][$index];
            $option = $stop['options'][$stop['chosen']];
            $percent = (float) $session['score_percent'];
            $repeated = $this->sessions->completedBefore($userId, (int) $option['scenario_id'], (int) $session['id']);
            $xp = ExpeditionRules::experience($session['skills_percent'], (string) $option['difficulty'], $repeated);

            $expedition['confidence'] = ExpeditionRules::afterCase($expedition['confidence'], $percent, $expedition['perks']);
            $expedition['xp'] = ExpeditionRules::addExperience($expedition['xp'], $xp);
            $expedition['map']['stops'][$index]['result'] = ['percent' => $percent, 'xp' => array_sum($xp), 'branches' => $xp, 'confidence' => $expedition['confidence']];
            $expedition = self::advance($expedition);
            $this->expeditions->save($expedition);

            return $expedition['status'] !== 'active';
        });
    }

    /**
     * Pasa a la parada siguiente o termina la expedición.
     *
     * @param array<string, mixed> $expedition
     * @return array<string, mixed>
     */
    public static function advance(array $expedition): array
    {
        if ($expedition['confidence'] <= 0) {
            $expedition['status'] = 'lost';
        } elseif ($expedition['current_stop'] >= count($expedition['map']['stops']) - 1) {
            $expedition['status'] = ExpeditionRules::outcome($expedition['confidence'], $expedition['map']['stops'][$expedition['current_stop']]['result']['percent'] ?? null);
        } else {
            $expedition['current_stop']++;
        }

        return $expedition;
    }

    /** @param array<string, mixed> $expedition */
    private static function currentSession(array $expedition): ?int
    {
        return $expedition['map']['stops'][$expedition['current_stop']]['session_id'] ?? null;
    }
}
