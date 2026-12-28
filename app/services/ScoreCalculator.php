<?php

declare(strict_types=1);

namespace App\Services;

/** Cálculo de puntajes a partir del contenido guardado en el servidor, nunca de datos del navegador. */
final class ScoreCalculator
{
    /**
     * @param array<string, int> $total
     * @param array<string, int|float> $impact
     * @return array<string, int>
     */
    public static function add(array $total, array $impact): array
    {
        foreach ($impact as $skill => $points) {
            $total[$skill] = (int) ($total[$skill] ?? 0) + (int) $points;
        }

        return $total;
    }

    /**
     * Resultado sobre 100: posición entre la peor y la mejor elección posible.
     *
     * @param list<array{options: list<array<string, mixed>>, chosen: int}> $answers
     */
    public static function percent(array $answers): float
    {
        $got = $worst = $best = 0;
        foreach ($answers as ['options' => $options, 'chosen' => $chosen]) {
            $totals = array_map(self::optionTotal(...), $options);
            if ($totals === [] || !isset($totals[$chosen])) {
                continue;
            }
            $got += $totals[$chosen];
            $worst += min($totals);
            $best += max($totals);
        }

        return self::ratio($got, $worst, $best);
    }

    /**
     * @param list<array{options: list<array<string, mixed>>, chosen: int}> $answers
     * @return array<string, float>
     */
    public static function percentBySkill(array $answers): array
    {
        $ranges = [];
        foreach ($answers as ['options' => $options, 'chosen' => $chosen]) {
            if (!isset($options[$chosen])) {
                continue;
            }
            $skills = array_unique(array_merge(...array_map(static fn(array $o): array => array_keys($o['scores'] ?? []), $options)));
            foreach ($skills as $skill) {
                $values = array_map(static fn(array $o): int => (int) ($o['scores'][$skill] ?? 0), $options);
                $ranges[$skill]['got'] = ($ranges[$skill]['got'] ?? 0) + $values[$chosen];
                $ranges[$skill]['worst'] = ($ranges[$skill]['worst'] ?? 0) + min($values);
                $ranges[$skill]['best'] = ($ranges[$skill]['best'] ?? 0) + max($values);
            }
        }

        return array_map(static fn(array $r): float => self::ratio($r['got'], $r['worst'], $r['best']), $ranges);
    }

    /**
     * Clasifica una opción frente a las demás del mismo paso.
     *
     * @param list<array<string, mixed>> $options
     */
    public static function feedbackType(array $options, int $chosen): string
    {
        $totals = array_map(self::optionTotal(...), $options);
        $value = $totals[$chosen] ?? 0;

        return match (true) {
            $value === max($totals) => 'good',
            $value === min($totals), $value < 0 => 'bad',
            default => 'neutral',
        };
    }

    /** @param list<array<string, mixed>> $options */
    public static function bestOption(array $options): int
    {
        $totals = array_map(self::optionTotal(...), $options);
        arsort($totals);

        return (int) array_key_first($totals);
    }

    /**
     * Competencia que más cambia según lo que se elija en un paso.
     *
     * @param list<array<string, mixed>> $options
     */
    public static function mainSkill(array $options): string
    {
        $weights = [];
        foreach (array_unique(array_merge(...array_map(static fn(array $o): array => array_keys($o['scores'] ?? []), $options))) as $skill) {
            $values = array_map(static fn(array $o): int => (int) ($o['scores'][$skill] ?? 0), $options);
            $weights[$skill] = max($values) - min($values);
        }
        arsort($weights);

        return (string) (array_key_first($weights) ?? 'toma_decisiones');
    }

    /** @param array<string, mixed> $option */
    private static function optionTotal(array $option): int
    {
        return (int) array_sum(array_map(intval(...), $option['scores'] ?? []));
    }

    private static function ratio(int $got, int $worst, int $best): float
    {
        return $best === $worst ? 0.0 : round(($got - $worst) / ($best - $worst) * 100, 1);
    }
}
