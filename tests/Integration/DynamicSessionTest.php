<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\HttpException;
use App\Core\UserMessageException;
use App\Models\Decision;
use App\Models\GameSession;
use App\Services\DynamicSessionFlowService;
use Tests\DatabaseTestCase;

final class DynamicSessionTest extends DatabaseTestCase
{
    public function testLasTresEtapasAcumulanPuntajeYGeneranResultados(): void
    {
        $flow = new DynamicSessionFlowService();
        $user = $this->createUser();
        $session = $this->start($flow, $user);

        $expected = 0;
        $result = [];
        foreach ([1, 2, 3] as $stage) {
            $options = $flow->loadPlayData($user, $session)['stageContent']['options'] ?? [];
            $expected += array_sum($options[0]['scores']);
            $result = $flow->submitDecision($user, $session, $stage, 0, null);
        }

        self::assertTrue($result['completed']);
        self::assertEquals($expected, $this->value('SELECT final_score FROM sessions WHERE id = ?', [$session]));
        self::assertSame('completed', $this->value('SELECT status FROM sessions WHERE id = ?', [$session]));

        $row = (new GameSession())->findByIdForUser($session, $user);
        self::assertNotNull($row);
        $review = $flow->review($row, (new Decision())->listBySession($session));
        self::assertCount(3, $review['trail']);
        self::assertCount(3, $review['skills']);
        self::assertNotSame('', $review['closing']);
    }

    public function testElTextoDeLaIaSeUsaPeroSusPuntajesNo(): void
    {
        $flow = new DynamicSessionFlowService();
        $user = $this->createUser();
        $session = $this->start($flow, $user);
        $result = $flow->submitDecision($user, $session, 1, 0, [
            'title' => 'Etapa IA', 'consequence' => 'Consecuencia', 'new_situation' => 'Nueva', 'question' => '¿Qué haces?',
            'options' => array_map(static fn(string $t): array => ['text' => $t, 'scores' => ['Liderazgo' => 9999]], ['A', 'B', 'C']),
        ]);

        self::assertSame('puter', $result['stage_source']);
        $stage = json_decode((string) $this->value('SELECT stage2_json FROM sessions WHERE id = ?', [$session]), true);
        self::assertSame('Etapa IA', $stage['title']);
        foreach ($stage['options'] as $option) {
            self::assertLessThan(10, max($option['scores']));
        }
    }

    public function testElDobleEnvioYLaSesionAjenaSeRechazan(): void
    {
        $flow = new DynamicSessionFlowService();
        $user = $this->createUser();
        $session = $this->start($flow, $user);
        $flow->submitDecision($user, $session, 1, 0, null);

        foreach ([[$user, 1, 409], [$this->createUser(), 2, 404]] as [$who, $stage, $status]) {
            try {
                $flow->submitDecision($who, $session, $stage, 0, null);
                self::fail('Se aceptó un envío inválido.');
            } catch (HttpException $error) {
                self::assertSame($status, $error->status);
            }
        }
        self::assertEquals(1, $this->value('SELECT COUNT(*) FROM decisions WHERE session_id = ?', [$session]));
    }

    public function testUnProgramaSinHabilidadesExplicaElMotivo(): void
    {
        $program = $this->createProgram($this->createUser(['role' => 'instructor']), withSkills: false);
        $this->expectException(UserMessageException::class);
        (new DynamicSessionFlowService())->startSession($this->createUser(), $program);
    }

    private function start(DynamicSessionFlowService $flow, int $user): int
    {
        return $flow->startSession($user, $this->createProgram($this->createUser(['role' => 'instructor'])));
    }
}
