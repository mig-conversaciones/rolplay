<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public const int PASSWORD_MIN = 8;
    /** bcrypt ignora lo que pase de 72 bytes. */
    public const int PASSWORD_MAX_BYTES = 72;

    /**
     * Reglas: required, email, min:N, max:N (longitud) y between:N,M (número).
     *
     * @param array<string, mixed> $data
     * @param array<string, string> $rules
     * @param array<string, string> $labels
     * @return array<string, list<string>>
     */
    public static function validate(array $data, array $rules, array $labels = []): array
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = $data[$field] ?? null;
            $label = $labels[$field] ?? self::LABELS[$field] ?? $field;
            $isEmpty = $value === null || $value === '';

            foreach (explode('|', $fieldRules) as $rule) {
                [$name, $argument] = [...explode(':', $rule, 2), ''];

                $message = match (true) {
                    $name === 'required' => $isEmpty ? "Escribe {$label}." : null,
                    $isEmpty => null,
                    $name === 'email' => filter_var($value, FILTER_VALIDATE_EMAIL) === false ? 'Escribe un correo válido, por ejemplo nombre@correo.com.' : null,
                    $name === 'min' => mb_strlen((string) $value) < (int) $argument ? "Usa al menos {$argument} caracteres en {$label}." : null,
                    $name === 'max' => mb_strlen((string) $value) > (int) $argument ? "Usa máximo {$argument} caracteres en {$label}." : null,
                    $name === 'between' => self::outside($value, $argument) ? 'Escribe un número entre ' . str_replace(',', ' y ', $argument) . " en {$label}." : null,
                    default => throw new \LogicException("Regla de validación desconocida: {$rule}"),
                };

                if ($message !== null) {
                    $errors[$field][] = $message;
                }
            }
        }

        return $errors;
    }

    /** @return array<string, list<string>> */
    public static function newPassword(string $password, string $confirmation, string $field = 'password'): array
    {
        $errors = [];
        if (mb_strlen($password) < self::PASSWORD_MIN) {
            $errors[$field][] = 'Usa al menos ' . self::PASSWORD_MIN . ' caracteres en la contraseña.';
        } elseif (strlen($password) > self::PASSWORD_MAX_BYTES) {
            $errors[$field][] = 'La contraseña es demasiado larga: usa máximo ' . self::PASSWORD_MAX_BYTES . ' caracteres.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'][] = 'Las contraseñas no coinciden.';
        }

        return $errors;
    }

    private const array LABELS = [
        'name' => 'el nombre', 'email' => 'el correo', 'password' => 'la contraseña', 'ficha' => 'la ficha',
        'role' => 'el rol', 'title' => 'el título', 'description' => 'la descripción', 'icon' => 'el icono',
        'category' => 'la categoría', 'points' => 'los puntos', 'requirement_type' => 'el tipo de requisito',
        'requirement_value' => 'el valor del requisito', 'competencias' => 'las competencias',
        'perfil_egreso' => 'el perfil de egreso', 'codigo_programa' => 'el código del programa',
    ];

    private static function outside(mixed $value, string $range): bool
    {
        [$min, $max] = array_map(intval(...), explode(',', $range));

        return !is_numeric($value) || $value < $min || $value > $max;
    }
}
