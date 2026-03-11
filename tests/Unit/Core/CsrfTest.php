<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Controller;
use PHPUnit\Framework\TestCase;

/**
 * Tests para SEC-03: implementacion de tokens CSRF en Controller.
 */
class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        unset($_SESSION['csrf_token'], $_POST['csrf_token'], $_SERVER['HTTP_X_CSRF_TOKEN']);
    }

    public function test_csrfToken_genera_token_en_sesion(): void
    {
        $token = Controller::csrfToken();

        $this->assertNotEmpty($token);
        $this->assertEquals($_SESSION['csrf_token'], $token);
    }

    public function test_csrfToken_es_estable_en_la_misma_sesion(): void
    {
        $this->assertEquals(Controller::csrfToken(), Controller::csrfToken());
    }

    public function test_csrfToken_tiene_64_caracteres_hex(): void
    {
        $token = Controller::csrfToken();
        $this->assertEquals(64, strlen($token));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $token);
    }

    public function test_csrfField_retorna_input_hidden_con_token(): void
    {
        $token = Controller::csrfToken();
        $field = Controller::csrfField();

        $this->assertStringContainsString('type="hidden"', $field);
        $this->assertStringContainsString('name="csrf_token"', $field);
        $this->assertStringContainsString($token, $field);
    }

    public function test_csrfField_escapa_html(): void
    {
        $_SESSION['csrf_token'] = 'token<b>xss</b>';
        $field = Controller::csrfField();

        $this->assertStringNotContainsString('<b>', $field);
        $this->assertStringContainsString('&lt;b&gt;', $field);
    }

    public function test_csrfVerify_acepta_token_valido_en_post(): void
    {
        $token = Controller::csrfToken();
        $_POST['csrf_token'] = $token;

        $controller = new class extends Controller {};
        $method = new \ReflectionMethod(Controller::class, 'csrfVerify');
        $method->setAccessible(true);

        ob_start();
        $method->invoke($controller);
        $output = ob_get_clean();

        $this->assertEmpty($output, 'Token valido no debe producir ninguna salida');
    }

    public function test_csrfVerify_acepta_token_en_header_x_csrf(): void
    {
        $token = Controller::csrfToken();
        unset($_POST['csrf_token']);
        $_SERVER['HTTP_X_CSRF_TOKEN'] = $token;

        $controller = new class extends Controller {};
        $method = new \ReflectionMethod(Controller::class, 'csrfVerify');
        $method->setAccessible(true);

        ob_start();
        $method->invoke($controller);
        $output = ob_get_clean();

        $this->assertEmpty($output, 'Token en header X-CSRF-Token debe ser aceptado');
    }

    public function test_csrfVerify_estructura_usa_hash_equals(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/app/core/Controller.php');

        $this->assertStringContainsString('hash_equals', $source);
        $this->assertStringContainsString('HTTP_X_CSRF_TOKEN', $source);
        $this->assertStringContainsString('403', $source);
    }

    public function test_csrfVerify_no_usa_comparacion_directa(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/app/core/Controller.php');

        $this->assertStringNotContainsString(
            "\$_POST['csrf_token'] ===",
            $source,
            'No debe usar === directo - vulnerable a timing attacks'
        );
    }

    public function test_csrfToken_usa_random_bytes(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/app/core/Controller.php');
        $this->assertStringContainsString('random_bytes', $source);
        $this->assertStringContainsString('bin2hex', $source);
    }
}
