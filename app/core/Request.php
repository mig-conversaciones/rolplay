<?php

declare(strict_types=1);

namespace App\Core;

/** Lectura de la petición actual. Los textos se limpian de caracteres de control, no se codifican: eso ocurre al mostrarlos. */
final class Request
{
    public static function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public static function wantsJson(): bool
    {
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');

        return str_contains($accept, 'application/json') || str_contains((string) ($_SERVER['REQUEST_URI'] ?? ''), '/api/');
    }

    public static function post(string $key, string $default = ''): string
    {
        return self::text($_POST[$key] ?? $default);
    }

    public static function query(string $key, string $default = ''): string
    {
        return self::text($_GET[$key] ?? $default);
    }

    /** Texto de varias líneas: conserva los saltos. */
    public static function postMultiline(string $key): string
    {
        return self::multiline($_POST[$key] ?? '');
    }

    /** La misma limpieza para un valor suelto, como los de un formulario con listas. */
    public static function multiline(mixed $value): string
    {
        return is_string($value) ? self::clean(str_replace("\r\n", "\n", $value), '/[^\P{C}\n\t]+/u') : '';
    }

    /** Valor sin tocar: contraseñas y JSON. */
    public static function raw(string $key): string
    {
        $value = $_POST[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    public static function postInt(string $key, int $default = 0): int
    {
        $value = $_POST[$key] ?? null;

        return is_string($value) && preg_match('/^-?\d{1,9}$/', $value) === 1 ? (int) $value : $default;
    }

    public static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? self::clean($value, '/\p{C}+/u') : '';
    }

    private static function clean(string $value, string $pattern): string
    {
        return trim(preg_replace($pattern, ' ', mb_scrub($value, 'UTF-8')) ?? '');
    }
}
