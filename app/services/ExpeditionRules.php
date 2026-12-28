<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Achievement;

/**
 * Reglas del modo Expedición, sin base de datos. Todos los valores de equilibrio están aquí.
 *
 * $perks guarda las habilidades fijadas al empezar ("owned") y cuántas veces se usó cada una ("uses").
 *
 * @phpstan-type Perks array{owned: list<string>, uses: array<string, int>}
 */
final class ExpeditionRules
{
    public const int CONFIDENCE = 100;
    /** Nivel de cada parada: dos básicas, dos intermedias y el caso final. */
    public const array LEVELS = [1, 1, 2, 2, 3];
    public const array DIFFICULTY = ['basico' => 1, 'intermedio' => 2, 'avanzado' => 3];
    public const int MIN_SCENARIOS = 5;
    public const int RECOMMENDED_SCENARIOS = 9;
    /** Experiencia de competencias propias de un programa: sirve en cualquier rama. */
    public const string FREE_XP = 'libre';
    /** Resultado mínimo en el caso final: sin él, las habilidades acumuladas permitirían ganar respondiendo al azar. */
    public const int FINAL_MIN = 50;
    public const array COSTS = [1 => 30, 2 => 70, 3 => 120];
    /** Rama → habilidades en el orden en que se desbloquean. */
    public const array TREE = [
        'comunicacion' => ['escucha_activa', 'buenas_preguntas', 'leer_ambiente'],
        'liderazgo' => ['serenidad', 'aplomo', 'segunda_oportunidad'],
        'trabajo_equipo' => ['apoyo_mutuo', 'celebrar_logros', 'relevo'],
        'toma_decisiones' => ['explorar', 'anticipar', 'plan_b'],
    ];

    /** Escenarios dibujados en public/assets/js/game/scenes.js. */
    private const array PLACES = ['tecnologia', 'comercio', 'salud', 'industrial', 'agropecuario'];
    /** Pistas disponibles según la habilidad más alta de la rama. */
    private const array HINTS = ['buenas_preguntas' => 2, 'escucha_activa' => 1];
    private const array IMPACT = ['good' => 5, 'neutral' => -12, 'bad' => -30];
    private const int CALM_NEUTRAL = -6;
    private const int SECOND_CHANCE = 25;
    private const int PAUSE = 20;
    private const int PAUSE_SUPPORTED = 30;
    private const int CELEBRATION = 10;
    private const float CELEBRATION_MIN = 80.0;

    /** @return Perks */
    public static function newPerks(string ...$owned): array
    {
        return ['owned' => array_values($owned), 'uses' => []];
    }

    /** @param Perks $perks */
    public static function has(array $perks, string $perk): bool
    {
        return in_array($perk, $perks['owned'], true);
    }

    /**
     * Efecto de una decisión. Con la confianza en 0 la expedición ya está perdida y nada la recupera.
     *
     * @param Perks $perks
     * @return array{confidence: int, delta: int, perks: Perks, perk: ?string} "perk" es la habilidad que cambió el efecto
     */
    public static function decide(int $confidence, string $type, array $perks): array
    {
        if ($confidence <= 0) {
            return ['confidence' => 0, 'delta' => 0, 'perks' => $perks, 'perk' => null];
        }
        $used = null;

        $impact = self::IMPACT[$type] ?? 0;
        if ($type === 'neutral' && self::has($perks, 'aplomo')) {
            $impact = self::CALM_NEUTRAL;
            $used = 'aplomo';
        }
        if ($type === 'bad' && self::unused($perks, 'serenidad')) {
            $impact = intdiv($impact, 2);
            $perks['uses']['serenidad'] = 1;
            $used = 'serenidad';
        }

        $next = self::clamp($confidence + $impact);
        if ($next === 0 && self::unused($perks, 'segunda_oportunidad')) {
            $next = self::SECOND_CHANCE;
            $perks['uses']['segunda_oportunidad'] = 1;
            $used = 'segunda_oportunidad';
        }

        return ['confidence' => $next, 'delta' => $next - $confidence, 'perks' => $perks, 'perk' => $used];
    }

    /**
     * Pistas que quedan en la parada indicada. Cada parada guarda las que ya mostró.
     *
     * @param Perks $perks
     * @param list<array<string, mixed>> $stops
     */
    public static function hintsLeft(array $perks, array $stops, int $current): int
    {
        $limit = 0;
        foreach (self::HINTS as $perk => $amount) {
            if (self::has($perks, $perk)) {
                $limit = $amount;
                break;
            }
        }
        $used = 0;
        foreach ($stops as $stop) {
            if (!self::has($perks, 'leer_ambiente') || $stop['level'] === $stops[$current]['level']) {
                $used += count($stop['hints'] ?? []);
            }
        }

        return max(0, $limit - $used);
    }

    /** @param Perks $perks */
    public static function canSwap(array $perks): bool
    {
        return self::unused($perks, 'relevo');
    }

    /** @param Perks $perks */
    public static function pauses(array $perks): int
    {
        return self::has($perks, 'plan_b') ? 2 : 1;
    }

    /** @param Perks $perks */
    public static function pauseRecovery(array $perks): int
    {
        return self::has($perks, 'apoyo_mutuo') ? self::PAUSE_SUPPORTED : self::PAUSE;
    }

    /** @param Perks $perks */
    public static function afterPause(int $confidence, array $perks): int
    {
        return $confidence <= 0 ? 0 : self::clamp($confidence + self::pauseRecovery($perks));
    }

    /** @param Perks $perks */
    public static function afterCase(int $confidence, float $percent, array $perks): int
    {
        return $confidence > 0 && $percent >= self::CELEBRATION_MIN && self::has($perks, 'celebrar_logros')
            ? self::clamp($confidence + self::CELEBRATION)
            : $confidence;
    }

    /** Cómo termina la expedición tras la última parada. Sin nota (ya no quedaban casos) basta con llegar. */
    public static function outcome(int $confidence, ?float $finalPercent): string
    {
        return $confidence > 0 && ($finalPercent === null || $finalPercent >= self::FINAL_MIN) ? 'won' : 'lost';
    }

    /**
     * Experiencia por rama al cerrar un caso.
     *
     * @param array<string, float> $skills Resultado sobre 100 por competencia
     * @return array<string, int>
     */
    public static function experience(array $skills, string $difficulty, bool $repeated): array
    {
        $xp = [];
        foreach ($skills as $skill => $percent) {
            $branch = isset(self::TREE[$skill]) ? $skill : self::FREE_XP;
            $xp[$branch] = ($xp[$branch] ?? 0) + $percent / 10 * self::level($difficulty) * ($repeated ? 0.5 : 1);
        }

        return array_filter(array_map(static fn(float|int $points): int => (int) round($points), $xp));
    }

    /**
     * @param array<string, int> $total
     * @param array<string, int> $gained
     * @return array<string, int>
     */
    public static function addExperience(array $total, array $gained): array
    {
        foreach ($gained as $branch => $points) {
            $total[$branch] = ($total[$branch] ?? 0) + $points;
        }

        return $total;
    }

    public static function level(string $difficulty): int
    {
        return self::DIFFICULTY[$difficulty] ?? 1;
    }

    /** Escenario que corresponde al área de un caso; las áreas sin dibujo propio usan la oficina. */
    public static function place(string $area): string
    {
        $key = Achievement::areaKey($area);

        return in_array($key, self::PLACES, true) ? $key : 'oficina';
    }

    public static function levelName(int $level): string
    {
        return (string) array_search($level, self::DIFFICULTY, true);
    }

    /** @param Perks $perks */
    private static function unused(array $perks, string $perk): bool
    {
        return self::has($perks, $perk) && ($perks['uses'][$perk] ?? 0) === 0;
    }

    private static function clamp(int $value): int
    {
        return max(0, min(self::CONFIDENCE, $value));
    }

    /** @param list<string> $owned */
    public static function completedBranches(array $owned): int
    {
        return count(array_filter(self::TREE, static fn(array $keys): bool => array_diff($keys, $owned) === []));
    }
}
