<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\UserMessageException;

/** Valida los escenarios que el instructor genera con Puter en su navegador antes de guardarlos. */
final class ScenarioGeneratorService
{
    private const int MAX_STEPS = 12;
    private const int MAX_OPTIONS = 5;
    private const int MAX_POINTS = 10;

    /**
     * @param array<string, mixed> $payload
     * @return array{title: string, description: string, area: string, difficulty: string, steps: list<array<string, mixed>>}
     */
    public function validateScenarioPayload(array $payload): array
    {
        $steps = $payload['steps'] ?? null;
        if (!is_array($steps) || $steps === [] || count($steps) > self::MAX_STEPS) {
            throw new UserMessageException('El escenario debe tener entre 1 y ' . self::MAX_STEPS . ' pasos. Genera uno nuevo.');
        }

        $normalized = [];
        $playable = 0;
        foreach (array_values($steps) as $index => $step) {
            $number = $index + 1;
            if (!is_array($step)) {
                throw new UserMessageException("El paso {$number} no tiene un formato válido. Genera el escenario de nuevo.");
            }
            $step = $this->normalizeStep($step, $number);
            $options = count($step['options']);
            if ($options === 1 || ($options === 0 && $number < count($steps))) {
                throw new UserMessageException("El paso {$number} necesita al menos dos opciones. Genera el escenario de nuevo.");
            }
            $playable += $options >= 2 ? 1 : 0;
            $normalized[] = $step;
        }
        if ($playable === 0) {
            throw new UserMessageException('El escenario no tiene ninguna decisión que tomar. Genera uno nuevo.');
        }

        $difficulty = self::clean($payload['difficulty'] ?? '', 20);

        return [
            'title' => self::clean($payload['title'] ?? '', 255) ?: 'Escenario generado con IA',
            'description' => self::clean($payload['description'] ?? '', 1000) ?: 'Escenario generado con IA a partir del programa.',
            'area' => self::clean($payload['area'] ?? '', 100) ?: 'general',
            'difficulty' => in_array($difficulty, ['basico', 'intermedio', 'avanzado'], true) ? $difficulty : 'basico',
            'steps' => $normalized,
        ];
    }

    /**
     * @param array<string, mixed> $step
     * @return array{id: int, text: string, feedbackText: string, options: list<array<string, mixed>>}
     */
    private function normalizeStep(array $step, int $number): array
    {
        $text = self::clean($step['text'] ?? '', 3000) ?: self::clean($step['situation'] ?? '', 3000);
        if ($text === '') {
            throw new UserMessageException("El paso {$number} no describe ninguna situación. Genera el escenario de nuevo.");
        }

        $options = [];
        foreach (is_array($step['options'] ?? null) ? $step['options'] : [] as $option) {
            $optionText = is_array($option) ? self::clean($option['text'] ?? '', 1000) : '';
            if ($optionText === '' || count($options) === self::MAX_OPTIONS) {
                continue;
            }
            $scores = [];
            foreach (is_array($option['scores'] ?? null) ? $option['scores'] : [] as $skill => $points) {
                $name = SkillName::canonical(self::clean($skill, 100));
                if ($name !== '' && is_numeric($points)) {
                    $scores[$name] = max(-self::MAX_POINTS, min(self::MAX_POINTS, (int) round((float) $points)));
                }
            }
            $options[] = ['text' => $optionText, 'scores' => $scores, 'feedbackText' => self::clean($option['feedbackText'] ?? '', 1000)];
        }

        return ['id' => $number, 'text' => $text, 'feedbackText' => self::clean($step['feedbackText'] ?? '', 3000), 'options' => $options];
    }

    private static function clean(mixed $value, int $max): string
    {
        $text = is_scalar($value) ? mb_scrub(str_replace(["\r\n", "\r"], "\n", (string) $value), 'UTF-8') : '';
        $text = preg_replace(['/```(?:json)?/i', '/[^\P{C}\n]+/u', '/[ \t]+/', "/\n{3,}/"], [' ', ' ', ' ', "\n\n"], $text) ?? '';

        return mb_substr(trim($text), 0, $max);
    }
}
