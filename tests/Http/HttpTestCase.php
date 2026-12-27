<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Core\Database;
use App\Models\User;
use PHPUnit\Framework\TestCase;

/**
 * Pruebas contra la aplicación servida por PHP. El servidor usa otra conexión,
 * así que los datos se guardan de verdad y se borran al terminar cada clase.
 */
abstract class HttpTestCase extends TestCase
{
    protected const string PASSWORD = 'clave-de-prueba';

    /** @var resource|null */
    private static $server = null;
    private static int $port = 0;
    /** @var array<string, int> */
    protected static array $users = [];
    /** @var array<string, string> Cookie de sesión por rol */
    private static array $cookies = [];

    public static function setUpBeforeClass(): void
    {
        self::$port = random_int(20000, 40000);
        $root = dirname(__DIR__, 2);
        $null = ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'];
        $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . self::$port, '-t', $root . '/public'], [0 => ['file', $null[1], 'r'], 1 => $null, 2 => $null], $pipes, $root);
        self::$server = $server === false ? null : $server;
        // Si algo falla antes de terminar, el servidor no debe quedar abierto.
        register_shutdown_function(self::stopServer(...));
        for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', self::$port, timeout: 0.2) === false; $i++) {
            usleep(100_000);
        }

        self::removeUsers();
        foreach (['aprendiz', 'instructor', 'admin', 'otro'] as $name) {
            self::$users[$name] = (new User())->create([
                'name' => "Http <b>{$name}</b>", 'email' => "{$name}@http.test", 'password' => password_hash(self::PASSWORD, PASSWORD_DEFAULT),
                'role' => $name === 'otro' ? 'aprendiz' : $name, 'ficha' => $name === 'aprendiz' ? 'HTTP1' : null,
            ]);
        }
        self::$cookies = [];
    }

    public static function tearDownAfterClass(): void
    {
        self::removeUsers();
        self::stopServer();
    }

    private static function stopServer(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
            self::$server = null;
        }
    }

    /**
     * @param array<string, mixed>|null $form Con datos, la petición es POST
     * @param list<string> $headers
     * @return array{status: int, body: string, headers: string, location: ?string}
     */
    protected static function request(string $path, ?array $form = null, string $as = '', array $headers = []): array
    {
        $curl = curl_init('http://127.0.0.1:' . self::$port . $path);
        assert($curl !== false);
        if (isset(self::$cookies[$as])) {
            $headers[] = 'Cookie: ' . self::$cookies[$as];
        }
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => $headers]
            + ($form === null ? [] : [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($form)]));
        $raw = (string) curl_exec($curl);
        $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $head = substr($raw, 0, $size);
        if (preg_match('/^Set-Cookie: ([^;\r\n]+)/mi', $head, $match) === 1) {
            self::$cookies[$as] = $match[1];
        }

        return [
            'status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
            'body' => substr($raw, $size),
            'headers' => $head,
            'location' => preg_match('/^Location: (\S+)/mi', $head, $match) === 1 ? $match[1] : null,
        ];
    }

    protected static function token(string $as): string
    {
        $page = self::request($as === '' ? '/login' : '/notifications', as: $as)['body'];
        self::assertSame(1, preg_match('/name="csrf-token" content="([^"]+)"/', $page, $match), 'La página no trae el token.');

        return $match[1];
    }

    /**
     * @param array<string, mixed> $form
     * @return array{status: int, body: string, headers: string, location: ?string}
     */
    protected static function send(string $path, array $form, string $as): array
    {
        self::login($as);

        return self::request($path, [...$form, 'csrf_token' => self::token($as)], $as);
    }

    protected static function login(string $as): void
    {
        if ($as === '' || isset(self::$cookies[$as])) {
            return;
        }
        $page = self::request('/login', as: $as)['body'];
        preg_match('/name="csrf-token" content="([^"]+)"/', $page, $match);
        $response = self::request('/login', ['email' => "{$as}@http.test", 'password' => self::PASSWORD, 'csrf_token' => $match[1] ?? ''], $as);
        self::assertSame(303, $response['status'], 'No se pudo iniciar sesión como ' . $as);
    }

    /** @param list<mixed> $params */
    protected static function insert(string $sql, array $params): int
    {
        $db = Database::getConnection();
        $db->prepare($sql)->execute($params);

        return (int) $db->lastInsertId();
    }

    private static function removeUsers(): void
    {
        $db = Database::getConnection();
        $db->exec("DELETE FROM programs WHERE instructor_id IN (SELECT id FROM users WHERE email LIKE '%@http.test')");
        $db->exec("DELETE FROM scenarios WHERE title LIKE 'HTTP %'");
        $db->exec('DELETE FROM login_attempts');
        $db->exec("DELETE FROM users WHERE email LIKE '%@http.test'");
    }
}
