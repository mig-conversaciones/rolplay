<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Router;
use App\Core\Validator;
use App\Models\LoginAttempt;
use App\Models\User;

final class AuthController extends Controller
{
    /** Hash de relleno: iguala el tiempo de respuesta cuando la cuenta no existe. */
    private const string DUMMY_HASH = '$2y$12$9vHiY4aBgOZ9nJJdRbh8ZOHvCqVn1BBIHgrQvYcjZ8b8Xo6XKq0lW';

    public function home(): never
    {
        $this->redirect(Router::homePath(Auth::user()['role'] ?? null));
    }

    public function showLogin(): void
    {
        $this->redirectIfAuthenticated();
        $this->view('auth/login', ['title' => 'Iniciar sesión']);
    }

    public function showRegister(): void
    {
        $this->redirectIfAuthenticated();
        $this->view('auth/register', ['title' => 'Crear cuenta']);
    }

    public function register(): void
    {
        $data = [
            'name' => Request::post('name'),
            'email' => Request::post('email'),
            'ficha' => Request::post('ficha'),
        ];
        $password = Request::raw('password');

        $errors = Validator::validate($data, ['name' => 'required|min:3|max:100', 'email' => 'required|email|max:150', 'ficha' => 'max:50'])
            + Validator::newPassword($password, Request::raw('password_confirmation'));

        $users = new User();
        if (!isset($errors['email']) && $users->findByEmail($data['email']) !== null) {
            $errors['email'][] = 'Este correo ya tiene una cuenta. Inicia sesión.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->view('auth/register', ['title' => 'Crear cuenta', 'errors' => $errors, 'old' => $data]);
            return;
        }

        $id = $users->create([...$data, 'password' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'aprendiz']);
        Auth::login(['id' => $id]);
        $this->redirectWithFlash('/scenarios', 'success', 'Tu cuenta está lista. Elige tu primer escenario.');
    }

    public function login(): void
    {
        $email = Request::post('email');
        $password = Request::raw('password');
        $errors = Validator::validate(['email' => $email, 'password' => $password], ['email' => 'required|email|max:150', 'password' => 'required']);

        if ($errors !== []) {
            $this->loginFailed($errors, $email, 422);
            return;
        }

        $attempts = new LoginAttempt();
        $ip = Request::ip();
        if ($attempts->isBlocked($email, $ip)) {
            $this->loginFailed(['email' => ['Demasiados intentos. Espera ' . LoginAttempt::WINDOW_MINUTES . ' minutos y vuelve a intentarlo.']], $email, 429);
            return;
        }

        $users = new User();
        $user = $users->findByEmail($email);
        $valid = password_verify($password, $user['password'] ?? self::DUMMY_HASH);
        if ($user === null || !$valid || !(bool) $user['active']) {
            $attempts->record($email, $ip);
            $this->loginFailed(['email' => ['El correo o la contraseña no coinciden, o la cuenta está inactiva.']], $email, 422);
            return;
        }

        $attempts->clear($email, $ip);
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $users->update((int) $user['id'], ['password' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        Auth::login($user);
        $this->redirect(Router::homePath((string) $user['role']));
    }

    public function logout(): never
    {
        Auth::logout();
        $this->redirect('/login');
    }

    /** @param array<string, list<string>> $errors */
    private function loginFailed(array $errors, string $email, int $status): void
    {
        http_response_code($status);
        $this->view('auth/login', ['title' => 'Iniciar sesión', 'errors' => $errors, 'old' => ['email' => $email]]);
    }

    private function redirectIfAuthenticated(): void
    {
        $user = Auth::user();
        if ($user !== null) {
            $this->redirect(Router::homePath($user['role']));
        }
    }
}
