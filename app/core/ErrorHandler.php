<?php

declare(strict_types=1);

namespace App\Core;

/** Punto único donde terminan los errores no controlados: se registran y se responde sin detalles internos. */
final class ErrorHandler
{
    private static bool $handling = false;

    public static function register(): void
    {
        error_reporting(E_ALL);
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        $logDir = self::logDirectory();
        if (is_dir($logDir) || @mkdir($logDir, 0775, true)) {
            ini_set('error_log', $logDir . '/app-' . date('Y-m-d') . '.log');
        }

        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if ((error_reporting() & $severity) === 0) {
                return false;
            }
            if (($severity & (E_DEPRECATED | E_USER_DEPRECATED | E_NOTICE | E_USER_NOTICE)) !== 0) {
                error_log("Aviso: {$message} en {$file}:{$line}");
                return true;
            }

            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(self::handle(...));

        register_shutdown_function(static function (): void {
            $error = error_get_last();
            if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
                self::handle(new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
            }
        });
    }

    public static function handle(\Throwable $error): void
    {
        $status = $error instanceof HttpException ? $error->status : 500;
        if ($status >= 500) {
            error_log(sprintf("%s: %s en %s:%d\n%s", $error::class, $error->getMessage(), $error->getFile(), $error->getLine(), $error->getTraceAsString()));
        }

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $error->getMessage() . PHP_EOL);
            return;
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $message = $error instanceof HttpException ? $error->getMessage() : 'Ocurrió un error interno. Inténtalo de nuevo en unos minutos.';

        if (!headers_sent()) {
            http_response_code($status);
        }

        if (Request::wantsJson()) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['success' => false, 'ok' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (self::$handling) {
            echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Error</title><p>' . htmlspecialchars($message) . '</p></html>';
            return;
        }

        self::$handling = true;
        try {
            View::render('errors/error', ['title' => 'No pudimos completar la acción', 'status' => $status, 'message' => $message], 'plain');
        } catch (\Throwable $renderError) {
            error_log('Error al mostrar la página de error: ' . $renderError->getMessage());
            echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Error</title><p>' . htmlspecialchars($message) . '</p></html>';
        }
    }

    private static function logDirectory(): string
    {
        return dirname(__DIR__, 2) . '/storage/logs';
    }
}
