<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use PHPUnit\Framework\TestCase;

final class DeploymentHardeningTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 3);
    }

    public function test_deployignore_excluye_artefactos_de_release(): void
    {
        $deployIgnore = file_get_contents($this->root . '/.deployignore');

        $this->assertIsString($deployIgnore);
        $this->assertStringContainsString('docs/', $deployIgnore);
        $this->assertStringContainsString('tests/', $deployIgnore);
        $this->assertStringContainsString('landing/', $deployIgnore);
        $this->assertStringContainsString('database/seeders/', $deployIgnore);
        $this->assertStringContainsString('vendor/**/.git/', $deployIgnore);
    }

    public function test_public_uploads_y_reports_bloquean_acceso_directo(): void
    {
        foreach (['/public/uploads/.htaccess', '/public/reports/.htaccess'] as $relativePath) {
            $content = file_get_contents($this->root . $relativePath);

            $this->assertIsString($content);
            $this->assertTrue(
                str_contains($content, 'Require all denied') || str_contains($content, 'Deny from all'),
                $relativePath . ' debe bloquear acceso directo'
            );
        }
    }

    public function test_codigo_huerfano_eliminado(): void
    {
        $this->assertFileDoesNotExist($this->root . '/app/controllers/HomeController.php');
        $this->assertFileDoesNotExist($this->root . '/app/views/home/index.php');
        $this->assertFileDoesNotExist($this->root . '/public/assets/js/components/accordion.js');
        $this->assertFileDoesNotExist($this->root . '/public/assets/js/components/modal.js');
        $this->assertFileDoesNotExist($this->root . '/public/assets/js/components/toast.js');
    }
}
