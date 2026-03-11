<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Achievement;
use App\Models\GameSession;
use App\Models\Scenario;
use App\Models\User;
use App\Services\AdminMaintenanceService;

final class AdminController extends Controller
{
    private AdminMaintenanceService $maintenance;

    public function __construct()
    {
        $this->maintenance = new AdminMaintenanceService();
    }

    public function dashboard(): void
    {
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $userModel = new User();
        $scenarioModel = new Scenario();
        $achievementModel = new Achievement();
        $sessionModel = new GameSession();

        $sessionStats = $sessionModel->getGlobalStats();

        $this->view('admin/dashboard', [
            'title' => 'Panel de Administracion',
            'user' => $user,
            'stats' => [
                'total_users' => $userModel->countAll(),
                'total_aprendices' => $userModel->countByRole('aprendiz'),
                'total_instructores' => $userModel->countByRole('instructor'),
                'total_admins' => $userModel->countByRole('admin'),
                'total_scenarios' => count($scenarioModel->listActive()),
                'total_achievements' => $achievementModel->getStats()['total_achievements'] ?? 0,
                'total_sessions' => $sessionStats['total_sessions'],
                'completed_sessions' => $sessionStats['completed_sessions'],
                'active_sessions' => $sessionStats['active_sessions'],
                'dynamic_sessions' => $sessionStats['dynamic_sessions'],
                'avg_score' => $sessionStats['avg_score'],
                'users_by_role' => $userModel->getUsersByRole(),
                'recent_users' => $userModel->getRecentUsers(10),
            ],
        ]);
    }

    public function users(): void
    {
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $userModel = new User();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $filters = [
            'role' => $this->sanitize((string) ($_GET['role'] ?? '')),
            'name' => $this->sanitize((string) ($_GET['name'] ?? '')),
            'email' => $this->sanitize((string) ($_GET['email'] ?? '')),
            'status' => $this->sanitize((string) ($_GET['status'] ?? '')),
        ];
        $perPage = 15;
        $totalUsers = $userModel->countFiltered($filters);
        $totalPages = max(1, (int) ceil($totalUsers / $perPage));
        $page = min($page, $totalPages);

        $this->view('admin/users/index', [
            'title' => 'Gestion de Usuarios',
            'user' => $user,
            'users' => $userModel->paginate($filters, $page, $perPage),
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $totalUsers,
                'totalPages' => $totalPages,
            ],
        ]);
    }

    public function createUser(): void
    {
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $this->view('admin/users/create', [
            'title' => 'Crear Usuario',
            'user' => $user,
            'errors' => [],
            'old' => [],
        ]);
    }

    public function storeUser(): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $name = $this->sanitize((string) ($_POST['name'] ?? ''));
        $email = $this->sanitize((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
        $role = $this->sanitize((string) ($_POST['role'] ?? 'aprendiz'));
        $ficha = $this->sanitize((string) ($_POST['ficha'] ?? ''));

        $errors = $this->validate([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
        ], [
            'name' => 'required|min:3|max:100',
            'email' => 'required|email',
            'password' => 'required|min:6',
            'role' => 'required',
        ]);

        if (!in_array($role, ['aprendiz', 'instructor', 'admin'], true)) {
            $errors['role'][] = 'Rol invalido';
        }
        if ($password !== $passwordConfirmation) {
            $errors['password_confirmation'][] = 'Las contrasenas no coinciden';
        }

        $old = [
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'ficha' => $ficha,
        ];

        $userModel = new User();
        if ($userModel->findByEmail($email)) {
            $errors['email'][] = 'El email ya esta registrado';
        }

        if ($errors !== []) {
            $this->view('admin/users/create', [
                'title' => 'Crear Usuario',
                'user' => $user,
                'errors' => $errors,
                'old' => $old,
            ]);
            return;
        }

        $userModel->create([
            'name' => $name,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'ficha' => $ficha !== '' ? $ficha : null,
        ]);

        $this->redirectWithFlash('/admin/users', 'success', 'Usuario creado exitosamente');
    }

    public function editUser(string $id): void
    {
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $targetUser = (new User())->findById((int) $id);
        if (!$targetUser) {
            $this->redirectWithFlash('/admin/users', 'error', 'Usuario no encontrado');
            return;
        }

        $this->view('admin/users/edit', [
            'title' => 'Editar Usuario',
            'user' => $user,
            'targetUser' => $targetUser,
            'errors' => [],
        ]);
    }

    public function updateUser(string $id): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $userId = (int) $id;
        $userModel = new User();
        $targetUser = $userModel->findById($userId);
        if (!$targetUser) {
            $this->redirectWithFlash('/admin/users', 'error', 'Usuario no encontrado');
            return;
        }

        $name = $this->sanitize((string) ($_POST['name'] ?? ''));
        $email = $this->sanitize((string) ($_POST['email'] ?? ''));
        $role = $this->sanitize((string) ($_POST['role'] ?? ''));
        $ficha = $this->sanitize((string) ($_POST['ficha'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

        $errors = $this->validate([
            'name' => $name,
            'email' => $email,
            'role' => $role,
        ], [
            'name' => 'required|min:3|max:100',
            'email' => 'required|email',
            'role' => 'required',
        ]);

        if (!in_array($role, ['aprendiz', 'instructor', 'admin'], true)) {
            $errors['role'][] = 'Rol invalido';
        }

        if ($password !== '' && strlen($password) < 6) {
            $errors['password'][] = 'La contrasena debe tener al menos 6 caracteres';
        }

        if ($password !== '' && $password !== $passwordConfirmation) {
            $errors['password_confirmation'][] = 'Las contrasenas no coinciden';
        }

        $existingUser = $userModel->findByEmail($email);
        if ($existingUser && (int) $existingUser['id'] !== $userId) {
            $errors['email'][] = 'El email ya esta registrado';
        }

        if ($errors !== []) {
            $this->view('admin/users/edit', [
                'title' => 'Editar Usuario',
                'user' => $user,
                'targetUser' => $targetUser,
                'errors' => $errors,
                'old' => [
                    'name' => $name,
                    'email' => $email,
                    'role' => $role,
                    'ficha' => $ficha,
                ],
            ]);
            return;
        }

        $updateData = [
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'ficha' => $ficha !== '' ? $ficha : null,
        ];
        if ($password !== '') {
            $updateData['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $userModel->update($userId, $updateData);

        $this->redirectWithFlash('/admin/users', 'success', 'Usuario actualizado exitosamente');
    }

    public function deleteUser(string $id): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $userId = (int) $id;
        if ($userId === (int) $user['id']) {
            $this->redirectWithFlash('/admin/users', 'error', 'No puedes eliminar tu propio usuario');
            return;
        }

        (new User())->delete($userId);
        $this->redirectWithFlash('/admin/users', 'success', 'Usuario eliminado exitosamente');
    }

    public function scenarios(): void
    {
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $this->view('admin/scenarios/index', [
            'title' => 'Gestion de Escenarios',
            'user' => $user,
            'scenarios' => (new Scenario())->listAll(),
        ]);
    }

    public function toggleScenario(string $id): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $scenarioModel = new Scenario();
        $scenarioId = (int) $id;
        $scenario = $scenarioModel->findById($scenarioId);
        if (!$scenario) {
            $this->redirectWithFlash('/admin/scenarios', 'error', 'Escenario no encontrado');
            return;
        }

        $newStatus = (int) !((bool) ($scenario['is_active'] ?? false));
        $scenarioModel->updateStatus($scenarioId, $newStatus);

        $this->redirectWithFlash('/admin/scenarios', 'success', $newStatus === 1 ? 'Escenario activado' : 'Escenario desactivado');
    }

    public function settings(): void
    {
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $data = $this->maintenance->loadSettings();

        $this->view('admin/settings', [
            'title' => 'Configuracion del Sistema',
            'user' => $user,
            'settings' => $data['settings'],
            'status' => $data['status'],
        ]);
    }

    public function saveSettings(): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $this->maintenance->saveSettings($_POST);
        $this->redirectWithFlash('/admin/settings', 'success', 'Configuracion actualizada correctamente.');
    }

    public function settingsAction(): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $action = $this->sanitize((string) ($_POST['action'] ?? ''));
        switch ($action) {
            case 'clear_cache':
                $deleted = $this->maintenance->clearCache();
                $this->redirectWithFlash('/admin/settings', 'success', "Cache limpiada. Archivos eliminados: {$deleted}.");
                return;

            case 'backup_db':
                $backupPath = $this->maintenance->backupDatabase();
                $this->redirectWithFlash(
                    '/admin/settings',
                    $backupPath !== null ? 'success' : 'error',
                    $backupPath !== null ? 'Backup creado en: ' . $backupPath : 'No fue posible crear el backup.'
                );
                return;

            case 'export_data':
                try {
                    $rows = $this->maintenance->buildUsersCsvRows();
                } catch (\Throwable $e) {
                    $this->redirectWithFlash('/admin/settings', 'error', 'No fue posible exportar los datos.');
                    return;
                }

                $fileName = 'usuarios-export-' . date('Ymd-His') . '.csv';
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $fileName . '"');
                $output = fopen('php://output', 'wb');
                fputcsv($output, $rows !== [] ? array_keys($rows[0]) : ['id', 'name', 'email', 'role', 'ficha', 'created_at']);
                foreach ($rows as $row) {
                    fputcsv($output, $row);
                }
                fclose($output);
                exit;

            case 'retroactive_achievements':
                $result = $this->maintenance->runRetroactiveAchievements();
                $this->redirectWithFlash(
                    '/admin/settings',
                    'success',
                    "Retroactivo completado: {$result['users_processed']} usuarios procesados, {$result['total_unlocked']} logros desbloqueados."
                );
                return;

            default:
                $this->redirectWithFlash('/admin/settings', 'warning', 'Accion no reconocida.');
                return;
        }
    }

    public function logs(): void
    {
        $user = $this->requireAnyRole(['admin']);
        if ($user === null) {
            return;
        }

        $data = $this->maintenance->listLogs();

        $this->view('admin/logs', [
            'title' => 'Logs del Sistema',
            'user' => $user,
            'files' => $data['files'],
            'logContent' => $data['logContent'],
        ]);
    }
}
