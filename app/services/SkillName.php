<?php

declare(strict_types=1);

namespace App\Services;

/** Las competencias llegan escritas de varias formas; aquí se reducen a una sola clave. */
final class SkillName
{
    private const array ALIASES = [
        'comunicacion' => 'comunicacion',
        'comunicacion efectiva' => 'comunicacion',
        'comunicacion asertiva' => 'comunicacion',
        'liderazgo' => 'liderazgo',
        'trabajo en equipo' => 'trabajo_equipo',
        'trabajo equipo' => 'trabajo_equipo',
        'toma de decisiones' => 'toma_decisiones',
        'toma decisiones' => 'toma_decisiones',
    ];

    /** Clave común para las cuatro competencias transversales; las demás conservan su nombre. */
    public static function canonical(string $name): string
    {
        $name = trim($name);
        $plain = strtr(mb_strtolower($name), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', '_' => ' ']);

        return self::ALIASES[$plain] ?? $name;
    }
}
