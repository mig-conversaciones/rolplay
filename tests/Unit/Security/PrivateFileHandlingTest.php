<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use PHPUnit\Framework\TestCase;

final class PrivateFileHandlingTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = dirname(__DIR__, 3);
    }

    public function test_programas_guardan_pdf_en_storage_privado(): void
    {
        $content = file_get_contents($this->root . '/app/services/ProgramWorkflowService.php');

        $this->assertIsString($content);
        $this->assertStringContainsString("/storage/uploads/programs", $content);
        $this->assertStringContainsString("resolveStoredPdfPath", $content);
        $this->assertStringNotContainsString("/public/uploads/programs';", $content);
    }

    public function test_controlador_programa_expone_descarga_autenticada(): void
    {
        $routes = file_get_contents($this->root . '/app/routes.php');
        $controller = file_get_contents($this->root . '/app/controllers/ProgramController.php');
        $view = file_get_contents($this->root . '/app/views/programs/show.php');

        $this->assertIsString($routes);
        $this->assertIsString($controller);
        $this->assertIsString($view);
        $this->assertStringContainsString("/download-pdf", $routes);
        $this->assertStringContainsString('function downloadPdf(', $controller);
        $this->assertStringContainsString("/download-pdf", $view);
    }

    public function test_reportes_se_generan_fuera_de_public_y_se_borran_tras_descarga(): void
    {
        $service = file_get_contents($this->root . '/app/services/ReportService.php');
        $controller = file_get_contents($this->root . '/app/controllers/InstructorController.php');

        $this->assertIsString($service);
        $this->assertIsString($controller);
        $this->assertStringContainsString("/storage/reports", $service);
        $this->assertStringContainsString('@unlink($filepath);', $controller);
        $this->assertStringContainsString("X-Content-Type-Options: nosniff", $controller);
    }
}
