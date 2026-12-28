<?php

declare(strict_types=1);

namespace App\Core;

use App\Services\LayoutDataProvider;

final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $view, array $data = [], string $layout = 'main'): void
    {
        // Las pantallas de juego necesitan los datos comunes también dentro del contenido.
        $game = $layout === 'game' ? (new LayoutDataProvider())->game() : [];
        $content = self::capture($view, [...$data, ...$game]);

        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
            SecurityHeaders::send((bool) ($data['usesPuter'] ?? false));
        }

        $layoutData = match ($layout) {
            'main' => (new LayoutDataProvider())->data(),
            'game' => $game,
            default => LayoutDataProvider::minimal(),
        };
        echo self::capture('layouts/' . $layout, [...$data, ...$layoutData, 'content' => $content]);
    }

    /** @param array<string, mixed> $data */
    public static function partial(string $view, array $data = []): string
    {
        return self::capture($view, $data);
    }

    /** @param array<string, mixed> $data */
    private static function capture(string $view, array $data): string
    {
        $path = dirname(__DIR__) . '/views/' . $view . '.php';
        if (!is_file($path)) {
            throw new \LogicException("La vista '{$view}' no existe.");
        }

        $level = ob_get_level();
        ob_start();
        try {
            (static function (string $__path, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__path;
            })($path, $data);

            return (string) ob_get_clean();
        } catch (\Throwable $error) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $error;
        }
    }
}
