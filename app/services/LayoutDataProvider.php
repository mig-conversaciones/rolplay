<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Env;
use App\Core\Router;
use App\Models\Notification;
use App\Models\PlayerProfile;
use App\Models\SystemSetting;

/** Datos comunes del layout: las vistas no consultan la base de datos. */
final class LayoutDataProvider
{
    /** @return array{appName: string, user: ?array<string, mixed>, unreadNotifications: int, flash: ?array{type: string, message: string}, navigation: list<array{label: string, path: string, icon: string, active: bool}>} */
    public function data(): array
    {
        $user = Auth::user();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        return [
            'appName' => self::appName(),
            'user' => $user,
            'unreadNotifications' => $user === null ? 0 : (new Notification())->countUnreadByUser($user['id']),
            'flash' => is_array($flash) ? $flash : null,
            'navigation' => $this->navigation($user['role'] ?? null),
        ];
    }

    /** @return array{appName: string, flash: ?array{type: string, message: string}, avatar: array<string, string>} */
    public function game(): array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        $userId = (int) (Auth::user()['id'] ?? 0);

        return [
            'appName' => self::appName(),
            'flash' => is_array($flash) ? $flash : null,
            'avatar' => (new PlayerProfile())->avatar($userId) ?? AvatarCatalog::suggestion($userId),
        ];
    }

    /**
     * Sin base de datos, para que la página de error funcione aunque esta falle.
     *
     * @return array{appName: string}
     */
    public static function minimal(): array
    {
        return ['appName' => Env::get('APP_NAME', 'RolPlay EDU')];
    }

    public static function appName(): string
    {
        $name = trim((string) SystemSetting::get('app_name', ''));

        return $name !== '' ? $name : self::minimal()['appName'];
    }

    /** @return list<array{label: string, path: string, icon: string, active: bool}> */
    private function navigation(?string $role): array
    {
        $achievements = ['Logros', '/achievements', 'trophy'];
        $items = match ($role) {
            null => [],
            'admin' => [
                ['Panel', '/admin', 'gauge'], ['Usuarios', '/admin/users', 'users'], ['Escenarios', '/admin/scenarios', 'clipboard'],
                ['Programas', '/instructor/programs', 'book'], ['Rutas', '/instructor/routes', 'route'],
                ['Seguimiento', '/instructor', 'chart'], ['Logros', '/achievements/manage', 'trophy'], ['Ajustes', '/admin/settings', 'settings'],
            ],
            'instructor' => [
                ['Seguimiento', '/instructor', 'chart'], ['Aprendices', '/instructor/aprendices', 'users'],
                ['Programas', '/instructor/programs', 'book'], ['Rutas', '/instructor/routes', 'route'],
                ['Escenarios', '/scenarios', 'clipboard'], ['Logros', '/achievements/manage', 'trophy'],
            ],
            default => [
                ['Escenarios', '/scenarios', 'clipboard'], ['Mis rutas', '/routes', 'route'],
                ...(ExpeditionService::enabled() ? [['Habilidades', '/skills', 'sparkles']] : []),
                ['Programas', '/learner/programs', 'book'], $achievements, ['Ranking', '/achievements/ranking', 'chart'],
            ],
        };

        // Se marca la entrada más específica que contiene la dirección actual.
        $current = Router::currentPath();
        $active = '';
        foreach ($items as [, $path]) {
            if (($current === $path || str_starts_with($current, $path . '/')) && strlen($path) > strlen($active)) {
                $active = $path;
            }
        }

        return array_map(static fn(array $i): array => [
            'label' => $i[0], 'path' => $i[1], 'icon' => $i[2], 'active' => $i[1] === $active,
        ], $items);
    }
}
