<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Core\Database;
use PHPUnit\Framework\Attributes\DataProvider;

final class PagesTest extends HttpTestCase
{
    private const string XSS = '<img src=x onerror=alert(1)>';

    /** @var array<string, int> */
    private static array $ids = [];

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        $option = static fn(string $text, int $points): array => ['text' => $text, 'scores' => ['comunicacion' => $points], 'feedbackText' => 'Porque sí ' . self::XSS];
        $step = ['text' => 'Situación ' . self::XSS, 'options' => [$option('Buena', 10), $option('Regular', 4), $option('Mala', -5)]];
        self::$ids['scenario'] = self::insert(
            'INSERT INTO scenarios (title, description, area, difficulty, steps_json) VALUES (?, ?, "salud", "basico", ?)',
            ['HTTP ' . self::XSS, 'Descripción ' . self::XSS, json_encode([$step, $step], JSON_THROW_ON_ERROR)],
        );
        self::$ids['program'] = self::insert(
            'INSERT INTO programs (instructor_id, title, sector, status, competencias_text, perfil_egreso_text) VALUES (?, ?, "salud", "completed", "Atender personas", "Perfil")',
            [self::$users['instructor'], 'Programa ' . self::XSS],
        );
        self::insert('INSERT INTO program_soft_skills (program_id, soft_skill_name, criteria_json, description) VALUES (?, "Empatía", "[]", "Escuchar")', [self::$ids['program']]);
        self::$ids['route'] = self::insert(
            'INSERT INTO routes (name, instructor_id, scenarios_json, assigned_groups, active) VALUES (?, ?, ?, ?, 1)',
            ['Ruta ' . self::XSS, self::$users['instructor'], json_encode([self::$ids['scenario']]), json_encode(['HTTP1'])],
        );
        self::$ids['achievement'] = self::insert(
            'INSERT INTO achievements (name, description, icon, category, requirement_type, requirement_value, points, is_active) VALUES ("HTTP logro", "Descripción del logro", "star", "progreso", "sessions_completed", 1, 10, 1)',
            [],
        );
    }

    public static function tearDownAfterClass(): void
    {
        $db = Database::getConnection();
        $db->exec('DELETE FROM routes WHERE id = ' . self::$ids['route']);
        $db->exec('DELETE FROM achievements WHERE id = ' . self::$ids['achievement']);
        parent::tearDownAfterClass();
    }

    /** @return iterable<string, array{string, string}> */
    public static function pages(): iterable
    {
        $pages = [
            '' => ['/login', '/register'],
            'aprendiz' => [
                '/scenarios', '/scenarios/{scenario}', '/routes', '/routes/{route}', '/learner/programs', '/achievements',
                '/achievements/{achievement}', '/achievements/ranking', '/achievements/ranking?type=dynamic', '/achievements/ranking?skill=liderazgo',
                '/profile', '/notifications', '/notifications?all=1',
            ],
            'instructor' => [
                '/instructor', '/instructor?ficha=HTTP1', '/instructor/aprendices', '/instructor/aprendices?name=zzz', '/instructor/aprendices/{aprendiz}/edit',
                '/instructor/routes', '/instructor/routes/create', '/instructor/routes/{route}', '/instructor/routes/{route}/edit',
                '/instructor/programs', '/instructor/programs/create', '/instructor/programs/{program}',
                '/achievements/manage', '/achievements/create', '/achievements/{achievement}/edit', '/scenarios/{scenario}', '/profile',
            ],
            'admin' => [
                '/admin', '/admin/users', '/admin/users/create', '/admin/users/{aprendiz}/edit', '/admin/users/{admin}/edit', '/admin/scenarios',
                '/admin/settings', '/admin/logs', '/instructor', '/instructor/routes', '/instructor/programs/{program}',
            ],
        ];
        foreach ($pages as $role => $paths) {
            foreach ($paths as $path) {
                yield ($role ?: 'visitante') . ' ' . $path => [$role, $path];
            }
        }
    }

    #[DataProvider('pages')]
    public function testPaginaSeMuestraCompletaYEscapada(string $role, string $path): void
    {
        self::login($role);
        $response = self::request(self::path($path), as: $role);

        self::assertSame(200, $response['status'], substr(strip_tags($response['body']), 0, 400));
        self::assertStringContainsString('</html>', $response['body']);
        self::assertStringNotContainsString('<img src=x', $response['body']);
        self::assertStringNotContainsString('<b>', $response['body']);
        // La política de seguridad bloquea estilos y programas escritos en la página.
        self::assertDoesNotMatchRegularExpression('/\sstyle="|\son[a-z]+="/', $response['body']);
        self::assertDoesNotMatchRegularExpression('#<script(?![^>]*(?:src=|application/json))#', $response['body']);
        self::assertStringContainsString("script-src 'self'", $response['headers']);
        self::assertUniqueIds($response['body']);
    }

    /** @return iterable<string, array{string, string, int}> */
    public static function forbidden(): iterable
    {
        yield 'aprendiz en administración' => ['aprendiz', '/admin/users', 403];
        yield 'aprendiz en seguimiento' => ['aprendiz', '/instructor', 403];
        yield 'aprendiz en gestión de logros' => ['aprendiz', '/achievements/manage', 403];
        yield 'instructor en administración' => ['instructor', '/admin/settings', 403];
        yield 'página inexistente' => ['aprendiz', '/no-existe', 404];
        yield 'sesión ajena' => ['aprendiz', '/sessions/999999999/results', 404];
        yield 'visitante' => ['', '/scenarios', 303];
    }

    #[DataProvider('forbidden')]
    public function testRutasSinPermiso(string $role, string $path, int $status): void
    {
        self::login($role);
        self::assertSame($status, self::request($path, as: $role)['status']);
    }

    public function testPartidaCompletaPorLaApi(): void
    {
        self::login('aprendiz');
        $headers = ['Accept: application/json', 'X-CSRF-Token: ' . self::token('aprendiz')];
        $call = static function (string $path, array $form = [], string $as = 'aprendiz') use ($headers): array {
            $response = self::request($path, ['_' => '', ...$form], $as, $headers);
            return [$response['status'], json_decode($response['body'], true)];
        };

        [$status, $state] = $call('/api/scenarios/' . self::$ids['scenario'] . '/start');
        self::assertSame(200, $status);
        self::assertSame(2, $state['total']);
        self::assertArrayNotHasKey('scores', $state['step']);
        $id = $state['session_id'];

        foreach ([1, 2] as $step) {
            // Los puntajes enviados por el navegador no cuentan.
            [$status, $state] = $call("/api/sessions/{$id}/decisions", [
                'step' => $step, 'option' => array_search('Mala', $state['step']['options'], true), 'scores_impact' => '{"comunicacion":9999}',
            ]);
            self::assertSame(200, $status);
            self::assertSame('bad', $state['feedback']['type']);
        }
        self::assertTrue($state['completed']);
        self::assertSame(409, $call("/api/sessions/{$id}/decisions", ['step' => 2, 'option' => 0])[0]);

        $results = self::request("/sessions/{$id}/results", as: 'aprendiz');
        self::assertSame(200, $results['status']);
        self::assertStringNotContainsString('<img src=x', $results['body']);
        self::assertStringContainsString('Funcionaba mejor:', $results['body']);
        self::assertSame(200, self::request('/profile', as: 'aprendiz')['status']);
        self::assertSame(200, self::request('/profile/scenarios/' . self::$ids['scenario'] . '/history', as: 'aprendiz')['status']);

        self::login('otro');
        self::assertSame(404, self::request("/sessions/{$id}/results", as: 'otro')['status']);
        self::assertSame(404, self::request("/api/sessions/{$id}", as: 'otro')['status']);
    }

    public function testSimulacionDePrograma(): void
    {
        $start = self::send('/learner/programs/' . self::$ids['program'] . '/start-dynamic', [], 'aprendiz');
        self::assertSame(303, $start['status']);
        self::assertSame(1, preg_match('#/sessions/(\d+)/play#', (string) $start['location'], $match));
        foreach ([1, 2, 3] as $stage) {
            $page = self::request("/sessions/{$match[1]}/play", as: 'aprendiz');
            self::assertSame(200, $page['status']);
            self::assertStringNotContainsString('<img src=x', $page['body']);
            self::assertStringContainsString("Etapa {$stage} de 3", $page['body']);
            $result = self::send("/api/sessions/{$match[1]}/stages", ['stage' => $stage, 'option' => 0], 'aprendiz');
            self::assertSame($stage === 3, json_decode($result['body'], true)['completed']);
        }
        self::assertSame(200, self::request("/sessions/{$match[1]}/results", as: 'aprendiz')['status']);
    }

    public function testFormulariosInvalidosConservanDatosYMarcanElError(): void
    {
        foreach ([
            ['instructor', '/instructor/routes', ['name' => 'ab']],
            ['instructor', '/instructor/programs', ['title' => 'ab']],
            ['instructor', '/achievements', ['name' => 'ab']],
            ['instructor', '/instructor/aprendices/' . self::$users['aprendiz'], ['name' => 'ab']],
            ['admin', '/admin/users', ['name' => 'ab']],
            ['admin', '/admin/users/' . self::$users['aprendiz'], ['name' => 'ab']],
            ['aprendiz', '/profile/update', ['name' => 'ab']],
            ['aprendiz', '/profile/password', ['new_password' => 'corta']],
        ] as [$role, $path, $form]) {
            $response = self::send($path, $form, $role);
            self::assertSame(422, $response['status'], $path);
            self::assertStringContainsString('aria-invalid="true"', $response['body'], $path);
            self::assertStringContainsString('</html>', $response['body'], $path);
        }
    }

    public function testSinTokenSeRechaza(): void
    {
        self::login('aprendiz');
        self::assertSame(419, self::request('/profile/update', ['name' => 'Otra persona', 'email' => 'x@http.test'], 'aprendiz')['status']);
    }

    public function testInformesEnPdf(): void
    {
        self::login('instructor');
        foreach (['/instructor/reports/individual/' . self::$users['aprendiz'], '/instructor/reports/group?ficha=HTTP1'] as $path) {
            $response = self::request($path, as: 'instructor');
            self::assertSame(200, $response['status'], $path);
            self::assertStringStartsWith('%PDF-', $response['body'], $path);
        }
    }

    public function testBloqueoTrasVariosIntentos(): void
    {
        $token = self::token('');
        $status = 0;
        for ($i = 0; $i < 12 && $status !== 429; $i++) {
            $status = self::request('/login', ['email' => 'nadie@http.test', 'password' => 'incorrecta', 'csrf_token' => $token], '')['status'];
        }
        self::assertSame(429, $status);
    }

    private static function path(string $path): string
    {
        return preg_replace_callback('/\{(\w+)\}/', static fn(array $m): string => (string) (self::$ids[$m[1]] ?? self::$users[$m[1]]), $path) ?? $path;
    }

    private static function assertUniqueIds(string $html): void
    {
        preg_match_all('/\sid="([^"]+)"/', $html, $matches);
        self::assertSame([], array_keys(array_filter(array_count_values($matches[1]), static fn(int $n): bool => $n > 1)), 'Hay identificadores repetidos.');
    }
}
