<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\HttpException;
use App\Models\Decision;
use App\Models\GameSession;
use App\Services\ScenarioPlayService;
use Tests\DatabaseTestCase;

final class ScenarioPlayTest extends DatabaseTestCase
{
    public function testLaRespuestaInicialNoRevelaPuntajes(): void
    {
        $state = (new ScenarioPlayService())->start($this->createUser(), $this->createScenario());

        self::assertSame(3, $state['total']);
        self::assertEqualsCanonicalizing(['Buena', 'Regular', 'Mala'], $state['step']['options']);
        self::assertStringNotContainsString('scores', json_encode($state, JSON_THROW_ON_ERROR));
        self::assertStringNotContainsString('Escuchaste', json_encode($state, JSON_THROW_ON_ERROR));
    }

    public function testDecidirBienSiempreDaCienYCompleta(): void
    {
        $user = $this->createUser();
        $last = $this->play($user, 'Buena');
        $id = $last['session_id'];

        self::assertTrue($last['completed']);
        self::assertSame('completed', $this->value('SELECT status FROM sessions WHERE id = ?', [$id]));
        self::assertEquals(100, $this->value('SELECT score_percent FROM sessions WHERE id = ?', [$id]));
        self::assertEquals(45, $this->value('SELECT final_score FROM sessions WHERE id = ?', [$id]));
        self::assertEquals(['comunicacion' => 100, 'liderazgo' => 100], json_decode((string) $this->value('SELECT skills_percent_json FROM sessions WHERE id = ?', [$id]), true));
        self::assertEquals(1, $this->value('SELECT completed_sessions FROM user_stats WHERE user_id = ?', [$user]));
    }

    public function testDecidirMalSiempreDaCeroYMuestraUnaAlternativa(): void
    {
        $last = $this->play($this->createUser(), 'Mala');

        self::assertEquals(0, $this->value('SELECT score_percent FROM sessions WHERE id = ?', [$last['session_id']]));
        self::assertSame('bad', $last['feedback']['type']);
        self::assertSame('Buena', $last['feedback']['better']);
    }

    public function testLaRetroalimentacionPropiaDelEscenarioSeMuestra(): void
    {
        self::assertSame('Escuchaste primero.', $this->play($this->createUser(), 'Buena')['feedback']['text']);
    }

    public function testOtraPersonaNoPuedeVerNiModificarLaSesion(): void
    {
        $service = new ScenarioPlayService();
        $session = $service->start($this->createUser(), $this->createScenario())['session_id'];
        $intruder = $this->createUser();

        foreach ([
            static fn(): array => $service->currentState($intruder, $session),
            static fn(): array => $service->decide($intruder, $session, 1, 0),
            static fn(): array => $service->extend($intruder, $session, null),
        ] as $attempt) {
            self::assertSame(404, $this->statusOf($attempt));
        }
        self::assertEquals(0, $this->value('SELECT COUNT(*) FROM decisions WHERE session_id = ?', [$session]));
    }

    public function testElDobleEnvioRegistraUnaSolaDecision(): void
    {
        $service = new ScenarioPlayService();
        $user = $this->createUser();
        $session = $service->start($user, $this->createScenario())['session_id'];
        $service->decide($user, $session, 1, 0);

        self::assertSame(409, $this->statusOf(static fn(): array => $service->decide($user, $session, 1, 0)));
        self::assertSame(409, $this->statusOf(static fn(): array => $service->decide($user, $session, 3, 0)));
        self::assertEquals(1, $this->value('SELECT COUNT(*) FROM decisions WHERE session_id = ?', [$session]));
    }

    public function testUnaOpcionInexistenteSeRechaza(): void
    {
        $service = new ScenarioPlayService();
        $user = $this->createUser();
        $session = $service->start($user, $this->createScenario())['session_id'];

        self::assertSame(422, $this->statusOf(static fn(): array => $service->decide($user, $session, 1, 9)));
        self::assertSame(422, $this->statusOf(static fn(): array => $service->decide($user, $session, 1, -1)));
    }

    public function testUnaSesionCompletadaNoAdmiteMasDecisiones(): void
    {
        $user = $this->createUser();
        $last = $this->play($user, 'Buena');

        self::assertSame(409, $this->statusOf(static fn(): array => (new ScenarioPlayService())->decide($user, $last['session_id'], 4, 0)));
    }

    public function testVolverAEntrarReanudaLaMismaPartida(): void
    {
        $service = new ScenarioPlayService();
        $user = $this->createUser();
        $scenario = $this->createScenario();
        $first = $service->start($user, $scenario);
        $service->decide($user, $first['session_id'], 1, 0);
        $again = $service->start($user, $scenario);

        self::assertSame($first['session_id'], $again['session_id']);
        self::assertSame(1, $again['answered']);
        self::assertCount(1, $again['history']);
    }

    public function testUnEscenarioCortoSeCompletaConPlantillas(): void
    {
        $service = new ScenarioPlayService();
        $user = $this->createUser();
        $state = $service->start($user, $this->createScenario([self::steps()[0]]));
        self::assertSame(3, $state['total']);

        while (!$state['completed']) {
            $state = $state['needs_step']
                ? $service->extend($user, $state['session_id'], null)
                : $service->decide($user, $state['session_id'], $state['step']['number'], 0);
        }
        self::assertSame(3, $state['answered']);
    }

    public function testLosPuntajesDelTextoGeneradoSeIgnoran(): void
    {
        $service = new ScenarioPlayService();
        $user = $this->createUser();
        $session = $service->start($user, $this->createScenario([]))['session_id'];
        $service->extend($user, $session, [
            'text' => 'Situación creada con IA',
            'options' => [
                ['text' => 'Fuerte', 'scores' => ['comunicacion' => 9999]],
                ['text' => 'Media', 'scores' => ['comunicacion' => 9999]],
                ['text' => 'Débil', 'scores' => ['comunicacion' => 9999]],
            ],
        ]);

        $options = json_decode((string) $this->value('SELECT context_json FROM sessions WHERE id = ?', [$session]), true)['steps'][0]['options'];
        $totals = array_map(array_sum(...), array_column($options, 'scores', 'text'));
        self::assertLessThan(100, max($totals));
        self::assertGreaterThan($totals['Media'], $totals['Fuerte']);
        self::assertGreaterThan($totals['Débil'], $totals['Media']);
    }

    public function testLaRevisionRecorreCadaDecision(): void
    {
        $user = $this->createUser();
        $last = $this->play($user, 'Regular');
        $session = (new GameSession())->findByIdForUser($last['session_id'], $user);
        self::assertNotNull($session);
        $review = (new ScenarioPlayService())->review($session, (new Decision())->listBySession($last['session_id']));

        self::assertCount(3, $review['trail']);
        self::assertSame('Regular', $review['trail'][0]['choice']);
        self::assertSame('neutral', $review['trail'][0]['type']);
        self::assertSame('Buena', $review['trail'][0]['better']);
    }

    /** @return array<string, mixed> */
    private function play(int $user, string $choice): array
    {
        $service = new ScenarioPlayService();
        $state = $service->start($user, $this->createScenario());
        while (!$state['completed']) {
            $option = array_search($choice, $state['step']['options'], true);
            self::assertIsInt($option);
            $state = $service->decide($user, $state['session_id'], $state['step']['number'], $option);
        }

        return $state;
    }

    private function statusOf(callable $action): int
    {
        try {
            $action();
        } catch (HttpException $error) {
            return $error->status;
        }

        return 200;
    }
}
