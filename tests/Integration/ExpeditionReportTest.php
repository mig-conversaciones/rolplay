<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\ExpeditionReport;
use App\Models\Route;
use App\Services\ReportService;
use Tests\DatabaseTestCase;

final class ExpeditionReportTest extends DatabaseTestCase
{
    /** @var array<string, mixed> */
    private array $route;
    private int $easy;
    private int $hard;

    protected function setUp(): void
    {
        parent::setUp();
        $this->easy = $this->createScenario();
        $this->hard = $this->createScenario(difficulty: 'avanzado');
        $this->route = $this->createRoute(['REP1', 'REP2']);
    }

    public function testResumeQuienJugoYQuienFalta(): void
    {
        $ana = $this->createUser(['ficha' => 'REP1']);
        $this->createUser(['ficha' => 'REP2']);
        $moved = $this->createUser(['ficha' => 'OTRA']);
        $this->createUser(['ficha' => 'OTRA']);
        $this->play($ana, 'won', 4);
        $this->play($ana, 'active', 1);
        $this->play($moved, 'lost', 2);
        // No cuentan: otra ruta, cuentas inactivas ni quien enseña.
        $this->play($ana, 'won', 4, $this->createRoute(['REP1'])['id']);
        $inactive = $this->createUser(['ficha' => 'REP1']);
        $this->play($inactive, 'won', 4);
        $this->execute('UPDATE users SET active = 0 WHERE id = ?', [$inactive]);
        $this->play($this->createUser(['ficha' => 'REP1', 'role' => 'instructor']), 'won', 4);

        $report = new ExpeditionReport();
        self::assertSame(['learners' => 3, 'players' => 2, 'won' => 1, 'lost' => 1, 'active' => 1], $report->summary($this->route));
        self::assertSame(['learners' => 1, 'players' => 1, 'won' => 1, 'lost' => 0, 'active' => 1], $report->summary($this->route, 'REP1'));
        self::assertSame(['OTRA', 'REP1', 'REP2'], $report->fichas($this->route));

        self::assertSame([3, 2, 1], array_map(fn(string $p): int => $report->countLearners($this->route, '', $p), ['', 'si', 'no']));
        self::assertCount(1, $report->learners($this->route, '', '', 2, 2));
        self::assertNull($report->learners($this->route, '', '', 1, 20)[2]['last_started']);
        $row = $report->learner($this->route, $ana);
        self::assertNotNull($row);
        self::assertEquals([2, 1, 5], [$row['attempts'], $row['won'], $row['furthest_stop']]);
        self::assertNull($report->learner($this->route, $this->createUser(['ficha' => 'OTRA'])));
    }

    public function testUnaRutaSinFichasEsParaTodos(): void
    {
        $route = $this->createRoute([]);
        self::assertNotNull((new ExpeditionReport())->learner($route, $this->createUser()));
    }

    public function testAvisaDeQuienNoLograSuperarla(): void
    {
        $stuck = $this->createUser(['ficha' => 'REP1']);
        $improved = $this->createUser(['ficha' => 'REP1']);
        $once = $this->createUser(['ficha' => 'REP1']);
        foreach ([[$stuck, 'lost'], [$stuck, 'lost'], [$improved, 'lost'], [$improved, 'lost'], [$improved, 'won'], [$once, 'lost'], [$once, 'abandoned']] as [$user, $status]) {
            $this->play($user, $status, 1);
        }

        self::assertSame([$stuck], array_map(intval(...), array_column((new ExpeditionReport())->needSupport($this->route, ''), 'user_id')));
    }

    public function testPromediaCompetenciasYOrdenaLosCasosDificiles(): void
    {
        $ana = $this->createUser(['ficha' => 'REP1']);
        $luis = $this->createUser(['ficha' => 'REP2']);
        $first = $this->play($ana, 'won', 4);
        $second = $this->play($luis, 'lost', 1);
        $this->session($ana, $first, $this->easy, 90, ['comunicacion' => 80, 'liderazgo' => 100]);
        $this->session($ana, $first, $this->hard, 40, ['comunicacion' => 40]);
        $this->session($luis, $second, $this->hard, 20, ['comunicacion' => 30]);
        $this->session($luis, null, $this->hard, 100, ['comunicacion' => 100]); // Práctica suelta: no cuenta.

        $report = new ExpeditionReport();
        $id = $this->route['id'];
        self::assertSame([
            ['skill' => 'comunicacion', 'average' => 50.0, 'cases' => 3],
            ['skill' => 'liderazgo', 'average' => 100.0, 'cases' => 1],
        ], $report->skills($id));
        self::assertSame(30.0, $report->skills($id, 'REP2')[0]['average']);
        self::assertSame(60.0, $report->skills($id, userId: $ana)[0]['average']);

        $cases = $report->hardestCases($id);
        self::assertEquals([[$this->hard, 30, 2], [$this->easy, 90, 1]], array_map(static fn(array $c): array => [$c['id'], $c['average'], $c['plays']], $cases));
    }

    public function testLosPdfSeGeneranConYSinDatos(): void
    {
        $empty = $this->createUser(['ficha' => 'REP2']);
        for ($i = 0; $i < 40; $i++) {
            $user = $this->createUser(['ficha' => 'REP1', 'name' => "Ñandú con un nombre muy largo para la celda número {$i}"]);
            $this->play($user, 'lost', 1);
            $this->session($user, $this->play($user, 'lost', 2), $this->easy, 35, ['comunicacion' => 35]);
        }
        $service = new ReportService();
        $learner = (new ExpeditionReport())->learner($this->route, $empty);
        self::assertNotNull($learner);

        $paths = [
            $service->expeditionRoute($this->route), $service->expeditionRoute($this->route, 'REP1', 'si'),
            $service->expeditionRoute($this->route, 'NADIE', 'no'), $service->expeditionLearner($this->route, $learner),
        ];
        $pages = [];
        foreach ($paths as $path) {
            $pdf = (string) file_get_contents($path);
            unlink($path);
            self::assertStringStartsWith('%PDF-', $pdf);
            $pages[] = preg_match_all('#/Type /Page\b#', $pdf);
        }
        self::assertGreaterThan(1, $pages[0]);
        self::assertSame([1, 1], [$pages[2], $pages[3]]);
    }

    /**
     * @param list<string> $groups
     * @return array<string, mixed>
     */
    private function createRoute(array $groups): array
    {
        $routes = new Route();
        $id = $routes->create([
            'name' => 'Ruta', 'description' => '', 'instructor_id' => $this->createUser(['role' => 'instructor']), 'mode' => 'expedicion',
            'scenario_ids' => [$this->easy, $this->hard], 'groups' => $groups, 'start_date' => '', 'end_date' => '',
        ]);

        return $routes->findById($id) ?? self::fail('No se creó la ruta.');
    }

    private function play(int $user, string $status, int $stop, ?int $route = null): int
    {
        $this->execute(
            'INSERT INTO expeditions (user_id, route_id, status, current_stop, map_json, perks_json, xp_json) VALUES (?, ?, ?, ?, "{}", "{}", "{}")',
            [$user, $route ?? $this->route['id'], $status, $stop],
        );

        return (int) $this->value('SELECT LAST_INSERT_ID()');
    }

    /** @param array<string, int> $skills */
    private function session(int $user, ?int $expedition, int $scenario, int $percent, array $skills): void
    {
        $this->execute(
            'INSERT INTO sessions (user_id, scenario_id, expedition_id, status, score_percent, skills_percent_json, scores_json) VALUES (?, ?, ?, "completed", ?, ?, "{}")',
            [$user, $scenario, $expedition, $percent, json_encode($skills, JSON_THROW_ON_ERROR)],
        );
    }
}
