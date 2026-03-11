<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use PHPUnit\Framework\TestCase;

/**
 * Tests estructurales para BUG-02 extra: Program::findById() fue añadido.
 * No requiere BD - verifica la existencia del metodo en el modelo.
 */
class ProgramTest extends TestCase
{
    public function test_findById_existe_en_program_model(): void
    {
        $this->assertTrue(
            method_exists(\App\Models\Program::class, 'findById'),
            'Program::findById() debe existir'
        );
    }

    public function test_findById_es_publico(): void
    {
        $reflection = new \ReflectionMethod(\App\Models\Program::class, 'findById');
        $this->assertTrue($reflection->isPublic(), 'Program::findById() debe ser publico');
    }

    public function test_findById_acepta_int(): void
    {
        $reflection = new \ReflectionMethod(\App\Models\Program::class, 'findById');
        $params = $reflection->getParameters();

        $this->assertCount(1, $params);
        $this->assertEquals('id', $params[0]->getName());
        $this->assertEquals('int', $params[0]->getType()?->getName());
    }

    public function test_findById_retorna_array_o_null(): void
    {
        $reflection = new \ReflectionMethod(\App\Models\Program::class, 'findById');
        $returnType = $reflection->getReturnType();

        $this->assertNotNull($returnType);
        $this->assertTrue($returnType->allowsNull(), 'findById() debe poder retornar null');
    }

    public function test_findByIdForInstructor_todavia_existe(): void
    {
        // Verificamos que no se rompió el método existente al agregar findById
        $this->assertTrue(
            method_exists(\App\Models\Program::class, 'findByIdForInstructor'),
            'findByIdForInstructor() no debe ser eliminado'
        );
    }
}
