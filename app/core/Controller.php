<?php

declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    /** @param array<string, mixed> $data */
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        View::render($view, [...$data, 'user' => Auth::user()], $layout);
    }

    /** @param array<string, mixed> $data */
    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        SecurityHeaders::send();
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    protected function redirect(string $path): never
    {
        Router::redirect($path);
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    protected function redirectWithFlash(string $path, string $type, string $message): never
    {
        $this->flash($type, $message);
        Router::redirect($path);
    }

    /**
     * Usuario autenticado. Las rutas protegidas ya lo garantizan en el enrutador.
     *
     * @return array{id: int, name: string, email: string, role: string, ficha: string}
     */
    protected function user(): array
    {
        /** @var array{id: int, name: string, email: string, role: string, ficha: string}|null $user */
        $user = Auth::user();

        return $user ?? throw new HttpException(401, 'Inicia sesión para continuar.');
    }

    protected function notFound(string $message = 'No encontramos lo que buscas.'): never
    {
        throw new HttpException(404, $message);
    }

    /** Envía un archivo privado. Si es temporal, lo elimina después. */
    protected function sendFile(string $path, string $name, bool $inline = false, bool $deleteAfter = false): never
    {
        $safeName = str_replace(['"', '\\', '/', "\r", "\n"], '_', $name);
        $ascii = preg_replace('/[^\x20-\x7E]/', '_', $safeName) ?? 'documento.pdf';
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $ascii . "\"; filename*=UTF-8''" . rawurlencode($safeName));
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        if ($deleteAfter) {
            unlink($path);
        }
        exit;
    }

    public static function csrfToken(): string
    {
        if (!is_string($_SESSION['csrf_token'] ?? null) || $_SESSION['csrf_token'] === '') {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::csrfToken()) . '">';
    }

    /** El enrutador la llama en todas las peticiones POST. */
    public static function verifyCsrf(): void
    {
        $submitted = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($submitted) || !hash_equals(self::csrfToken(), $submitted)) {
            throw new HttpException(419, 'La página caducó. Recárgala e inténtalo de nuevo.');
        }
    }
}
