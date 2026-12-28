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
        'won' => 'Completada', 'lost' => 'No superada', 'abandoned' => 'Abandonada',
        'good' => 'Acertada', 'neutral' => 'Aceptable', 'bad' => 'Por mejorar', 'god' => 'Acertada',
        'aprendiz' => 'Aprendiz', 'instructor' => 'Instructor', 'admin' => 'Administrador',
        'progreso' => 'Progreso', 'excelencia' => 'Excelencia', 'social' => 'Social', 'especial' => 'Especial',
        'Comunicacion' => 'Comunicación', 'Comunicacion Efectiva' => 'Comunicación Efectiva',
    ];
    $key = trim((string) $key);

    return $labels[$key] ?? ($key === '' ? '' : mb_strtoupper(mb_substr($key, 0, 1)) . mb_substr($key, 1));
}

/**
 * Une atributos HTML escapados. `true` escribe solo el nombre; `false` y `null` lo omiten.
 *
 * @param array<string, mixed> $attributes
 */
function attrs(array $attributes): string
{
    $html = '';
    foreach ($attributes as $name => $value) {
        if ($value === null || $value === false) {
            continue;
        }
        $html .= ' ' . $name . ($value === true ? '' : '="' . e($value) . '"');
    }

    return $html;
}

/**
 * Campo de formulario con etiqueta, ayuda y error asociados.
 *
 * Opciones: type (input, textarea, select), value, hint, errors, choices, attrs, id.
 *
 * @param array{icon?: string, type?: string, value?: mixed, hint?: string, errors?: array<string, list<string>>, choices?: array<array-key, string>, attrs?: array<string, mixed>, id?: string} $options
 */
function field(string $name, string $label, array $options = []): string
{
    $type = $options['type'] ?? 'text';
    $id = $options['id'] ?? str_replace('_', '-', $name);
    $messages = $options['errors'][$name] ?? [];
    $hint = $options['hint'] ?? '';
    $icon = isset($options['icon']) ? icon($options['icon']) : '';
    $describedBy = trim(($hint === '' ? '' : "{$id}-hint ") . ($messages === [] ? '' : "{$id}-error"));
    $value = $options['value'] ?? '';
    $required = ($options['attrs']['required'] ?? false) === true;
    $attributes = [
        'id' => $id, 'name' => $name, 'class' => 'input',
        'aria-invalid' => $messages === [] ? null : 'true',
        'aria-describedby' => $describedBy === '' ? null : $describedBy,
        ...($options['attrs'] ?? []),
    ];

    $control = match ($type) {
        'textarea' => '<textarea' . attrs($attributes) . '>' . "\n" . e($value) . '</textarea>',
        'select' => '<select' . attrs($attributes) . '>' . implode('', array_map(
            static fn(int|string $key, string $text): string => '<option' . attrs(['value' => (string) $key, 'selected' => (string) $key === (string) $value]) . '>' . e($text) . '</option>',
            array_keys($options['choices'] ?? []),
            $options['choices'] ?? [],
        )) . '</select>',
        'password' => '<div class="input-action"><input' . attrs(['type' => 'password', ...$attributes]) . '>'
            . '<button type="button" class="btn btn-secondary btn-icon" data-toggle-password="' . e($id) . '" aria-pressed="false" aria-label="Mostrar contraseña">' . icon('eye') . '</button></div>',
        default => '<input' . attrs(['type' => $type, 'value' => $type === 'file' ? null : (string) $value, ...$attributes]) . '>',
    };

    return '<div class="field"><label for="' . e($id) . '">' . $icon . e($label) . ($required ? '' : ' <span class="hint">(opcional)</span>') . '</label>'
        . ($hint === '' ? '' : '<p class="hint" id="' . e($id) . '-hint">' . e($hint) . '</p>')
        . $control
        . ($messages === [] ? '' : '<p class="error" id="' . e($id) . '-error">' . e(implode(' ', $messages)) . '</p>')
        . '</div>';
}

/** Barra de porcentaje. Su color acompaña al número, que siempre se muestra como texto. */
function meter(mixed $percent, string $label): string
{
    $value = max(0, min(100, (float) $percent));
    $class = match (true) {
        $value >= 70 => '',
        $value >= 40 => ' is-warn',
        default => ' is-bad',
    };

    return '<progress class="meter' . $class . '" max="100" value="' . e(round($value, 1)) . '" aria-label="' . e($label) . '"></progress>';
}

/** Puntaje sobre 100 con coma decimal, o una raya si aún no hay datos. */
function percent(mixed $value): string
{
    return $value === null || $value === '' ? '—' : rtrim(rtrim(number_format((float) $value, 1, ',', '.'), '0'), ',');
}

function badge(string $text, string $tone = ''): string
{
    return '<span class="badge' . ($tone === '' ? '' : ' is-' . e($tone)) . '">' . e($text) . '</span>';
}

/**
 * Botón que envía una acción por POST y pide confirmación si recibe un mensaje.
 *
 * $about nombra el elemento al que afecta: en una lista, distingue un «Eliminar» de otro para quien no ve la pantalla.
 *
 * @param array<string, scalar|null> $fields
 */
function action_button(string $path, string $text, string $icon, string $confirm = '', string $class = 'btn-quiet', array $fields = [], string $about = ''): string
{
    $hidden = '';
    foreach ($fields as $name => $value) {
        $hidden .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }

    return '<form method="post" action="' . e(url($path)) . '"' . attrs(['data-confirm' => $confirm === '' ? null : $confirm, 'data-confirm-action' => $confirm === '' ? null : $text]) . '>'
        . csrf_field() . $hidden . '<button' . attrs(['class' => trim('btn ' . $class), 'aria-label' => $about === '' ? null : "{$text}: {$about}"]) . '>' . icon($icon) . e($text) . '</button></form>';
}
