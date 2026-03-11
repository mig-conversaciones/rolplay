<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Router;
use PHPUnit\Framework\TestCase;

/**
 * Tests para Router::url() y Router::basePath()
 * Verifica que las URLs se generen correctamente en distintos entornos.
 */
class RouterTest extends TestCase
{
    // -------------------------------------------------------------------------
    // Router::url() - generacion de URLs
    // -------------------------------------------------------------------------

    public function test_url_genera_ruta_con_slash_inicial(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $url = Router::url('/login');

        $this->assertStringStartsWith('/', $url);
        $this->assertStringEndsWith('login', $url);
    }

    public function test_url_con_subfolder_local(): void
    {
        // Simula MAMP: /rolplay/online/public/index.php
        $_SERVER['SCRIPT_NAME'] = '/rolplay/online/public/index.php';
        $_SERVER['REQUEST_URI'] = '/rolplay/online/login';

        $url = Router::url('/login');

        $this->assertStringContainsString('login', $url);
        $this->assertStringNotContainsString('public', $url);
    }

    public function test_url_con_subfolder_produccion(): void
    {
        // Simula produccion: /online/public/index.php
        $_SERVER['SCRIPT_NAME'] = '/online/public/index.php';
        $_SERVER['REQUEST_URI'] = '/online/login';

        $url = Router::url('/login');

        $this->assertStringContainsString('/online', $url);
        $this->assertStringContainsString('login', $url);
    }

    public function test_url_en_raiz_del_servidor(): void
    {
        // Document root apunta directo a /public
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/login';

        $url = Router::url('/login');

        $this->assertEquals('/login', $url);
    }

    public function test_url_no_duplica_slash(): void
    {
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/scenarios';

        $url = Router::url('/scenarios');

        $this->assertStringNotContainsString('//', $url);
    }

    // -------------------------------------------------------------------------
    // Verificacion de rutas definidas en routes.php
    // -------------------------------------------------------------------------

    public function test_rutas_no_contienen_learner_routes(): void
    {
        // BUG-02: /learner/routes no existe - debe usar /routes
        $routesContent = file_get_contents(dirname(__DIR__, 3) . '/app/routes.php');

        $this->assertStringNotContainsString(
            "'/learner/routes'",
            $routesContent,
            'La ruta /learner/routes no debe existir en routes.php'
        );
    }

    public function test_ruta_routes_existe(): void
    {
        $routesContent = file_get_contents(dirname(__DIR__, 3) . '/app/routes.php');

        $this->assertStringContainsString(
            "'/routes'",
            $routesContent,
            'La ruta /routes debe estar definida'
        );
    }
}
