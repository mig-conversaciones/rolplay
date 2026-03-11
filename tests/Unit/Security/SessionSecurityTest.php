<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use PHPUnit\Framework\TestCase;

/**
 * Tests para SEC-04: configuracion segura de cookies de sesion.
 * Verifica que public/index.php configure las cookies correctamente.
 */
class SessionSecurityTest extends TestCase
{
    private string $indexPhp;

    protected function setUp(): void
    {
        $this->indexPhp = file_get_contents(
            dirname(__DIR__, 3) . '/public/index.php'
        );
    }

    public function test_session_set_cookie_params_presente(): void
    {
        $this->assertStringContainsString(
            'session_set_cookie_params',
            $this->indexPhp
        );
    }

    public function test_httponly_habilitado(): void
    {
        $this->assertStringContainsString("'httponly' => true", $this->indexPhp);
    }

    public function test_samesite_strict(): void
    {
        $this->assertStringContainsString("'samesite' => 'Strict'", $this->indexPhp);
    }

    public function test_secure_flag_autodetectado(): void
    {
        // Debe usar $isHttps calculado desde SERVER vars, no hardcodeado
        $this->assertStringContainsString('$isHttps', $this->indexPhp);
        $this->assertMatchesRegularExpression("/'secure'\s+=>\s+\\\$isHttps/", $this->indexPhp);
    }

    public function test_display_errors_off_por_defecto(): void
    {
        // BUG-04: display_errors no debe estar hardcodeado en '1'
        $this->assertStringContainsString("ini_set('display_errors', '0')", $this->indexPhp);
    }

    public function test_display_errors_condicionado_a_app_debug(): void
    {
        $this->assertStringContainsString('APP_DEBUG', $this->indexPhp);
        $this->assertStringContainsString('getenv', $this->indexPhp);
    }

    public function test_runtime_exception_capturada(): void
    {
        // SEC-05/06: RuntimeException debe ser capturada, no die()
        $this->assertStringContainsString('catch (\RuntimeException', $this->indexPhp);
        $this->assertStringNotContainsString('die(', $this->indexPhp);
    }
}
