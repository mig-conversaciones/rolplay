<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Achievement;
use App\Models\GameSession;
use App\Models\User;

final class ProfileController extends Controller
{
    public function show(): void
    {
        $this->render();
    }

    public function update(): void
    {
        $user = $this->user();
        $data = ['name' => Request::post('name'), 'email' => Request::post('email')];
        $errors = Validator::validate($data, ['name' => 'required|min:3|max:100', 'email' => 'required|email|max:150']);

        $users = new User();
        $existing = isset($errors['email']) ? null : $users->findByEmail($data['email']);
        if ($existing !== null && (int) $existing['id'] !== $user['id']) {
            $errors['email'][] = 'Este correo ya lo usa otra cuenta.';
        }

        if ($errors !== []) {
            $this->render($errors, $data);
            return;
        }

        $users->update($user['id'], $data);
        Auth::refresh();
        $this->redirectWithFlash('/profile', 'success', 'Tus datos quedaron actualizados.');
    }

    public function updatePassword(): void
    {
        $user = $this->user();
        $users = new User();
        $errors = Validator::newPassword(Request::raw('new_password'), Request::raw('password_confirmation'), 'new_password');
        $hash = (string) ($users->findAuthById($user['id'])['password'] ?? '');
        if (!password_verify(Request::raw('current_password'), $hash)) {
            $errors['current_password'][] = 'La contraseña actual no es correcta.';
        }

        if ($errors !== []) {
            $this->render($errors);
            return;
        }

        $users->update($user['id'], ['password' => password_hash(Request::raw('new_password'), PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $this->redirectWithFlash('/profile', 'success', 'Tu contraseña quedó actualizada.');
    }

    public function scenarioHistory(string $id): void
    {
        $attempts = (new GameSession())->historyByUser($this->user()['id'], 100, (int) $id);
        if ($attempts === []) {
            $this->redirectWithFlash('/profile', 'info', 'Aún no tienes intentos en este escenario.');
        }

        $this->view('profile/scenario_history', [
            'title' => 'Historial: ' . $attempts[0]['scenario_title'],
            'scenarioId' => (int) $id,
            'scenario' => $attempts[0],
            'attempts' => $attempts,
        ]);
    }

    /**
     * @param array<string, list<string>> $errors
     * @param array<string, string> $old
     */
    private function render(array $errors = [], array $old = []): void
    {
        $user = $this->user();
        $sessions = new GameSession();
        $achievements = (new Achievement())->getAllWithUserStatus($user['id']);

        $groups = [];
        foreach ($sessions->historyByUser($user['id'], 50) as $item) {
            $key = (bool) $item['is_dynamic'] ? 'd' . (int) $item['program_id'] : 's' . (int) $item['scenario_id'];
            $groups[$key] ??= [
                'title' => $item['scenario_title'],
                'area' => $item['area'],
                'difficulty' => $item['difficulty'],
                'is_dynamic' => (bool) $item['is_dynamic'],
                'scenario_id' => $item['scenario_id'],
                'program_id' => $item['program_id'],
                'attempts' => [],
            ];
            $groups[$key]['attempts'][] = $item;
        }

        if ($errors !== []) {
            http_response_code(422);
        }
        $this->view('profile/show', [
            'title' => 'Mi perfil',
            'stats' => $sessions->aggregateStatsByUser($user['id']),
            'history' => array_values($groups),
            'achievements' => $achievements,
            'unlockedCount' => count(array_filter($achievements, static fn(array $a): bool => (bool) $a['is_unlocked'])),
            'errors' => $errors,
            'old' => $old,
        ]);
    }
}
