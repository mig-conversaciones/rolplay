<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Achievement;
use App\Models\LoginAttempt;
use App\Models\Program;
use App\Models\Route;
use App\Models\User;
use App\Services\AdminMaintenanceService;
use App\Services\EncodedTextRepair;
use App\Services\ProgramWorkflowService;
use App\Services\ReportService;
use App\Services\ScenarioPlayService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\DatabaseTestCase;

final class ModelsTest extends DatabaseTestCase
{
    public function testElInicioDeSesionSeBloqueaTrasCincoFallosDeLaMismaRed(): void
    {
        $attempts = new LoginAttempt();
        for ($i = 0; $i < 5; $i++) {
            self::assertFalse($attempts->isBlocked('Ana@example.test', '10.0.0.1'));
            $attempts->record('ana@example.test', '10.0.0.1');
        }

        self::assertTrue($attempts->isBlocked('ANA@example.test', '10.0.0.1'));
        self::assertFalse($attempts->isBlocked('ana@example.test', '10.0.0.2'), 'Otra red puede entrar');
        self::assertFalse($attempts->isBlocked('luis@example.test', '10.0.0.1'), 'Otra cuenta del mismo salón puede entrar');

        $attempts->clear('ana@example.test', '10.0.0.1');
        self::assertFalse($attempts->isBlocked('ana@example.test', '10.0.0.1'));
    }

    public function testLosIntentosAntiguosNoCuentan(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $this->execute('INSERT INTO login_attempts (account_key, ip, attempted_at) VALUES (?, "10.0.0.1", NOW() - INTERVAL 20 MINUTE)', [hash('sha256', 'ana@example.test')]);
        }
        self::assertFalse((new LoginAttempt())->isBlocked('ana@example.test', '10.0.0.1'));
    }

    /** @return iterable<string, array{string, int, bool}> */
    public static function requirements(): iterable
    {
        yield 'primera simulación' => ['sessions_completed', 1, true];
        yield 'dos simulaciones' => ['sessions_completed', 2, false];
        yield 'promedio' => ['avg_score', 95, true];
        yield 'competencias presentes' => ['competence_comunicacion', 80, true];
        yield 'faltan competencias' => ['all_competences', 80, false];
        yield 'área' => ['area_salud', 1, true];
        yield 'otra área' => ['area_comercio', 1, false];
        yield 'dificultad' => ['difficulty_basico', 1, true];
        yield 'rapidez' => ['completion_time', 10, true];
        yield 'racha' => ['streak', 1, true];
        yield 'racha larga' => ['streak', 3, false];
        yield 'perfil sin ficha' => ['profile_complete', 1, false];
        yield 'requisito desconocido' => ['interactions_count', 0, false];
    }

    #[DataProvider('requirements')]
    public function testLosLogrosCompruebanSuRequisito(string $type, int $value, bool $expected): void
    {
        $achievements = new Achievement();
        $id = $achievements->create([
            'name' => 'Logro', 'description' => 'Descripción', 'icon' => 'trophy', 'category' => 'general',
            'requirement_type' => $type, 'requirement_value' => $value, 'points' => 10, 'is_active' => true,
        ]);
        $user = $this->createUser();
        $this->completeScenario($user);

        self::assertSame($expected, $achievements->hasUnlocked($user, $id));
        self::assertSame([], $achievements->checkAndUnlockAchievements($user), 'Un logro no se entrega dos veces');
    }

    public function testElRankingNoExponeCorreosYOrdenaPorCompetencia(): void
    {
        $user = $this->createUser();
        $this->completeScenario($user);
        $ranking = (new Achievement())->rankingBySkill('comunicacion', 50);

        self::assertContains($user, array_column($ranking, 'id'));
        self::assertArrayNotHasKey('email', $ranking[0]);
        self::assertNotEmpty((new Achievement())->rankingByPoints(50));
        self::assertSame([], (new Achievement())->rankingBySkill('inexistente"\'', 50));
    }

    public function testUnaRutaSeCreaSeEditaYSoloSeMuestraASuFicha(): void
    {
        $routes = new Route();
        $scenario = $this->createScenario();
        $data = ['name' => 'Ruta', 'description' => '', 'scenario_ids' => [$scenario], 'groups' => ['2500'], 'start_date' => '', 'end_date' => ''];
        $id = $routes->create([...$data, 'instructor_id' => $this->createUser(['role' => 'instructor'])]);

        self::assertContains($id, array_column($routes->listForLearnerByFicha('2500'), 'id'));
        self::assertNotContains($id, array_column($routes->listForLearnerByFicha('9999'), 'id'));
        self::assertNotContains($id, array_column($routes->listForLearnerByFicha(''), 'id'));
        $other = $this->createUser(['role' => 'instructor']);
        self::assertNull($routes->findManageable($id, $other, 'instructor'));
        self::assertNotNull($routes->findManageable($id, $other, 'admin'));

        $routes->update($id, [...$data, 'end_date' => '2020-01-01']);
        self::assertNotContains($id, array_column($routes->listForLearnerByFicha('2500'), 'id'), 'Una ruta vencida no se muestra');

        $routes->removeScenarioFromAllRoutes($scenario);
        self::assertSame([], $routes->findById($id)['scenario_ids'] ?? null);
    }

    public function testUnUsuarioPuedeQuedarSinFichaYLosComodinesSeBuscanLiteralmente(): void
    {
        $users = new User();
        $id = $this->createUser(['ficha' => '2500', 'name' => 'Nombre 100%']);
        $users->update($id, ['ficha' => null]);

        self::assertNull($users->findById($id)['ficha'] ?? null);
        self::assertSame(1, $users->countFiltered(['name' => '100%']));
        self::assertSame(0, $users->countFiltered(['name' => '1_0%']));
    }

    public function testUnAnalisisDelNavegadorSeLimpiaAntesDeGuardarse(): void
    {
        $workflow = new ProgramWorkflowService();
        $analysis = $workflow->cleanAnalysis([
            'nombre' => 'Programa', 'intruso' => 'x', 'competencias' => ['Una', ['anidada'], ''], 'sector' => 'SALUD',
            'soft_skills' => [['nombre' => 'Empatía', 'peso' => 'muchísimo'], 'basura'],
        ]);
        self::assertArrayNotHasKey('intruso', $analysis);
        self::assertSame(['Una'], $analysis['competencias']);
        self::assertCount(1, $analysis['soft_skills']);

        $id = $workflow->createProgram($this->createUser(['role' => 'instructor']), ['title' => 'P', 'codigo_programa' => '', 'competencias' => "Una\nDos", 'perfil_egreso' => 'Perfil'], $analysis, null, null);
        $program = (new Program())->findById($id);
        self::assertNotNull($program);
        self::assertSame('salud', $program['sector']);
        self::assertSame('completed', $program['status']);
        self::assertSame('success', $workflow->analyzeProgram($program)['type']);
    }

    public function testLaRutaDelPdfNoPuedeSalirDeSuCarpeta(): void
    {
        $workflow = new ProgramWorkflowService();
        self::assertNull($workflow->resolveStoredPdfPath('../../.env'));
        self::assertNull($workflow->resolveStoredPdfPath('../../composer.json'));
        self::assertNull($workflow->resolveStoredPdfPath(''));
    }

    public function testLosInformesPdfSeGeneran(): void
    {
        $user = $this->createUser(['ficha' => 'F/25 "ñ"', 'name' => 'María Ñáñez con un nombre bastante largo para la celda']);
        $this->completeScenario($user);
        $service = new ReportService();

        foreach ([$service->individual($user), $service->group('F/25 "ñ"')] as $path) {
            self::assertStringStartsWith('%PDF-', (string) file_get_contents($path));
            self::assertMatchesRegularExpression('/^[A-Za-z0-9_.-]+$/', basename($path));
            unlink($path);
        }
    }

    public function testLaCopiaDeSeguridadIncluyeLosDatos(): void
    {
        $this->createUser(['name' => "O'Brien"]);
        $path = dirname(__DIR__, 2) . '/storage/backup/' . (new AdminMaintenanceService())->backupDatabase();
        $sql = (string) file_get_contents($path);
        unlink($path);

        self::assertStringContainsString('CREATE TABLE `users`', $sql);
        self::assertStringContainsString("O\\'Brien", $sql);
    }

    public function testLosTextosCodificadosSeInformanYLuegoSeCorrigen(): void
    {
        $id = $this->createUser(['name' => 'Ana &amp;amp; Luis O&#039;Hara &quot;x&quot;']);
        $clean = $this->createUser(['name' => 'Pérez & Cía; <b>']);
        $repair = new EncodedTextRepair();

        self::assertSame([$id], array_column($repair->find(), 'id'));
        self::assertStringContainsString('&amp;', (new User())->findById($id)['name'] ?? '', 'Informar no cambia nada');
        self::assertSame(1, $repair->apply());
        self::assertSame('Ana & Luis O\'Hara "x"', (new User())->findById($id)['name'] ?? null);
        self::assertSame('Pérez & Cía; <b>', (new User())->findById($clean)['name'] ?? null);
        self::assertSame([], $repair->find());
    }

    private function completeScenario(int $user): void
    {
        $service = new ScenarioPlayService();
        $state = $service->start($user, $this->createScenario());
        while (!$state['completed']) {
            $state = $service->decide($user, $state['session_id'], $state['step']['number'], (int) array_search('Buena', $state['step']['options'], true));
        }
    }
}
