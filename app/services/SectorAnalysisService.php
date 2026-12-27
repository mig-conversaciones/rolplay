<?php

declare(strict_types=1);

namespace App\Services;

/** Habilidades por defecto cuando el programa no trae un análisis con IA. */
final class SectorAnalysisService
{
    /** @return array{sector: string, soft_skills: list<array{nombre: string, peso: float, criterios: list<string>, descripcion: string}>} */
    public function defaults(): array
    {
        return [
            'sector' => 'general',
            'soft_skills' => [
                [
                    'nombre' => 'Comunicación Efectiva',
                    'peso' => 25.0,
                    'criterios' => [
                        'Expresión clara de ideas',
                        'Escucha activa',
                        'Adaptación del mensaje a la audiencia',
                        'Comunicación escrita efectiva',
                    ],
                    'descripcion' => 'Habilidad para comunicarse de manera clara y efectiva en contextos laborales diversos.',
                ],
                [
                    'nombre' => 'Trabajo en Equipo',
                    'peso' => 20.0,
                    'criterios' => [
                        'Colaboración con compañeros',
                        'Resolución constructiva de conflictos',
                        'Contribución activa al grupo',
                        'Respeto por la diversidad',
                    ],
                    'descripcion' => 'Capacidad para trabajar eficientemente con otras personas hacia objetivos comunes.',
                ],
                [
                    'nombre' => 'Liderazgo',
                    'peso' => 20.0,
                    'criterios' => [
                        'Toma de iniciativa',
                        'Motivación de otros',
                        'Delegación efectiva',
                        'Toma de responsabilidad',
                    ],
                    'descripcion' => 'Habilidad para guiar y motivar a otros hacia el logro de objetivos.',
                ],
                [
                    'nombre' => 'Toma de Decisiones',
                    'peso' => 20.0,
                    'criterios' => [
                        'Análisis de situaciones',
                        'Evaluación de alternativas',
                        'Decisiones fundamentadas',
                        'Asunción de consecuencias',
                    ],
                    'descripcion' => 'Capacidad para analizar situaciones y tomar decisiones acertadas bajo presión.',
                ],
                [
                    'nombre' => 'Adaptabilidad',
                    'peso' => 15.0,
                    'criterios' => [
                        'Flexibilidad ante cambios',
                        'Aprendizaje continuo',
                        'Gestión de la incertidumbre',
                        'Innovación y creatividad',
                    ],
                    'descripcion' => 'Habilidad para adaptarse a nuevas situaciones y aprender continuamente.',
                ],
            ],
        ];
    }
}
