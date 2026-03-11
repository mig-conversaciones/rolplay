<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Env;
use PHPUnit\Framework\TestCase;

/**
 * Tests para Env::load() y configuracion del entorno.
 * Verifica CONF-02: .env carga correctamente sin variables obsoletas.
 */
class EnvTest extends TestCase
{
    private string $envPath;

    protected function setUp(): void
    {
        $this->envPath = dirname(__DIR__, 3) . '/.env';
    }

    public function test_env_archivo_existe(): void
    {
        $this->assertFileExists($this->envPath);
    }

    public function test_env_carga_variables_basicas(): void
    {
        Env::load($this->envPath);

        $this->assertNotEmpty($_ENV['APP_NAME'] ?? '');
        $this->assertNotEmpty($_ENV['DB_HOST'] ?? '');
        $this->assertNotEmpty($_ENV['APP_TIMEZONE'] ?? '');
    }

    public function test_env_no_contiene_variables_jwt_obsoletas(): void
    {
        $content = file_get_contents($this->envPath);

        $this->assertStringNotContainsString(
            'JWT_SECRET',
            $content,
            'JWT_SECRET fue eliminado por no tener implementacion'
        );
        $this->assertStringNotContainsString(
            'JWT_EXPIRATION',
            $content
        );
    }

    public function test_env_no_contiene_puter_api_key(): void
    {
        $content = file_get_contents($this->envPath);

        $this->assertStringNotContainsString(
            'PUTER_API_KEY',
            $content,
            'PUTER_API_KEY fue eliminado por ser deprecated'
        );
        $this->assertStringNotContainsString(
            'PUTER_API_URL',
            $content
        );
    }

    public function test_env_contiene_gemini_config(): void
    {
        Env::load($this->envPath);

        $this->assertArrayHasKey('GEMINI_API_KEY', $_ENV);
        $this->assertArrayHasKey('GEMINI_MODEL', $_ENV);
        $this->assertArrayHasKey('GEMINI_BASE_URL', $_ENV);
    }

    public function test_env_password_db_no_expuesta_en_config(): void
    {
        // SEC-01: config/database.php no debe tener password hardcodeada
        $configContent = file_get_contents(dirname(__DIR__, 3) . '/config/database.php');

        $this->assertStringNotContainsString(
            'Cjs9FLutbr2026',
            $configContent,
            'La password de produccion no debe estar hardcodeada en config/database.php'
        );
    }

    public function test_config_database_usa_env(): void
    {
        $configContent = file_get_contents(dirname(__DIR__, 3) . '/config/database.php');

        $this->assertStringContainsString('$_ENV[', $configContent);
        $this->assertStringContainsString('DB_PASSWORD', $configContent);
    }
}
