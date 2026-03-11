<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Genera escenarios IA a partir del analisis de un programa.
 * La generacion en backend se deshabilita para usar Puter.js en el navegador.
 */
final class ScenarioGeneratorService
{
    public function generateForProgram(int $programId, int $instructorId, ?string $focus = null): int
    {
        throw new RuntimeException('Generacion de escenarios en backend deshabilitada. Usa Puter.js desde la interfaz.');
    }

    public function validateScenarioPayload(array $payload): array
    {
        $title = trim((string) ($payload['title'] ?? 'Escenario IA'));
        $description = trim((string) ($payload['description'] ?? 'Escenario generado por IA'));
        $area = trim((string) ($payload['area'] ?? 'general'));
        $difficulty = trim((string) ($payload['difficulty'] ?? 'basico'));
        $steps = $payload['steps'] ?? [];

        if (!is_array($steps) || empty($steps)) {
            throw new RuntimeException('El escenario no contiene pasos validos.');
        }

        $normalizedSteps = [];
        $playableSteps = 0;
        $totalSteps = count($steps);

        foreach ($steps as $index => $step) {
            if (!is_array($step)) {
                throw new RuntimeException('El paso ' . ($index + 1) . ' no tiene un formato valido.');
            }

            $normalizedStep = $this->normalizeStep($step, $index + 1);
            $optionCount = count($normalizedStep['options']);
            $isLastStep = $index === ($totalSteps - 1);

            if ($optionCount === 1) {
                throw new RuntimeException('El paso ' . ($index + 1) . ' solo tiene una opcion valida y eso rompe la simulacion.');
            }

            if (!$isLastStep && $optionCount < 2) {
                throw new RuntimeException('El paso ' . ($index + 1) . ' debe tener al menos dos opciones validas.');
            }

            if ($optionCount >= 2) {
                $playableSteps += 1;
            }

            $normalizedSteps[] = $normalizedStep;
        }

        if ($playableSteps === 0) {
            throw new RuntimeException('El escenario no tiene pasos jugables. Debe existir al menos un paso con dos o mas opciones.');
        }

        return [
            'title' => $title,
            'description' => $description,
            'area' => $area,
            'difficulty' => $difficulty,
            'steps' => $normalizedSteps,
        ];
    }

    private function normalizeStep(array $step, int $stepNumber): array
    {
        $text = $this->cleanText((string) ($step['text'] ?? ''));
        $situation = $this->cleanText((string) ($step['situation'] ?? ''));
        $feedbackText = $this->cleanText((string) ($step['feedbackText'] ?? ''));
        $rawOptions = $step['options'] ?? [];

        if ($text === '' && $situation === '') {
            throw new RuntimeException('El paso ' . $stepNumber . ' no tiene contenido descriptivo.');
        }

        $normalizedOptions = [];
        if (is_array($rawOptions)) {
            foreach ($rawOptions as $option) {
                if (!is_array($option)) {
                    continue;
                }

                $optionText = $this->cleanText((string) ($option['text'] ?? ''));
                if ($optionText === '') {
                    continue;
                }

                $scores = [];
                if (is_array($option['scores'] ?? null)) {
                    foreach ($option['scores'] as $skill => $value) {
                        $skillName = $this->cleanText((string) $skill);
                        if ($skillName === '' || !is_numeric($value)) {
                            continue;
                        }
                        $scores[$skillName] = (int) round((float) $value);
                    }
                }

                $feedback = $this->cleanText((string) ($option['feedback'] ?? 'neutral'));
                if (!in_array($feedback, ['good', 'neutral', 'bad'], true)) {
                    $feedback = 'neutral';
                }

                $normalizedOptions[] = [
                    'text' => $optionText,
                    'feedback' => $feedback,
                    'scores' => $scores,
                    'feedbackText' => $this->cleanText((string) ($option['feedbackText'] ?? '')),
                ];
            }
        }

        return [
            'id' => isset($step['id']) && is_numeric($step['id']) ? (int) $step['id'] : $stepNumber,
            'text' => $text !== '' ? $text : $situation,
            'situation' => $situation,
            'feedbackText' => $feedbackText,
            'options' => $normalizedOptions,
        ];
    }

    private function cleanText(string $value): string
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = preg_replace('/```(?:json)?/i', ' ', $value) ?? $value;
        $value = preg_replace('/[ \t]+/', ' ', $value) ?? $value;
        $value = preg_replace("/\n{3,}/", "\n\n", $value) ?? $value;

        return trim($value);
    }
}
