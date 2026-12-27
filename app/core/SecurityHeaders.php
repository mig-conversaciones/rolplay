<?php

declare(strict_types=1);

namespace App\Core;

final class SecurityHeaders
{
    /** Puter solo se admite en las páginas que lo usan. */
    public static function send(bool $allowPuter = false): void
    {
        if (headers_sent()) {
            return;
        }

        foreach (self::all($allowPuter) as $name => $value) {
            header($name . ': ' . $value);
        }
    }

    /** @return array<string, string> */
    public static function all(bool $allowPuter = false): array
    {
        $puter = $allowPuter ? ' https://js.puter.com' : '';
        $directives = [
            "default-src 'self'",
            "script-src 'self'" . $puter,
            // Puter inyecta estilos en su ventana de inicio de sesión.
            "style-src 'self'" . ($allowPuter ? " 'unsafe-inline'" : ''),
            "img-src 'self' data: blob:" . ($allowPuter ? ' https://*.puter.com' : ''),
            "font-src 'self'" . ($allowPuter ? ' data:' : ''),
            "connect-src 'self'" . ($allowPuter ? ' https://*.puter.com wss://*.puter.com' : ''),
            $allowPuter ? 'frame-src https://*.puter.com' : "frame-src 'none'",
            "worker-src 'self' blob:",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ];

        return [
            'Content-Security-Policy' => implode('; ', $directives),
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            // Puter abre una ventana emergente y espera su respuesta.
            'Cross-Origin-Opener-Policy' => $allowPuter ? 'unsafe-none' : 'same-origin',
        ];
    }
}
