<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\HttpException;
use App\Core\UserMessageException;
use App\Models\Achievement;
use App\Models\Expedition;
use App\Models\GameSession;
use App\Models\SystemSetting;
use App\Models\UserPerk;
use App\Services\ExpeditionProgress;
use App\Services\ExpeditionService;
use App\Services\ScenarioPlayService;
use Tests\DatabaseTestCase;

final class ExpeditionTest extends DatabaseTestCase
{
    private int $user;
    private int $route;
    /** @var list<int> */
    private array $cases;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUser(['ficha' => 'EXP1']);
        $this->cases = array_map(
            fn(string $d): int => $this->createScenario(difficulty: $d),
            ['basico', 'basico', 'basico', 'basico', 'intermedio', 'intermedio', 'intermedio', 'intermedio', 'avanzado'],
        );
        $this->route = $this->createRoute($this->cases);
    }

    public function testDecidirBienGanaYDaExperiencia(): void
    {
        $id = $this->start();
        $this->playThrough($id, 'Buena');
        $expedition = $this->open($id);

        self::assertSame('won', $expedition['status']);
        self::assertSame(100, $expedition['confidence']);
        // 100 en dos básicos, dos intermedios y un avanzado: 10 × (1 + 1 + 2 + 2 + 3).
        self::assertSame(['comunicacion' => 90, 'liderazgo' => 90], $expedition['xp']);
        self::assertNotNull($expedition['ended_at']);
        self::assertNotSame($id, $this->start());
    }

    public function testDecidirMalPierdeAlCerrarElCasoYConservaLoGanado(): void
    {
        $id = $this->start();
        $this->playStop($id, 'Buena');
        $this->playStop($id, 'Mala');
        self::assertSame(10, $this->open($id)['confidence']);
        $last = $this->playStop($id, 'Mala');
        $expedition = $this->open($id);

        self::assertTrue($last['completed'], 'El caso se juega hasta el final aunque la confianza se agote.');
        self::assertSame(0, $last['confidence']);
        self::assertSame('lost', $expedition['status']);
        self::assertSame(2, $expedition['current_stop']);
        self::assertSame(['comunicacion' => 10, 'liderazgo' => 10], $expedition['xp']);
        self::assertCount(6, (new ExpeditionService())->lessons($expedition));
    }

    public function testFallarElCasoFinalNoGanaAunqueQuedeConfianza(): void
    {
        $id = $this->start();
        for ($stop = 0; $stop < 4; $stop++) {
            $this->playStop($id, 'Buena');
        }
        $this->playStop($id, 'Mala');
        $expedition = $this->open($id);

        self::assertSame(10, $expedition['confidence']);
        self::assertSame('lost', $expedition['status']);
    }

    public function testLaNotaEsLaMismaQueFueraDeLaExpedicion(): void
    {
        $id = $this->start();
        $state = $this->playStop($id, 'Regular');
        $inside = $this->value('SELECT score_percent FROM sessions WHERE id = ?', [$state['session_id']]);

        $service = new ScenarioPlayService();
        $loose = $service->start($this->createUser(), $this->cases[0]);
        self::assertNull($loose['confidence']);
        $loose = $this->finish($this->owner((int) $loose['session_id']), $loose, 'Regular');
        self::assertEquals($inside, $this->value('SELECT score_percent FROM sessions WHERE id = ?', [$loose['session_id']]));
    }

    public function testEmpezarDosVecesDevuelveLaMismaExpedicion(): void
    {
        self::assertSame($this->start(), $this->start());
        self::assertEquals(1, $this->value('SELECT COUNT(*) FROM expeditions WHERE user_id = ?', [$this->user]));
    }

    public function testElegirDosVecesNoCreaOtraPartidaNiCambiaDeCamino(): void
    {
        $service = new ExpeditionService();
        $id = $this->start();
        self::assertTrue($service->choose($this->user, $id, 0, 0));
        self::assertTrue($service->choose($this->user, $id, 0, 0));

        self::assertEquals(1, $this->value('SELECT COUNT(*) FROM sessions WHERE expedition_id = ?', [$id]));
        self::assertSame(409, $this->statusOf(fn() => $service->choose($this->user, $id, 0, 1)));
        self::assertSame(409, $this->statusOf(fn() => $service->choose($this->user, $id, 3, 0)));
    }

    public function testCerrarLaParadaDosVecesNoDuplicaLaExperiencia(): void
    {
        $id = $this->start();
        $this->playStop($id, 'Buena');
        $before = $this->open($id);
        (new ExpeditionProgress())->closeStop($this->user, $id);

        self::assertSame($before, $this->open($id));
        self::assertSame(1, $before['current_stop']);
    }

    public function testSiSeCortaTrasTerminarElCasoElMapaLoRecupera(): void
    {
        $id = $this->start();
        (new ExpeditionService())->choose($this->user, $id, 0, 0);
        $session = $this->sessionOf($id);
        (new GameSession())->complete($session, 100.0, ['comunicacion' => 100.0]);

        self::assertSame(['comunicacion' => 10], $this->open($id)['xp']);
    }

    public function testLaPausaRecuperaConfianzaUnaSolaVez(): void
    {
        $service = new ExpeditionService();
        $id = $this->start();
        $choice = 'Regular';
        while (!in_array('pause', array_column($this->stop($id)['options'], 'type'), true)) {
            $this->playStop($id, $choice);
            $choice = 'Buena'; // La pausa puede tardar: la confianza debe alcanzar para llegar a ella.
        }
        $before = $this->open($id);
        $index = $before['current_stop'];
        self::assertFalse($service->choose($this->user, $id, $index, 1));
        $service->finishPause($this->user, $id, $index);
        $service->finishPause($this->user, $id, $index);
        $after = $this->open($id);

        self::assertSame(min(100, $before['confidence'] + 20), $after['confidence']);
        self::assertSame($index + 1, $after['current_stop']);
        self::assertSame($before['xp'], $after['xp']);
    }

    public function testUnCasoRepetidoDaLaMitad(): void
    {
        $this->playThrough($this->start(), 'Buena');
        $second = $this->createRoute(array_slice($this->cases, 0, 5));
        $this->execute('INSERT INTO sessions (user_id, scenario_id, scores_json, status) SELECT ?, id, "{}", "completed" FROM scenarios WHERE id IN (' . implode(',', $this->cases) . ')', [$this->user]);
        $id = (new ExpeditionService())->start($this->user, 'EXP1', $second);
        $this->playStop($id, 'Buena');

        self::assertSame(['comunicacion' => 5, 'liderazgo' => 5], $this->open($id)['xp']);
    }

    public function testUnCasoOcultoSeReemplaza(): void
    {
        $id = $this->start();
        $hidden = $this->stop($id)['options'][0]['scenario_id'];
        $this->execute('UPDATE scenarios SET is_active = 0 WHERE id = ?', [$hidden]);
        $options = $this->stop($id)['options'];

        self::assertNotEmpty($options);
        self::assertNotContains($hidden, array_column($options, 'scenario_id'));
    }

    public function testUnCasoEliminadoAMitadNoBloqueaElMapa(): void
    {
        $id = $this->start();
        (new ExpeditionService())->choose($this->user, $id, 0, 0);
        $this->execute('DELETE FROM scenarios WHERE id = ?', [$this->value('SELECT scenario_id FROM sessions WHERE expedition_id = ?', [$id])]);

        self::assertNull($this->stop($id)['chosen']);
        self::assertTrue($this->playStop($id, 'Buena')['completed']);
    }

    public function testSinCasosDisponiblesQuedaUnaPausa(): void
    {
        $id = $this->start();
        $this->execute('UPDATE scenarios SET is_active = 0');

        self::assertSame([['type' => 'pause']], $this->stop($id)['options']);
    }

    public function testLaPartidaDeExpedicionNoSeMezclaConLaPracticaLibre(): void
    {
        $id = $this->start();
        (new ExpeditionService())->choose($this->user, $id, 0, 0);
        $session = $this->sessionOf($id);
        $scenario = (int) $this->value('SELECT scenario_id FROM sessions WHERE id = ?', [$session]);

        self::assertNotSame($session, (new ScenarioPlayService())->start($this->user, $scenario)['session_id']);
    }

    public function testAbandonarConservaLaExperienciaYDescartaElCasoAMedias(): void
    {
        $service = new ExpeditionService();
        $id = $this->start();
        $this->playStop($id, 'Buena');
        $service->choose($this->user, $id, 1, 0);
        $service->abandon($this->user, $id);
        $expedition = $this->open($id);

        self::assertSame('abandoned', $expedition['status']);
        self::assertSame(['comunicacion' => 10, 'liderazgo' => 10], $expedition['xp']);
        self::assertEquals(1, $this->value('SELECT COUNT(*) FROM sessions WHERE expedition_id = ?', [$id]));
        self::assertSame(409, $this->statusOf(fn() => $service->choose($this->user, $id, 1, 0)));
    }

    public function testOtraPersonaNoPuedeTocarLaExpedicion(): void
    {
        $service = new ExpeditionService();
        $id = $this->start();
        $intruder = $this->createUser(['ficha' => 'EXP1']);

        foreach ([
            static fn() => $service->open($intruder, $id),
            static fn() => $service->choose($intruder, $id, 0, 0),
            static fn() => $service->finishPause($intruder, $id, 0),
            static fn() => $service->abandon($intruder, $id),
            static fn() => $service->currentCase($intruder, $id),
            static fn() => $service->swap($intruder, $id, 0, 0),
            static fn() => $service->hint($intruder, $id, 1),
        ] as $attempt) {
            self::assertSame(404, $this->statusOf($attempt));
        }
        self::assertSame('active', $this->open($id)['status']);
    }

    public function testSoloEmpiezanLasRutasDisponiblesEnEsteModo(): void
    {
        $service = new ExpeditionService();
        $list = $this->createRoute($this->cases, 'lista');
        self::assertSame(404, $this->statusOf(fn() => $service->start($this->user, 'EXP1', $list)));
        self::assertSame(404, $this->statusOf(fn() => $service->start($this->createUser(), 'OTRA', $this->route)));

        SystemSetting::setMany(['gamification_expeditions_enabled' => '0']);
        $this->expectException(UserMessageException::class);
        $service->start($this->user, 'EXP1', $this->route);
    }

    public function testAlApagarElModoSePuedeTerminarLoEmpezado(): void
    {
        $id = $this->start();
        SystemSetting::setMany(['gamification_expeditions_enabled' => '0']);
        $service = new ExpeditionService();

        self::assertSame($id, $service->start($this->user, 'EXP1', $this->route));
        $service->choose($this->user, $id, 0, 0);
        self::assertNotNull($service->currentCase($this->user, $id));
    }

    public function testConPocosCasosNoEmpieza(): void
    {
        $route = $this->createRoute(array_slice($this->cases, 0, 4));
        $this->expectException(UserMessageException::class);
        (new ExpeditionService())->start($this->user, 'EXP1', $route);
    }

    public function testElRelevoCambiaUnCasoUnaSolaVez(): void
    {
        $service = new ExpeditionService();
        self::assertSame(409, $this->statusOf(fn() => $service->swap($this->user, $this->start(), 0, 0)), 'Sin la habilidad no se puede.');
        $service->abandon($this->user, $this->start());
        $this->own('relevo');
        $this->cases[] = $this->createScenario();
        $this->execute('UPDATE routes SET scenarios_json = ? WHERE id = ?', [json_encode([...$this->cases, $this->createScenario()], JSON_THROW_ON_ERROR), $this->route]);
        $id = $this->start();
        $before = $this->stop($id)['options'][0]['scenario_id'];
        $service->swap($this->user, $id, 0, 0);
        $ids = array_column(array_merge(...array_column($this->open($id)['map']['stops'], 'options')), 'scenario_id');

        self::assertNotContains($before, $ids);
        self::assertSame($ids, array_values(array_unique($ids)));
        self::assertSame(409, $this->statusOf(fn() => $service->swap($this->user, $id, 0, 0)));
    }

    public function testLaPistaDiceLaCompetenciaYNoSeCobraDosVeces(): void
    {
        $service = new ExpeditionService();
        $this->own('escucha_activa');
        $id = $this->start();
        self::assertSame(409, $this->statusOf(fn() => $service->hint($this->user, $id, 1)), 'Sin caso abierto no hay pista.');
        $service->choose($this->user, $id, 0, 0);
        self::assertSame(1, $this->play($id)['hint']['left'] ?? null);

        $hint = $service->hint($this->user, $id, 1);
        self::assertSame(['left' => 0, 'skill' => 'Comunicación'], $hint);
        $service->hint($this->user, $id, 1); // Repetirla no la vuelve a cobrar.
        self::assertSame('Comunicación', $this->play($id)['hint']['skill'] ?? null, 'La pista sigue visible al recargar.');
        $state = $this->play($id);
        (new ScenarioPlayService())->decide($this->user, $state['session_id'], 1, 0);
        self::assertSame(409, $this->statusOf(fn() => $service->hint($this->user, $id, 1)));
        self::assertSame(422, $this->statusOf(fn() => $service->hint($this->user, $id, 2)));
    }

    public function testLasHabilidadesNoCambianLaNota(): void
    {
        $plain = $this->playStop($this->start(), 'Mala');
        $this->user = $this->createUser(['ficha' => 'EXP1']);
        $this->own('serenidad', 'aplomo', 'segunda_oportunidad', 'celebrar_logros');
        $id = $this->start();
        $helped = $this->playStop($id, 'Mala');
        $score = 'SELECT score_percent FROM sessions WHERE id = ?';

        self::assertSame(25, $this->open($id)['confidence'], '−15, −30, −30 y queda viva.');
        self::assertEquals($this->value($score, [$plain['session_id']]), $this->value($score, [$helped['session_id']]));
    }

    public function testLasHabilidadesNuevasSirvenDesdeLaSiguienteExpedicion(): void
    {
        $id = $this->start();
        $this->own('explorar');
        self::assertSame([], $this->open($id)['perks']['owned']);
        (new ExpeditionService())->abandon($this->user, $id);
        self::assertSame(['explorar'], $this->open($this->start())['perks']['owned']);
    }

    private function own(string ...$perks): void
    {
        foreach ($perks as $perk) {
            (new UserPerk())->add($this->user, $perk, 0);
        }
    }

    /** @return array<string, mixed> */
    private function play(int $id): array
    {
        return (new ScenarioPlayService())->currentState($this->user, $this->sessionOf($id));
    }

    public function testLosLogrosDeExpedicionSeEntreganAlTerminar(): void
    {
        $ids = [];
        foreach (['expeditions_finished' => 1, 'expeditions_won' => 1, 'expedition_confidence' => 80, 'expedition_comebacks' => 1] as $type => $value) {
            $ids[$type] = $this->achievement($type, $value);
        }
        $names = static fn(array $state): array => array_values(array_intersect(array_column($state['achievements'], 'name'), array_keys($ids)));

        $first = $this->start();
        self::assertSame([], $names($this->playStop($first, 'Mala')), 'La expedición sigue.');
        self::assertSame(['expeditions_finished'], $names($this->playStop($first, 'Mala')), 'Perder también cuenta como terminar.');

        $second = $this->start();
        for ($stop = 0; $stop < 4; $stop++) {
            self::assertSame([], $names($this->playStop($second, 'Buena')));
        }
        self::assertSame(['expeditions_won', 'expedition_confidence', 'expedition_comebacks'], $names($this->playStop($second, 'Buena')));
        self::assertSame(4, (int) $this->value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND title IN ("Nuevo logro: ' . implode('", "Nuevo logro: ', array_keys($ids)) . '")', [$this->user]));
    }

    public function testDejarUnaExpedicionNoDaLogros(): void
    {
        $id = $this->achievement('expeditions_finished', 1);
        (new ExpeditionService())->abandon($this->user, $this->start());
        (new Achievement())->checkAndUnlockAchievements($this->user);
        self::assertFalse((new Achievement())->hasUnlocked($this->user, $id));
    }

    public function testLosLogrosDeHabilidadesCuentanRamasCompletas(): void
    {
        $perk = $this->achievement('perks_unlocked', 1);
        $branch = $this->achievement('perk_branches', 1);
        $achievements = new Achievement();
        $this->own('escucha_activa', 'buenas_preguntas');
        $achievements->checkAndUnlockAchievements($this->user);
        self::assertSame([true, false], [$achievements->hasUnlocked($this->user, $perk), $achievements->hasUnlocked($this->user, $branch)]);
        $this->own('leer_ambiente');
        $achievements->checkAndUnlockAchievements($this->user);
        self::assertTrue($achievements->hasUnlocked($this->user, $branch));
    }

    public function testConElModoApagadoSoloSeVenLosLogrosYaObtenidos(): void
    {
        $won = $this->achievement('perks_unlocked', 1);
        $pending = $this->achievement('expeditions_won', 1);
        $this->own('explorar');
        $achievements = new Achievement();
        $achievements->checkAndUnlockAchievements($this->user);
        $visible = fn(): array => array_intersect([$won, $pending], array_map(intval(...), array_column($achievements->getAllWithUserStatus($this->user), 'id')));

        self::assertSame([$won, $pending], $visible());
        SystemSetting::setMany(['gamification_expeditions_enabled' => '0']);
        self::assertSame([$won], $visible());
    }

    private function achievement(string $type, int $value): int
    {
        return (new Achievement())->create([
            'name' => $type, 'description' => 'Descripción', 'icon' => 'trophy', 'category' => 'general',
            'requirement_type' => $type, 'requirement_value' => $value, 'points' => 10, 'is_active' => true,
        ]);
    }

    /** @param list<int> $cases */
    private function createRoute(array $cases, string $mode = 'expedicion'): int
    {
        $this->execute(
            'INSERT INTO routes (name, instructor_id, mode, scenarios_json, assigned_groups) VALUES ("Ruta", ?, ?, ?, \'["EXP1"]\')',
            [$this->createUser(['role' => 'instructor']), $mode, json_encode($cases, JSON_THROW_ON_ERROR)],
        );

        return (int) $this->value('SELECT LAST_INSERT_ID()');
    }

    private function start(): int
    {
        return (new ExpeditionService())->start($this->user, 'EXP1', $this->route);
    }

    /** @return array<string, mixed> */
    private function open(int $id): array
    {
        return (new ExpeditionService())->open($this->user, $id);
    }

    /** @return array<string, mixed> */
    private function stop(int $id): array
    {
        $expedition = $this->open($id);

        return $expedition['map']['stops'][$expedition['current_stop']];
    }

    private function sessionOf(int $id): int
    {
        $expedition = (new Expedition())->findForUser($id, $this->user);
        self::assertNotNull($expedition);

        return (int) $expedition['map']['stops'][$expedition['current_stop']]['session_id'];
    }

    private function owner(int $sessionId): int
    {
        return (int) $this->value('SELECT user_id FROM sessions WHERE id = ?', [$sessionId]);
    }

    /** @return array<string, mixed> Último estado del caso */
    private function playStop(int $id, string $choice): array
    {
        $expedition = $this->open($id);
        (new ExpeditionService())->choose($this->user, $id, $expedition['current_stop'], 0);

        return $this->finish($this->user, (new ScenarioPlayService())->currentState($this->user, $this->sessionOf($id)), $choice);
    }

    /**
     * @param array<string, mixed> $state
     * @return array<string, mixed>
     */
    private function finish(int $user, array $state, string $choice): array
    {
        while (!$state['completed']) {
            $option = array_search($choice, $state['step']['options'], true);
            self::assertIsInt($option);
            $state = (new ScenarioPlayService())->decide($user, $state['session_id'], $state['step']['number'], $option);
        }

        return $state;
    }

    private function playThrough(int $id, string $choice): void
    {
        while ($this->open($id)['status'] === 'active') {
            $this->playStop($id, $choice);
        }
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
