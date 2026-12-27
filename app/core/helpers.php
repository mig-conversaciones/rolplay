<?php

declare(strict_types=1);

use App\Core\Controller;
use App\Core\Router;

/** Escapa un valor para mostrarlo en HTML. Es el único punto donde se escapa. */
function e(mixed $value): string
{
    if ($value === null || $value === false) {
        return '';
    }

    return htmlspecialchars((string) (is_scalar($value) || $value instanceof Stringable ? $value : ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function url(string $path): string
{
    return Router::url($path);
}

/** URL de un recurso de public/assets con la versión del archivo para invalidar la caché. */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = dirname(__DIR__, 2) . '/public/assets/' . $path;
    $version = is_file($file) ? '?v=' . base_convert((string) filemtime($file), 10, 36) : '';

    return Router::url('/assets/' . $path) . $version;
}

function csrf_field(): string
{
    return Controller::csrfField();
}

/** Icono SVG del sprite propio. Es decorativo salvo que reciba una etiqueta. */
function icon(string $name, string $class = '', ?string $label = null): string
{
    $attributes = $label === null
        ? 'aria-hidden="true" focusable="false"'
        : 'role="img" aria-label="' . e($label) . '"';

    return '<svg class="' . e(trim('icon ' . $class)) . '" ' . $attributes . '><use href="' . e(asset('icons.svg')) . '#' . e($name) . '"></use></svg>';
}

/** Datos para un bloque <script type="application/json"> sin riesgo de cerrar la etiqueta. */
function json_for_script(mixed $data): string
{
    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
}

function format_date(mixed $value, bool $withTime = false): string
{
    $timestamp = $value === null || $value === '' ? false : strtotime((string) $value);

    return $timestamp === false ? '—' : date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $timestamp);
}

/** Etiqueta legible de áreas, dificultades, estados y competencias guardadas como clave. */
function label(mixed $key): string
{
    static $labels = [
        'basico' => 'Básico', 'intermedio' => 'Intermedio', 'avanzado' => 'Avanzado',
        'dinamico' => 'Dinámico', 'general' => 'General', 'tecnologia' => 'Tecnología',
        'comercio' => 'Comercio', 'salud' => 'Salud', 'industrial' => 'Industrial', 'agropecuario' => 'Agropecuario',
        'comunicacion' => 'Comunicación', 'liderazgo' => 'Liderazgo',
        'trabajo_equipo' => 'Trabajo en equipo', 'toma_decisiones' => 'Toma de decisiones',
        'pending' => 'Pendiente', 'in_progress' => 'En curso', 'completed' => 'Completada',
        'analyzing' => 'Analizando', 'error' => 'Con error',
        'PENDIENTE' => 'Pendiente', 'PROCESANDO' => 'Procesando', 'COMPLETADO' => 'Completado', 'ERROR' => 'Con error',
        'good' => 'Acertada', 'neutral' => 'Aceptable', 'bad' => 'Por mejorar', 'god' => 'Acertada',
        'aprendiz' => 'Aprendiz', 'instructor' => 'Instructor', 'admin' => 'Administrador',
        'progreso' => 'Progreso', 'excelencia' => 'Excelencia', 'social' => 'Social', 'especial' => 'Especial',
        'Comunicacion' => 'Comunicación', 'Comunicacion Efectiva' => 'Comunicación Efectiva',
    ];
    $key = trim((string) $key);

    return $labels[$key] ?? ($key === '' ? '' : mb_strtoupper(mb_substr($key, 0, 1)) . mb_substr($key, 1));
}
