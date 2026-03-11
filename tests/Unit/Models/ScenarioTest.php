<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\Scenario;
use PHPUnit\Framework\TestCase;

final class ScenarioTest extends TestCase
{
    public function test_normalizeStepsPayload_supports_legacy_seed_format(): void
    {
        $normalized = Scenario::normalizeStepsPayload([
            'steps' => [
                [
                    'id' => 1,
                    'situation' => 'Situacion inicial heredada.',
                    'options' => [
                        [
                            'id' => 1,
                            'text' => 'Opcion A',
                            'impact' => ['comunicacion' => 10, 'liderazgo' => 5],
                        ],
                        [
                            'id' => 2,
                            'text' => 'Opcion B',
                            'impact' => ['comunicacion' => -5, 'liderazgo' => 0],
                        ],
                    ],
                ],
            ],
        ]);

        $this->assertCount(1, $normalized);
        $this->assertSame('Situacion inicial heredada.', $normalized[0]['text']);
        $this->assertCount(2, $normalized[0]['options']);
        $this->assertSame(['comunicacion' => 10, 'liderazgo' => 5], $normalized[0]['options'][0]['scores']);
        $this->assertSame('neutral', $normalized[0]['options'][0]['feedback']);
    }

    public function test_normalizeStepsPayload_preserves_modern_scores_format(): void
    {
        $normalized = Scenario::normalizeStepsPayload([
            [
                'id' => 2,
                'text' => 'Paso moderno.',
                'feedbackText' => 'Resumen.',
                'options' => [
                    [
                        'text' => 'Opcion moderna',
                        'scores' => ['Comunicacion' => 3],
                        'feedback' => 'good',
                        'feedbackText' => 'Bien.',
                    ],
                    [
                        'text' => 'Otra opcion',
                        'scores' => ['Comunicacion' => -1],
                    ],
                ],
            ],
        ]);

        $this->assertCount(1, $normalized);
        $this->assertSame('Paso moderno.', $normalized[0]['text']);
        $this->assertSame('Resumen.', $normalized[0]['feedbackText']);
        $this->assertSame(['Comunicacion' => 3], $normalized[0]['options'][0]['scores']);
        $this->assertSame('good', $normalized[0]['options'][0]['feedback']);
        $this->assertSame('Bien.', $normalized[0]['options'][0]['feedbackText']);
    }
}
