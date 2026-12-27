<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/** Usuario de la sesión. Se relee de la base en cada petición para que un cambio de rol o una baja se apliquen al instante. */
final class Auth
{
    /** @var array<string, mixed>|null */
    private static ?array $user = null;
    private static bool $resolved = false;

    /** @return array<string, mixed>|null */
    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }

        self::$resolved = true;
        $id = (int) ($_SESSION['user']['id'] ?? 0);
        if ($id <= 0) {
            return null;
        }

        $user = (new User())->findById($id);
        if ($user === null || !(bool) $user['active']) {
            unset($_SESSION['user']);
            return null;
        }

        return self::$user = [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
            'role' => (string) $user['role'],
            'ficha' => (string) ($user['ficha'] ?? ''),
        ];
    }

    /** @param array<string, mixed> $user */
    public static function login(array $user): void
    {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token']);
        $_SESSION['user'] = ['id' => (int) $user['id']];
        self::$resolved = false;
        self::$user = null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$user = null;
        self::$resolved = true;
    }

    /** Descarta la copia en memoria tras actualizar el perfil. */
    public static function refresh(): void
    {
        self::$resolved = false;
        self::$user = null;
    }

    /**
     * Reglas del enrutador: "auth" o "role:instructor,admin".
     */
    public static function authorize(string $rule): void
    {
        $user = self::user();
        if ($user === null) {
            if (Request::wantsJson()) {
                throw new HttpException(401, 'Tu sesión terminó. Inicia sesión de nuevo.');
            }
            Router::redirect('/login');
        }

        if ($rule === 'auth') {
            return;
        }

        if (!str_starts_with($rule, 'role:')) {
            throw new \LogicException("Regla de acceso desconocida: {$rule}");
        }

        if (!in_array($user['role'], explode(',', substr($rule, 5)), true)) {
            throw new HttpException(403, 'No tienes permiso para entrar en esta sección.');
        }
    }
}
