<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Controller;
use PHPUnit\Framework\TestCase;

/**
 * Tests para BUG-01: variable collision en Controller::validate()
 * Verifica que la validacion funcione correctamente con multiples campos.
 */
class ValidatorTest extends TestCase
{
    private Controller $controller;

    protected function setUp(): void
    {
        // Instanciamos via clase anonima porque Controller es abstract
        $this->controller = new class extends Controller {};
    }

    /** Invoca el metodo protegido validate() via Reflection */
    private function callValidate(array $data, array $rules): array
    {
        $method = new \ReflectionMethod(Controller::class, 'validate');
        $method->setAccessible(true);
        return $method->invoke($this->controller, $data, $rules);
    }

    // -------------------------------------------------------------------------
    // BUG-01: el bucle foreach sobreescribia $rules - ahora usa $ruleList
    // -------------------------------------------------------------------------

    public function test_todos_los_campos_se_validan(): void
    {
        $errors = $this->callValidate(
            ['name' => '', 'email' => '', 'password' => ''],
            ['name' => 'required', 'email' => 'required', 'password' => 'required']
        );

        $this->assertArrayHasKey('name', $errors, 'El campo name debe fallar');
        $this->assertArrayHasKey('email', $errors, 'El campo email debe fallar');
        $this->assertArrayHasKey('password', $errors, 'El campo password debe fallar');
    }

    public function test_primer_campo_no_invalida_los_siguientes(): void
    {
        // Antes del fix, solo se validaba el primer campo
        $errors = $this->callValidate(
            ['a' => '', 'b' => '', 'c' => ''],
            ['a' => 'required', 'b' => 'required', 'c' => 'required']
        );

        $this->assertCount(3, $errors, 'Deben fallar los 3 campos, no solo el primero');
    }

    public function test_campo_valido_no_genera_error(): void
    {
        $errors = $this->callValidate(
            ['name' => 'Juan', 'email' => ''],
            ['name' => 'required', 'email' => 'required']
        );

        $this->assertArrayNotHasKey('name', $errors);
        $this->assertArrayHasKey('email', $errors);
    }

    public function test_multiples_reglas_por_campo(): void
    {
        $errors = $this->callValidate(
            ['password' => 'abc'],
            ['password' => 'required|min:6|max:20']
        );

        $this->assertArrayHasKey('password', $errors);
        $this->assertStringContainsString('6', $errors['password'][0]);
    }

    public function test_regla_email_invalido(): void
    {
        $errors = $this->callValidate(
            ['email' => 'no-es-email'],
            ['email' => 'required|email']
        );

        $this->assertArrayHasKey('email', $errors);
    }

    public function test_regla_email_valido(): void
    {
        $errors = $this->callValidate(
            ['email' => 'cuenta@ejemplo.test'],
            ['email' => 'required|email']
        );

        $this->assertArrayNotHasKey('email', $errors);
    }

    public function test_datos_completos_sin_errores(): void
    {
        $errors = $this->callValidate(
            ['name' => 'Ana Lopez', 'email' => 'cuenta@ejemplo.test', 'password' => 'secreto123'],
            ['name' => 'required|min:3', 'email' => 'required|email', 'password' => 'required|min:6']
        );

        $this->assertEmpty($errors, 'Datos validos no deben producir errores');
    }
}
