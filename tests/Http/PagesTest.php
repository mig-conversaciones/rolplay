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
        self::$ids['own'] = self::insert(
            'INSERT INTO scenarios (program_id, title, description, area, difficulty, steps_json, is_active) VALUES (?, ?, ?, "salud", "basico", ?, 0)',
            [self::$ids['program'], 'HTTP borrador ' . self::XSS, 'Descripción ' . self::XSS, json_encode([$step, $step, ['text' => 'Fin ' . self::XSS, 'options' => []]], JSON_THROW_ON_ERROR)],
        );
        self::insert('INSERT INTO program_soft_skills (program_id, soft_skill_name, criteria_json, description) VALUES (?, "Empatía", "[]", "Escuchar")', [self::$ids['program']]);
        self::$ids['route'] = self::insert(
            'INSERT INTO routes (name, instructor_id, scenarios_json, assigned_groups, active) VALUES (?, ?, ?, ?, 1)',
            ['Ruta ' . self::XSS, self::$users['instructor'], json_encode([self::$ids['scenario']]), json_encode(['HTTP1'])],
        );
        $cases = [self::$ids['scenario']];
        foreach (['basico', 'intermedio', 'intermedio', 'avanzado'] as $n => $difficulty) {
            $cases[] = self::insert(
                'INSERT INTO scenarios (title, description, area, difficulty, steps_json) VALUES (?, ?, "salud", ?, ?)',
                ["HTTP {$n} " . self::XSS, 'Descripción ' . self::XSS, $difficulty, json_encode([$step, $step], JSON_THROW_ON_ERROR)],
            );
        }
        self::$ids['expeditionRoute'] = self::insert(
            'INSERT INTO routes (name, description, instructor_id, mode, scenarios_json, assigned_groups, active) VALUES (?, ?, ?, "expedicion", ?, ?, 1)',
            ['Expedición ' . self::XSS, 'Descripción ' . self::XSS, self::$users['instructor'], json_encode($cases), json_encode(['HTTP1'])],
        );
        self::$ids['achievement'] = self::insert(
            'INSERT INTO achievements (name, description, icon, category, requirement_type, requirement_value, points, is_active) VALUES ("HTTP logro", "Descripción del logro", "star", "progreso", "sessions_completed", 1, 10, 1)',
            [],
        );
    }

    public static function tearDownAfterClass(): void
    {
        $db = Database::getConnection();
        $db->exec('DELETE FROM routes WHERE id IN (' . self::$ids['route'] . ', ' . self::$ids['expeditionRoute'] . ')');
        $db->exec('DELETE FROM achievements WHERE id = ' . self::$ids['achievement']);
        parent::tearDownAfterClass();
    }

    /** @return iterable<string, array{string, string}> */
    public static function pages(): iterable
    {
        $pages = [
            '' => ['/login', '/register'],
            'aprendiz' => [
                '/scenarios', '/scenarios/{scenario}', '/routes', '/routes/{route}', '/routes/{expeditionRoute}', '/skills', '/skills?desde=ruta-1&nueva=plan_b', '/avatar', '/learner/programs', '/achievements',
                '/achievements/{achievement}', '/achievements/ranking', '/achievements/ranking?type=dynamic', '/achievements/ranking?skill=liderazgo',
                '/profile', '/notifications', '/notifications?all=1',
            ],
            'instructor' => [
                '/instructor', '/instructor?ficha=HTTP1', '/instructor/aprendices', '/instructor/aprendices?name=zzz', '/instructor/aprendices/{aprendiz}/edit',
                '/instructor/routes', '/instructor/routes/create', '/instructor/routes/{route}', '/instructor/routes/{route}/edit',
                '/instructor/routes/{expeditionRoute}', '/instructor/routes/{expeditionRoute}/edit',
                '/instructor/routes/{expeditionRoute}/expeditions', '/instructor/routes/{expeditionRoute}/expeditions?ficha=HTTP1&jugo=no&page=99',
                '/instructor/routes/{expeditionRoute}/expeditions/{aprendiz}',
                '/instructor/programs', '/instructor/programs/create', '/instructor/programs/{program}',
                '/achievements/manage', '/achievements/create', '/achievements/{achievement}/edit', '/scenarios/{scenario}', '/scenarios/{scenario}/review', '/scenarios/{own}/review', '/scenarios/{own}/edit', '/profile',
            ],
            'admin' => [
                '/admin', '/admin/users', '/admin/users/create', '/admin/users/{aprendiz}/edit', '/admin/users/{admin}/edit', '/admin/scenarios',
                '/admin/settings', '/admin/logs', '/instructor', '/instructor/routes', '/instructor/programs/{program}',
                '/instructor/routes/{expeditionRoute}/expeditions', '/scenarios/{scenario}/review', '/scenarios/{scenario}/edit',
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
        yield 'aprendiz en revisión' => ['aprendiz', '/scenarios/{scenario}/review', 403];
        yield 'aprendiz en edición' => ['aprendiz', '/scenarios/{scenario}/edit', 403];
        yield 'aprendiz abre un borrador' => ['aprendiz', '/scenarios/{own}', 404];
        yield 'instructor edita un caso base' => ['instructor', '/scenarios/{scenario}/edit', 403];
        yield 'instructor abre su borrador' => ['instructor', '/scenarios/{own}', 303];
        yield 'página inexistente' => ['aprendiz', '/no-existe', 404];
        yield 'sesión ajena' => ['aprendiz', '/sessions/999999999/results', 404];
        yield 'visitante' => ['', '/scenarios', 303];
    }

    #[DataProvider('forbidden')]
    public function testRutasSinPermiso(string $role, string $path, int $status): void
    {
        self::login($role);
        self::assertSame($status, self::request(self::path($path), as: $role)['status']);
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

    public function testExpedicionCompletaDesdeElNavegador(): void
    {
        $start = self::send('/routes/' . self::$ids['expeditionRoute'] . '/expeditions', [], 'aprendiz');
        self::assertSame(303, $start['status']);
        self::assertSame(1, preg_match('#/expeditions/(\d+)#', (string) $start['location'], $match));
        $url = "/expeditions/{$match[1]}";
        self::login('otro');
        self::assertSame(404, self::request($url, as: 'otro')['status']);

        for ($stop = 0; $stop < 5; $stop++) {
            $map = self::expeditionPage($url);
            self::assertStringContainsString('Parada ' . ($stop + 1) . ' de 5', $map);
            $chosen = self::send("{$url}/choose", ['stop' => $stop, 'option' => 0], 'aprendiz');
            self::assertStringEndsWith("{$url}/play", (string) $chosen['location']);
            self::expeditionPage("{$url}/play");
            self::expeditionPage($url); // Con un caso a la mitad.

            $state = json_decode(self::send("/api{$url}/case", [], 'aprendiz')['body'], true);
            self::assertArrayNotHasKey('scores', $state['step']);
            while (!$state['completed']) {
                $state = json_decode(self::send("/api/sessions/{$state['session_id']}/decisions", [
                    'step' => $state['step']['number'], 'option' => array_search($stop === 0 ? 'Regular' : 'Buena', $state['step']['options'], true),
                ], 'aprendiz')['body'], true);
            }
            self::assertStringContainsString('Volver al mapa', self::expeditionPage("/sessions/{$state['session_id']}/results"));
        }
        self::assertStringContainsString('¡Completaste la expedición!', self::expeditionPage($url));
        $id = basename($url);
        self::assertStringContainsString('Explorar', self::expeditionPage("/skills?desde=expedicion-{$id}"));
        $bought = self::send('/skills', ['perk' => 'escucha_activa', 'desde' => "expedicion-{$id}"], 'aprendiz');
        self::assertStringEndsWith("/skills?nueva=escucha_activa&desde=expedicion-{$id}", (string) $bought['location']);
        self::assertStringContainsString('Ya es tuya', self::expeditionPage('/skills'));
        self::assertSame(404, self::send('/skills', ['perk' => '../x'], 'aprendiz')['status']);
        self::assertStringContainsString('Ver resumen', self::expeditionPage('/routes/' . self::$ids['expeditionRoute']));
        self::assertSame(200, self::request('/profile', as: 'aprendiz')['status']);

        // Lo que ve quien enseña.
        $report = '/instructor/routes/' . self::$ids['expeditionRoute'] . '/expeditions';
        foreach (['' => 'El final', '/' . self::$users['aprendiz'] => 'Para conversar'] as $page => $text) {
            $body = self::expeditionPage($report . $page, 'instructor');
            self::assertStringContainsString($text, $body);
            self::assertSame(403, self::request($report . $page, as: 'aprendiz')['status']);
            self::assertStringContainsString($report . $page . '/pdf', $body);
            $pdf = self::request($report . $page . '/pdf', as: 'instructor');
            self::assertSame(200, $pdf['status']);
            self::assertStringStartsWith('%PDF-', $pdf['body']);
            self::assertSame(403, self::request($report . $page . '/pdf', as: 'aprendiz')['status']);
        }
        self::assertStringContainsString('/pdf?ficha=HTTP1&amp;jugo=si', self::expeditionPage($report . '?ficha=HTTP1&jugo=si', 'instructor'));
        self::assertSame(404, self::request($report . '/' . self::$users['otro'] . '/pdf', as: 'instructor')['status']);
        self::assertSame(404, self::request($report . '/' . self::$users['otro'], as: 'instructor')['status']);
        self::insert('UPDATE routes SET instructor_id = ? WHERE id = ?', [self::$users['admin'], self::$ids['expeditionRoute']]);
        foreach (['', '/pdf', '/' . self::$users['aprendiz'] . '/pdf'] as $page) {
            self::assertSame(404, self::request($report . $page, as: 'instructor')['status']);
        }
        self::insert('UPDATE routes SET instructor_id = ? WHERE id = ?', [self::$users['instructor'], self::$ids['expeditionRoute']]);
    }

    public function testAdministracionApagaYEnciendeElModoExpedicion(): void
    {
        $route = '/routes/' . self::$ids['expeditionRoute'];
        $url = parse_url((string) self::send("{$route}/expeditions", [], 'aprendiz')['location'], PHP_URL_PATH);
        self::assertIsString($url);
        $settings = Database::getConnection()->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll(\PDO::FETCH_KEY_PAIR);
        $form = ['app_name' => 'RolPlay EDU', 'gamification_achievements_enabled' => '1', 'gamification_ranking_enabled' => '1', 'gamification_notifications_enabled' => '1', 'puter_enabled' => '1'];

        try {
            self::assertSame(303, self::send('/admin/settings', $form, 'admin')['status']);
            self::assertDoesNotMatchRegularExpression('/gamification_expeditions_enabled"[^>]* checked/', self::expeditionPage('/admin/settings', 'admin'));
            self::assertStringContainsString('Continuar expedición', self::expeditionPage($route));
            self::assertStringNotContainsString('href="/skills"', self::expeditionPage('/routes'));
            self::expeditionPage($url);
            self::assertStringContainsString('apagó el modo', self::expeditionPage('/instructor' . $route, 'instructor'));
            self::assertStringContainsString('apagó el modo', self::expeditionPage("/instructor{$route}/edit", 'instructor'));

            self::send("{$url}/abandon", [], 'aprendiz');
            self::assertStringContainsString('Practicar los escenarios', self::expeditionPage($url));
            self::assertStringNotContainsString('Continuar expedición', self::expeditionPage($route));
            self::assertStringEndsWith($route, (string) self::send("{$route}/expeditions", [], 'aprendiz')['location']);
            self::assertStringContainsString('está apagado por ahora', self::expeditionPage($route));

            self::send('/admin/settings', [...$form, 'gamification_expeditions_enabled' => '1'], 'admin');
            self::assertMatchesRegularExpression('/gamification_expeditions_enabled"[^>]* checked/', self::expeditionPage('/admin/settings', 'admin'));
            self::assertStringContainsString('Modo expedición', self::expeditionPage($route));
        } finally {
            Database::getConnection()->exec('DELETE FROM system_settings');
            foreach ($settings as $key => $value) {
                self::insert('INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)', [$key, $value]);
            }
        }
    }

    public function testElPersonajeSoloAceptaPiezasDelCatalogo(): void
    {
        $avatar = ['skin' => 's4', 'hair' => 'rizado', 'hairColor' => 'negro', 'outfit' => 'buzo', 'color' => 'azul', 'accessory' => 'gafas'];
        self::login('otro');
        $saved = self::send('/avatar', $avatar, 'otro');
        self::assertSame(303, $saved['status']);
        self::assertMatchesRegularExpression('/value="rizado"\s+checked/', self::request('/avatar', as: 'otro')['body']);

        self::send('/avatar', [...$avatar, 'hair' => 'corto', 'accessory' => 'laureles'], 'otro');
        self::assertMatchesRegularExpression('/value="rizado"\s+checked/', self::request('/avatar', as: 'otro')['body']);
    }

    private static function expeditionPage(string $path, string $as = 'aprendiz'): string
    {
        self::login($as);
        $response = self::request($path, as: $as);
        self::assertSame(200, $response['status'], $path);
        self::assertStringNotContainsString('<img src=x', $response['body'], $path);
        self::assertUniqueIds($response['body']);

        return $response['body'];
    }

    public function testUnCasoSeCorrigeSeApruebaYLlegaALosAprendices(): void
    {
        $id = self::$ids['own'];
        $path = "/scenarios/{$id}";
        $route = ['name' => 'Ruta con borrador', 'mode' => 'lista', 'scenario_ids' => [$id]];
        self::assertStringContainsString('solo admite casos publicados', self::send('/instructor/routes', $route, 'instructor')['body']);
        self::assertSame(404, self::send("/api{$path}/start", [], 'aprendiz')['status']);
        foreach (['', '/approve', '/hide'] as $action) {
            self::assertSame(403, self::send($path . $action, ['complete' => '1'], 'aprendiz')['status']);
        }
        self::assertSame(403, self::send('/scenarios/' . self::$ids['scenario'] . '/approve', [], 'instructor')['status']);

        $form = self::formValues(self::expeditionPage("{$path}/edit", 'instructor'));
        $stale = $form['revision'];
        self::assertSame(422, self::send($path, [...$form, 'complete' => ''], 'instructor')['status']);
        $invalid = self::send($path, [...$form, 'title' => ''], 'instructor');
        self::assertSame(422, $invalid['status']);
        self::assertStringContainsString('aria-invalid="true"', $invalid['body']);
        self::assertStringContainsString('value="' . $stale . '"', $invalid['body']);

        $form['title'] = 'HTTP corregido ' . self::XSS;
        $form['decisions'][0]['options'][0]['text'] = 'Escuchar primero';
        self::assertSame(303, self::send($path, $form, 'instructor')['status']);
        self::assertStringContainsString('Escuchar primero', self::expeditionPage("{$path}/review", 'instructor'));

        // Aprobar o guardar sobre una versión anterior no pasa por alto el cambio.
        self::send("{$path}/approve", ['revision' => $stale], 'instructor');
        self::assertStringContainsString('El caso cambió', $page = self::expeditionPage("{$path}/review", 'instructor'));
        self::assertStringContainsString('mientras lo editabas', self::send($path, $form, 'instructor')['body']);

        self::send("{$path}/approve", ['revision' => self::formValues($page)['revision']], 'instructor');
        self::assertStringContainsString('Http &lt;b&gt;instructor', self::expeditionPage("{$path}/review", 'instructor'));
        self::assertSame(200, self::send("/api{$path}/start", [], 'aprendiz')['status']);

        self::send("{$path}/hide", [], 'instructor');
        self::assertSame(404, self::send("/api{$path}/start", [], 'aprendiz')['status']);
        self::assertStringContainsString('Volver a mostrar', self::expeditionPage("{$path}/review", 'instructor'));
    }

    /** @return array<string, mixed> Los campos de la página, como los enviaría el navegador */
    private static function formValues(string $html): array
    {
        $document = \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $pairs = [];
        foreach ($document->querySelectorAll('main input[name], main textarea[name], main select[name]') as $field) {
            $name = (string) $field->getAttribute('name');
            $value = match (strtolower($field->tagName)) {
                'textarea' => (string) $field->textContent,
                'select' => (string) $field->querySelector('option[selected]')?->getAttribute('value'),
                default => (string) $field->getAttribute('value'),
            };
            $pairs[] = rawurlencode($name) . '=' . rawurlencode($value);
        }
        parse_str(implode('&', $pairs), $values);
        unset($values['csrf_token']);

        return $values;
    }

    public function testUnaExpedicionNecesitaCincoEscenarios(): void
    {
        $form = ['name' => 'Ruta corta', 'mode' => 'expedicion', 'scenario_ids' => [self::$ids['scenario']]];
        $response = self::send('/instructor/routes', $form, 'instructor');
        self::assertSame(422, $response['status']);
        self::assertStringContainsString('al menos 5 escenarios', $response['body']);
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
