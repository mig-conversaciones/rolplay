<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Env;
use App\Core\Request;
use App\Core\Router;
use App\Core\SecurityHeaders;
use App\Core\UserMessageException;
use App\Core\Validator;
use App\Models\Scenario;
use App\Services\ScenarioGeneratorService;
use App\Services\ScoreCalculator;
use App\Services\SkillName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoreTest extends TestCase
{
    /** @return iterable<string, array{string, string, string, string}> */
    public static function installations(): iterable
    {
        yield 'raíz' => ['/index.php', '/login', '/login', '/login'];
        yield 'subcarpeta sin public' => ['/online/public/index.php', '/online/login?x=1', '/online/login', '/login'];
        yield 'subcarpeta con public' => ['/online/public/index.php', '/online/public/login', '/online/public/login', '/login'];
        yield 'inicio de la subcarpeta' => ['/online/public/index.php', '/online/', '/online/login', '/'];
        yield 'prefijo parecido' => ['/online/public/index.php', '/online-2/login', '/online/login', '/online-2/login'];
    }

    #[DataProvider('installations')]
    public function testLasDireccionesRespetanLaCarpetaDeInstalacion(string $script, string $uri, string $url, string $path): void
    {
        $_SERVER['SCRIPT_NAME'] = $script;
        $_SERVER['REQUEST_URI'] = $uri;

        self::assertSame($url, Router::url('/login'));
        self::assertSame($path, Router::currentPath());
    }

    public function testTodasLasRutasExistenYSoloLasDeAccesoSonPublicas(): void
    {
        $router = new Router();
        require dirname(__DIR__, 2) . '/app/routes.php';

        $public = [];
        foreach ($router->routes() as $route) {
            self::assertTrue(method_exists('App\\Controllers\\' . $route['controller'], $route['action']), $route['controller'] . '::' . $route['action']);
            if ($route['middleware'] === null) {
                $public[] = $route['path'];
            }
            if (str_starts_with($route['path'], '/admin')) {
                self::assertSame('role:admin', $route['middleware'], $route['path']);
            }
            if (str_starts_with($route['path'], '/instructor') || str_starts_with($route['path'], '/api/programs')) {
                self::assertSame('role:instructor,admin', $route['middleware'], $route['path']);
            }
        }
        self::assertEqualsCanonicalizing(['/', '/login', '/login', '/register', '/register', '/logout'], $public);
    }

    public function testElEntornoLeeComillasYComentarios(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($file, "# comentario\nPRUEBA_A=\"con espacios\"\nPRUEBA_B=a=b\n\nPRUEBA_C=\n");
        Env::load($file);
        unlink($file);

        self::assertSame('con espacios', Env::get('PRUEBA_A'));
        self::assertSame('a=b', Env::get('PRUEBA_B'));
        self::assertSame('', Env::get('PRUEBA_C', 'x'));
        self::assertSame('x', Env::get('PRUEBA_NO_EXISTE', 'x'));
    }

    public function testElTextoSeGuardaSinCodificarYSeEscapaAlMostrarlo(): void
    {
        $_POST = ['name' => "  Ana & Luis <b>\0", 'lista' => ['x'], 'n' => '12', 'mal' => '1e3'];

        self::assertSame('Ana & Luis <b>', Request::post('name'));
        self::assertSame('', Request::post('lista'));
        self::assertSame(12, Request::postInt('n'));
        self::assertSame(0, Request::postInt('mal'));
        self::assertSame('Ana &amp; Luis &lt;b&gt;', e(Request::post('name')));
        self::assertStringNotContainsString('</script>', json_for_script(['x' => '</script><script>']));
    }

    public function testLasReglasDeValidacion(): void
    {
        $errors = Validator::validate(['name' => 'ñá', 'email' => 'x', 'n' => 0, 'vacio' => ''], ['name' => 'required|min:3', 'email' => 'email', 'n' => 'between:1,5', 'vacio' => 'max:3|email']);
        self::assertSame(['name', 'email', 'n'], array_keys($errors));

        self::assertSame([], Validator::newPassword('12345678', '12345678'));
        self::assertArrayHasKey('password', Validator::newPassword('1234567', '1234567'));
        self::assertArrayHasKey('password_confirmation', Validator::newPassword('12345678', '12345679'));
        self::assertArrayHasKey('password', Validator::newPassword(str_repeat('ñ', 40), str_repeat('ñ', 40)));
    }

    public function testPuterSoloSePermiteDondeSeUsa(): void
    {
        self::assertStringNotContainsString('puter', SecurityHeaders::all()['Content-Security-Policy']);
        self::assertStringNotContainsString('unsafe', SecurityHeaders::all()['Content-Security-Policy']);
        self::assertStringContainsString('https://js.puter.com', SecurityHeaders::all(true)['Content-Security-Policy']);
    }

    public function testElResultadoVaDeLaPeorALaMejorEleccion(): void
    {
        $options = [['scores' => ['a' => 10]], ['scores' => ['a' => 4]], ['scores' => ['a' => -2]]];

        self::assertSame(100.0, ScoreCalculator::percent([['options' => $options, 'chosen' => 0]]));
        self::assertSame(50.0, ScoreCalculator::percent([['options' => $options, 'chosen' => 1]]));
        self::assertSame(0.0, ScoreCalculator::percent([['options' => $options, 'chosen' => 2]]));
        self::assertSame(0.0, ScoreCalculator::percent([]));
        self::assertSame(['good', 'neutral', 'bad'], array_map(static fn(int $i): string => ScoreCalculator::feedbackType($options, $i), [0, 1, 2]));
        self::assertSame(0, ScoreCalculator::bestOption($options));
    }

    public function testLosDosFormatosDeEscenarioSeUnifican(): void
    {
        $old = Scenario::normalizeStepsPayload(['steps' => [['situation' => 'S', 'options' => [['text' => 'A', 'impact' => ['trabajo_equipo' => 5]]]]]]);
        $new = Scenario::normalizeStepsPayload([['text' => 'S', 'options' => [['text' => 'A', 'scores' => ['Trabajo en Equipo' => 5]]]]]);

        self::assertSame($old, $new);
        self::assertSame([], Scenario::normalizeStepsPayload(null));
        self::assertSame('Empatía', SkillName::canonical(' Empatía '));
        self::assertSame('comunicacion', SkillName::canonical('Comunicación Efectiva'));
    }

    public function testUnEscenarioGeneradoSeValidaYSusPuntajesSeLimitan(): void
    {
        $service = new ScenarioGeneratorService();
        $scenario = $service->validateScenarioPayload(['title' => '<b>T</b>', 'difficulty' => 'imposible', 'steps' => [
            ['text' => 'Uno', 'options' => [['text' => 'A', 'scores' => ['Liderazgo' => 500]], ['text' => 'B', 'scores' => ['Liderazgo' => 'x']]]],
            ['text' => 'Cierre', 'options' => []],
        ]]);

        self::assertSame('basico', $scenario['difficulty']);
        self::assertSame(['liderazgo' => 10], $scenario['steps'][0]['options'][0]['scores']);
        self::assertSame([], $scenario['steps'][0]['options'][1]['scores']);

        foreach ([[], ['steps' => 'x'], ['steps' => [['text' => 'Solo cierre']]], ['steps' => [['text' => 'P', 'options' => [['text' => 'única']]]]]] as $invalid) {
            try {
                $service->validateScenarioPayload($invalid);
                self::fail('Se aceptó un escenario inválido.');
            } catch (UserMessageException $error) {
                self::assertNotSame('', $error->getMessage());
            }
        }
    }
}
