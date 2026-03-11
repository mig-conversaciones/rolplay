<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use PHPUnit\Framework\TestCase;

/**
 * Tests de cobertura estructural para SEC-03.
 * Verifica que todos los formularios y controladores POST tengan CSRF.
 */
class CsrfCoverageTest extends TestCase
{
    private string $viewsPath;
    private string $controllersPath;

    protected function setUp(): void
    {
        $this->viewsPath       = dirname(__DIR__, 3) . '/app/views';
        $this->controllersPath = dirname(__DIR__, 3) . '/app/controllers';
    }

    // -------------------------------------------------------------------------
    // Formularios HTML - deben contener csrfField()
    // -------------------------------------------------------------------------

    /** @dataProvider formViewsProvider */
    public function test_formulario_contiene_csrf_field(string $file): void
    {
        $content = file_get_contents($file);
        $this->assertStringContainsString(
            'csrfField()',
            $content,
            basename($file) . ' debe contener csrfField()'
        );
    }

    public static function formViewsProvider(): array
    {
        $base = dirname(__DIR__, 3) . '/app/views';
        return [
            'login'                  => [$base . '/auth/login.php'],
            'register'               => [$base . '/auth/register.php'],
            'achievements/create'    => [$base . '/achievements/create.php'],
            'achievements/edit'      => [$base . '/achievements/edit.php'],
            'achievements/manage'    => [$base . '/achievements/manage.php'],
            'admin/users/create'     => [$base . '/admin/users/create.php'],
            'admin/users/edit'       => [$base . '/admin/users/edit.php'],
            'admin/users/index'      => [$base . '/admin/users/index.php'],
            'admin/settings'         => [$base . '/admin/settings.php'],
            'programs/create'        => [$base . '/programs/create.php'],
            'programs/learner_index' => [$base . '/programs/learner_index.php'],
            'routes/create'          => [$base . '/routes/create.php'],
            'layouts/main'           => [$base . '/layouts/main.php'],
        ];
    }

    // -------------------------------------------------------------------------
    // Controladores POST - deben llamar csrfVerify()
    // -------------------------------------------------------------------------

    /** @dataProvider postControllersProvider */
    public function test_controlador_post_tiene_csrf_verify(string $file, string $method): void
    {
        $content = file_get_contents($file);

        // Buscamos que csrfVerify() aparezca antes de la primera logica del metodo
        $methodPos   = strpos($content, "function {$method}(");
        $csrfPos     = strpos($content, 'csrfVerify()', $methodPos ?? 0);
        $nextMethodPos = strpos($content, 'public function', ($methodPos ?? 0) + 1);

        $this->assertNotFalse(
            $csrfPos,
            basename($file) . "::{$method}() debe llamar csrfVerify()"
        );

        if ($nextMethodPos !== false) {
            $this->assertLessThan(
                $nextMethodPos,
                $csrfPos,
                "csrfVerify() debe estar dentro de {$method}(), no en otro metodo"
            );
        }
    }

    public static function postControllersProvider(): array
    {
        $base = dirname(__DIR__, 3) . '/app/controllers';
        return [
            'Auth::login'             => [$base . '/AuthController.php',        'login'],
            'Auth::register'          => [$base . '/AuthController.php',        'register'],
            'Auth::logout'            => [$base . '/AuthController.php',        'logout'],
            'Admin::storeUser'        => [$base . '/AdminController.php',       'storeUser'],
            'Admin::updateUser'       => [$base . '/AdminController.php',       'updateUser'],
            'Admin::deleteUser'       => [$base . '/AdminController.php',       'deleteUser'],
            'Admin::toggleScenario'   => [$base . '/AdminController.php',       'toggleScenario'],
            'Admin::saveSettings'     => [$base . '/AdminController.php',       'saveSettings'],
            'Achievement::store'      => [$base . '/AchievementController.php', 'store'],
            'Achievement::update'     => [$base . '/AchievementController.php', 'update'],
            'Achievement::delete'     => [$base . '/AchievementController.php', 'delete'],
            'Notification::markRead'  => [$base . '/NotificationController.php','markRead'],
            'Notification::markAll'   => [$base . '/NotificationController.php','markAllRead'],
            'Program::store'          => [$base . '/ProgramController.php',     'store'],
            'Program::delete'         => [$base . '/ProgramController.php',     'delete'],
            'Program::analyze'        => [$base . '/ProgramController.php',     'analyze'],
            'Route::store'            => [$base . '/RouteController.php',       'store'],
            'Session::startDynamic'   => [$base . '/SessionController.php',     'startDynamic'],
            'Session::submitDecision' => [$base . '/SessionController.php',     'submitDecision'],
            'Player::startSession'    => [$base . '/PlayerController.php',      'startSession'],
            'Player::recordDecision'  => [$base . '/PlayerController.php',      'recordDecision'],
        ];
    }
}
