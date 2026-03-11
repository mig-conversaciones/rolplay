<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ScenarioGeneratorService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ScenarioGeneratorServiceTest extends TestCase
{
    public function test_validateScenarioPayload_accepts_playable_scenario(): void
    {
        $service = new ScenarioGeneratorService();

        $validated = $service->validateScenarioPayload([
            'title' => 'Escenario de prueba',
            'steps' => [
                [
                    'id' => 1,
                    'text' => 'Situacion inicial.',
                    'options' => [
                        ['text' => 'Opcion A', 'scores' => ['Comunicacion' => 2]],
                        ['text' => 'Opcion B', 'scores' => ['Comunicacion' => -1]],
                    ],
                ],
                [
                    'id' => 2,
                    'text' => 'Cierre del caso.',
                    'options' => [],
                ],
            ],
        ]);

        $this->assertSame('Escenario de prueba', $validated['title']);
        $this->assertCount(2, $validated['steps']);
        $this->assertCount(2, $validated['steps'][0]['options']);
    }

    public function test_validateScenarioPayload_rejects_single_option_step(): void
    {
        $service = new ScenarioGeneratorService();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('solo tiene una opcion valida');

        $service->validateScenarioPayload([
            'steps' => [
                [
                    'text' => 'Paso roto.',
                    'options' => [
                        ['text' => 'Unica opcion', 'scores' => ['Comunicacion' => 1]],
                    ],
                ],
            ],
        ]);
    }

    public function test_validateScenarioPayload_rejects_scenario_without_playable_steps(): void
    {
        $service = new ScenarioGeneratorService();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('no tiene pasos jugables');

        $service->validateScenarioPayload([
            'steps' => [
                [
                    'text' => 'Solo cierre.',
                    'options' => [],
                ],
            ],
        ]);
    }
}
