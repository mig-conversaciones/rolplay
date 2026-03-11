<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\DynamicScenarioService;
use PHPUnit\Framework\TestCase;

final class DynamicScenarioServiceTest extends TestCase
{
    public function test_generateStage1_returns_expected_structure(): void
    {
        $service = new DynamicScenarioService();
        $stage1 = $service->generateStage1($this->program(), $this->softSkills());

        $this->assertArrayHasKey('title', $stage1);
        $this->assertArrayHasKey('context', $stage1);
        $this->assertArrayHasKey('situation', $stage1);
        $this->assertArrayHasKey('question', $stage1);
        $this->assertArrayHasKey('options', $stage1);
        $this->assertCount(3, $stage1['options']);
        $this->assertSame(
            ['Comunicacion', 'Trabajo en equipo', 'Liderazgo', 'Pensamiento critico', 'Adaptabilidad'],
            array_keys($stage1['options'][0]['scores'])
        );
    }

    public function test_generateStage2_and_stage3_return_expected_structure(): void
    {
        $service = new DynamicScenarioService();
        $stage1 = $service->generateStage1($this->program(), $this->softSkills());
        $stage2 = $service->generateStage2($stage1, 0, $this->softSkills(), $this->program());
        $stage3 = $service->generateStage3($stage1, $stage2, 0, 1, $this->softSkills(), [
            'Comunicacion' => 4,
            'Trabajo en equipo' => 3,
            'Liderazgo' => 2,
            'Pensamiento critico' => 1,
            'Adaptabilidad' => 0,
        ], $this->program());

        $this->assertArrayHasKey('consequence', $stage2);
        $this->assertArrayHasKey('new_situation', $stage2);
        $this->assertCount(3, $stage2['options']);

        $this->assertArrayHasKey('resolution', $stage3);
        $this->assertArrayHasKey('final_situation', $stage3);
        $this->assertArrayHasKey('overall_feedback', $stage3);
        $this->assertSame('', $stage3['overall_feedback']);
        $this->assertCount(3, $stage3['options']);
    }

    public function test_buildOverallFeedback_returns_non_empty_string(): void
    {
        $service = new DynamicScenarioService();
        $feedback = $service->buildOverallFeedback($this->program(), $this->softSkills(), [
            'Comunicacion' => 6,
            'Trabajo en equipo' => 4,
            'Liderazgo' => 2,
            'Pensamiento critico' => 1,
            'Adaptabilidad' => -1,
        ]);

        $this->assertNotSame('', trim($feedback));
        $this->assertStringContainsString('Programa de Ventas Consultivas', $feedback);
        $this->assertStringContainsString('Adaptabilidad', $feedback);
    }

    public function test_normalizeGeneratedStagePayload_repairs_stage2_payload(): void
    {
        $service = new DynamicScenarioService();
        $normalized = $service->normalizeGeneratedStagePayload([
            'title' => '  Etapa de quiebre  ',
            'consequence' => "```json\nSe nota el impacto de la primera decision.\n```",
            'options' => [
                ['text' => 'Coordino al equipo y fijo responsables.', 'scores' => ['Comunicacion' => 2.7]],
            ],
        ], 2, $this->softSkills());

        $this->assertNotNull($normalized);
        $this->assertSame('Etapa de quiebre', $normalized['title']);
        $this->assertSame('Se nota el impacto de la primera decision.', $normalized['consequence']);
        $this->assertArrayHasKey('new_situation', $normalized);
        $this->assertCount(3, $normalized['options']);
        $this->assertSame(
            ['Comunicacion', 'Trabajo en equipo', 'Liderazgo', 'Pensamiento critico', 'Adaptabilidad'],
            array_keys($normalized['options'][0]['scores'])
        );
    }

    public function test_normalizeGeneratedStagePayload_returns_null_when_options_are_missing(): void
    {
        $service = new DynamicScenarioService();

        $this->assertNull(
            $service->normalizeGeneratedStagePayload([
                'title' => 'Invalido',
                'resolution' => 'Sin opciones',
            ], 3, $this->softSkills())
        );
    }

    private function program(): array
    {
        return [
            'title' => 'Programa de Ventas Consultivas',
            'sector' => 'comercial',
        ];
    }

    private function softSkills(): array
    {
        return [
            ['soft_skill_name' => 'Comunicacion', 'weight' => 30, 'description' => 'Mensajes claros y oportunos.'],
            ['soft_skill_name' => 'Trabajo en equipo', 'weight' => 25, 'description' => 'Coordinacion con otros roles.'],
            ['soft_skill_name' => 'Liderazgo', 'weight' => 20, 'description' => 'Orientar al equipo bajo presion.'],
            ['soft_skill_name' => 'Pensamiento critico', 'weight' => 15, 'description' => 'Analizar riesgos y opciones.'],
            ['soft_skill_name' => 'Adaptabilidad', 'weight' => 10, 'description' => 'Ajustar decisiones frente a cambios.'],
        ];
    }
}
