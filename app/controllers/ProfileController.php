<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Achievement;
use App\Models\GameSession;
use App\Models\User;

final class ProfileController extends Controller
{
    public function show(): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $sessionModel = new GameSession();
        $stats = $sessionModel->aggregateStatsByUser((int) $user['id']);
        $history = $sessionModel->historyByUser((int) $user['id'], 30);

        $achievementModel = new Achievement();
        $allAchievements = $achievementModel->getAllWithUserStatus((int) $user['id']);
        $totalAchievements = count($allAchievements);
        $unlockedAchievements = count(array_filter($allAchievements, fn($a) => !empty($a['is_unlocked'])));
        $achievementGroups = [];
        foreach ($allAchievements as $a) {
            $achievementGroups[$a['category'] ?? 'general'][] = $a;
        }

        // Agrupar historial por escenario (sesiones dinámicas se agrupan por program_id con prefijo 'd')
        $groupedHistory = [];
        foreach ($history as $item) {
            $isDynamic = !empty($item['is_dynamic']);
            if ($isDynamic) {
                $groupKey = 'd' . (int) ($item['program_id'] ?? 0);
            } else {
                $groupKey = (int) ($item['scenario_id'] ?? 0);
            }
            $scenarioTitle = (string) ($item['scenario_title'] ?? 'Escenario Dinámico');
            $area = (string) ($item['area'] ?? 'dinamico');
            $difficulty = (string) ($item['difficulty'] ?? 'dinamico');

            if (!isset($groupedHistory[$groupKey])) {
                $groupedHistory[$groupKey] = [
                    'scenario_id' => $isDynamic ? null : (int) ($item['scenario_id'] ?? 0),
                    'program_id' => (int) ($item['program_id'] ?? 0),
                    'is_dynamic' => $isDynamic,
                    'title' => $scenarioTitle,
                    'area' => $area,
                    'difficulty' => $difficulty,
                    'attempts' => []
                ];
            }
            $groupedHistory[$groupKey]['attempts'][] = $item;
        }

        $this->view('profile/show', [
            'title' => 'Mi perfil',
            'user' => $user,
            'stats' => $stats,
            'history' => $history,
            'groupedHistory' => $groupedHistory,
            'achievementGroups' => $achievementGroups,
            'totalAchievements' => $totalAchievements,
            'unlockedAchievements' => $unlockedAchievements,
            'success' => $_SESSION['success'] ?? null,
            'error' => $_SESSION['error'] ?? null,
        ]);

        unset($_SESSION['success'], $_SESSION['error']);
    }

    public function update(): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/profile');
            return;
        }

        $this->csrfVerify();

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if (empty($name) || empty($email)) {
            $_SESSION['error'] = 'El nombre y correo son obligatorios.';
            $this->redirect('/profile');
            return;
        }

        // TODO: Validate email format using filter_var for better security if needed
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'El formato del correo electrónico no es válido.';
            $this->redirect('/profile');
            return;
        }

        $userModel = new User();

        // Check if email already exists for another user
        $existingUser = $userModel->findByEmail($email);
        if ($existingUser && $existingUser['id'] !== $user['id']) {
            $_SESSION['error'] = 'El correo electrónico ya está en uso por otra cuenta.';
            $this->redirect('/profile');
            return;
        }

        $success = $userModel->update((int) $user['id'], [
            'name' => $name,
            'email' => $email
        ]);

        if ($success) {
            // Update session data
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
            $_SESSION['success'] = 'Perfil actualizado exitosamente.';
        } else {
            $_SESSION['error'] = 'No se pudo actualizar el perfil. Por favor, intenta de nuevo.';
        }

        $this->redirect('/profile');
    }

    public function updatePassword(): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/profile');
            return;
        }

        $this->csrfVerify();

        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $_SESSION['error'] = 'Todos los campos de contraseña son obligatorios.';
            $this->redirect('/profile');
            return;
        }

        if ($newPassword !== $confirmPassword) {
            $_SESSION['error'] = 'Las contraseñas nuevas no coinciden.';
            $this->redirect('/profile');
            return;
        }

        if (strlen($newPassword) < 6) {
            $_SESSION['error'] = 'La nueva contraseña debe tener al menos 6 caracteres.';
            $this->redirect('/profile');
            return;
        }

        $userModel = new User();

        // We need to fetch the user again to get their current password hash
        $userData = $userModel->findAuthById((int) $user['id']);

        if (!$userData) {
            $_SESSION['error'] = 'Usuario no encontrado.';
            $this->redirect('/profile');
            return;
        }

        // Very important: Use password_verify to check if the current user password is correct
        if (empty($userData['password']) || !password_verify($currentPassword, $userData['password'])) {
            $_SESSION['error'] = 'La contraseña actual es incorrecta.';
            $this->redirect('/profile');
            return;
        }

        // Hash the new password and update
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $success = $userModel->update((int) $user['id'], [
            'password' => $hashedPassword
        ]);

        if ($success) {
            $_SESSION['success'] = 'Contraseña actualizada exitosamente.';
        } else {
            $_SESSION['error'] = 'No se pudo actualizar la contraseña. Por favor, intenta de nuevo.';
        }

        $this->redirect('/profile');
    }

    public function scenarioHistory(string $id): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $scenarioId = (int) $id;
        if ($scenarioId <= 0) {
            $this->redirect('/profile');
            return;
        }

        $sessionModel = new \App\Models\GameSession();
        // Fetch up to 100 history items for robustness, normally shouldn't exceed this for a single scenario
        $history = $sessionModel->historyByUser((int) $user['id'], 100);

        // Filtrar intentos específicos para este escenario
        $scenarioAttempts = [];
        $scenarioTitle = 'Escenario Desconocido';
        $scenarioArea = '';
        $scenarioDifficulty = '';

        foreach ($history as $item) {
            if ((int) $item['scenario_id'] === $scenarioId) {
                $scenarioAttempts[] = $item;
                // Capture details from the first matching item
                if (empty($scenarioArea)) {
                    $scenarioTitle = (string) ($item['scenario_title'] ?? 'Escenario');
                    $scenarioArea = (string) ($item['area'] ?? 'general');
                    $scenarioDifficulty = (string) ($item['difficulty'] ?? 'basico');
                }
            }
        }

        if (empty($scenarioAttempts)) {
            $_SESSION['error'] = 'No se encontraron intentos para este escenario.';
            $this->redirect('/profile');
            return;
        }

        $this->view('profile/scenario_history', [
            'title' => 'Historial de Escenario: ' . $scenarioTitle,
            'user' => $user,
            'scenarioId' => $scenarioId,
            'scenarioTitle' => $scenarioTitle,
            'scenarioArea' => $scenarioArea,
            'scenarioDifficulty' => $scenarioDifficulty,
            'attempts' => $scenarioAttempts,
            'success' => $_SESSION['success'] ?? null,
            'error' => $_SESSION['error'] ?? null,
        ]);
    }
}
