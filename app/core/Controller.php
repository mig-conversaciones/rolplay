<?php

namespace App\Core;

/**
 * Controller - Controlador base para todos los controladores
 */
abstract class Controller
{
    /**
     * Renderiza una vista
     */
    protected function view(string $view, array $data = [], ?string $layout = 'main'): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }

        // Extraer variables para la vista
        extract($data);

        // Capturar contenido de la vista
        ob_start();
        $viewPath = __DIR__ . "/../views/{$view}.php";

        if (!file_exists($viewPath)) {
            ob_end_clean();
            throw new \RuntimeException("View '{$view}' not found at {$viewPath}");
        }

        require $viewPath;
        $content = ob_get_clean();

        // Si hay layout, renderizar con layout
        if ($layout) {
            $layoutPath = __DIR__ . "/../views/layouts/{$layout}.php";
            if (file_exists($layoutPath)) {
                require $layoutPath;
            } else {
                echo $content;
            }
        } else {
            echo $content;
        }
    }

    /**
     * Retorna una respuesta JSON
     */
    protected function json(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Retorna un error JSON
     */
    protected function jsonError(string $message, int $statusCode = 400, array $errors = []): void
    {
        $this->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors
        ], $statusCode);
    }

    /**
     * Retorna éxito JSON
     */
    protected function jsonSuccess(string $message, array $data = [], int $statusCode = 200): void
    {
        $this->json([
            'success' => true,
            'message' => $message,
            'data' => $data
        ], $statusCode);
    }

    /**
     * Redirecciona a una ruta
     */
    protected function redirect(string $path): void
    {
        Router::redirect($path);
    }

    /**
     * Guarda un mensaje flash en sesion.
     */
    protected function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * Guarda un flash y redirige.
     */
    protected function redirectWithFlash(string $path, string $type, string $message): void
    {
        $this->flash($type, $message);
        $this->redirect($path);
    }

    /**
     * Obtiene el usuario autenticado actual
     */
    protected function getAuthUser(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Exige autenticacion y devuelve el usuario actual.
     */
    protected function requireAuth(string $redirectTo = '/login'): ?array
    {
        $user = $this->getAuthUser();
        if ($user !== null) {
            return $user;
        }

        $this->redirect($redirectTo);
        return null;
    }

    /**
     * Exige uno de los roles indicados y devuelve el usuario actual.
     *
     * @param list<string> $roles
     */
    protected function requireAnyRole(array $roles, string $redirectTo = '/'): ?array
    {
        $user = $this->getAuthUser();
        if ($user !== null && in_array($user['role'] ?? null, $roles, true)) {
            return $user;
        }

        $this->redirect($redirectTo);
        return null;
    }

    /**
     * Verifica si el usuario está autenticado
     */
    protected function isAuthenticated(): bool
    {
        return isset($_SESSION['user']);
    }

    /**
     * Verifica si el usuario tiene un rol específico
     */
    protected function hasRole(string $role): bool
    {
        $user = $this->getAuthUser();
        return $user && $user['role'] === $role;
    }

    /**
     * Devuelve una respuesta 404 usando la vista de error.
     */
    protected function abortNotFound(string $title = 'No encontrado'): void
    {
        http_response_code(404);
        $this->view('errors/404', ['title' => $title]);
    }

    // -------------------------------------------------------------------------
    // CSRF Protection
    // -------------------------------------------------------------------------

    /**
     * Genera o devuelve el token CSRF de la sesión actual.
     */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Devuelve un campo hidden HTML con el token CSRF.
     */
    public static function csrfField(): string
    {
        $token = htmlspecialchars(self::csrfToken(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }

    /**
     * Verifica el token CSRF del request actual.
     * Acepta el token en $_POST['csrf_token'] (formularios HTML)
     * o en el header X-CSRF-Token (fetch/AJAX).
     * Responde 403 y detiene la ejecución si el token no es válido.
     */
    protected function csrfVerify(): void
    {
        $submitted = $_POST['csrf_token']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? '';

        if (!hash_equals(self::csrfToken(), $submitted)) {
            http_response_code(403);
            echo 'Token de seguridad inválido. Recarga la página e intenta de nuevo.';
            exit;
        }
    }

    /**
     * Valida datos de entrada
     */
    protected function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $ruleList = explode('|', $ruleString);

            foreach ($ruleList as $rule) {
                $value = $data[$field] ?? null;

                // Regla: required
                if ($rule === 'required' && empty($value)) {
                    $errors[$field][] = "El campo {$field} es requerido";
                }

                // Regla: email
                if ($rule === 'email' && !empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field][] = "El campo {$field} debe ser un email válido";
                }

                // Regla: min:X
                if (preg_match('/^min:(\d+)$/', $rule, $matches)) {
                    $min = (int) $matches[1];
                    if (!empty($value) && strlen($value) < $min) {
                        $errors[$field][] = "El campo {$field} debe tener al menos {$min} caracteres";
                    }
                }

                // Regla: max:X
                if (preg_match('/^max:(\d+)$/', $rule, $matches)) {
                    $max = (int) $matches[1];
                    if (!empty($value) && strlen($value) > $max) {
                        $errors[$field][] = "El campo {$field} no debe exceder {$max} caracteres";
                    }
                }
            }
        }

        return $errors;
    }

    /**
     * Sanitiza una cadena
     */
    protected function sanitize(string $input): string
    {
        return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
    }
}
