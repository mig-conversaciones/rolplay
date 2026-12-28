<?php

declare(strict_types=1);

namespace App\Services;

use Random\Randomizer;

/**
 * Arma el mapa de una expedición con los casos de la ruta, sin repetir ninguno.
 *
 * @phpstan-type Option array{type: string, scenario_id?: int, title?: string, difficulty?: string, area?: string, skills?: list<string>}
 * @phpstan-type Stop array{level: int, options: list<Option>, chosen: ?int, session_id: ?int, result: ?array<string, mixed>}
 */
final class ExpeditionMapBuilder
{
    public const array PAUSE = ['type' => 'pause'];
    /** Paradas donde puede aparecer una pausa: antes no hay nada sobre qué reflexionar y la última es el caso final. */
    private const array PAUSE_STOPS = [1, 2, 3];

    public function __construct(private readonly Randomizer $random = new Randomizer()) {}

    /**
     * @param list<array<string, mixed>> $scenarios Casos activos con id, title y difficulty
     * @param array<int, int> $played Veces que la persona terminó cada caso: se prefieren los menos jugados
     * @return list<Stop>
     */
    public function build(array $scenarios, array $played = [], int $pauses = 1): array
    {
        if (count($scenarios) < ExpeditionRules::MIN_SCENARIOS) {
            throw new \InvalidArgumentException('No hay casos suficientes para armar el mapa.');
        }

        $stops = array_map(static fn(int $level): array => ['level' => $level, 'options' => [], 'chosen' => null, 'session_id' => null, 'result' => null], ExpeditionRules::LEVELS);
        $last = count($stops) - 1;
        $withPause = array_slice($this->random->shuffleArray(self::PAUSE_STOPS), 0, $pauses);

        // Primero un caso para cada parada, empezando por el final; los que sobran abren un segundo camino.
        $order = [$last, ...range(0, $last - 1)];
        foreach ([...$order, ...array_diff(range(0, $last - 1), $withPause)] as $index) {
            $scenario = $this->pick($scenarios, $stops[$index]['level'], $played);
            if ($scenario === null) {
                break;
            }
            $stops[$index]['options'][] = self::option($scenario);
            $scenarios = array_values(array_filter($scenarios, static fn(array $s): bool => (int) $s['id'] !== (int) $scenario['id']));
        }
        foreach ($withPause as $index) {
            $stops[$index]['options'][] = self::PAUSE;
        }

        return $stops;
    }

    /**
     * El caso de dificultad más cercana; a igual distancia, el menos jugado, y luego al azar.
     *
     * @param list<array<string, mixed>> $scenarios
     * @param array<int, int> $played
     * @return array<string, mixed>|null
     */
    public function pick(array $scenarios, int $level, array $played = []): ?array
    {
        $scenarios = $this->random->shuffleArray($scenarios);
        $rank = static fn(array $s): array => [abs(ExpeditionRules::level((string) $s['difficulty']) - $level), $played[(int) $s['id']] ?? 0];
        usort($scenarios, static fn(array $a, array $b): int => $rank($a) <=> $rank($b));

        return $scenarios[0] ?? null;
    }

    /**
     * @param array<string, mixed> $scenario
     * @return Option
     */
    public static function option(array $scenario): array
    {
        return [
            'type' => 'case',
            'scenario_id' => (int) $scenario['id'],
            'title' => (string) $scenario['title'],
            'difficulty' => (string) $scenario['difficulty'],
            'area' => (string) ($scenario['area'] ?? ''),
            'skills' => array_values($scenario['skills'] ?? []),
        ];
    }
}
