<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Validator;
use App\Models\Achievement;
use App\Models\GameSession;
use App\Models\Scenario;
use App\Models\User;
use App\Services\AdminMaintenanceService;

final class AdminController extends Controller
{
    private const int PER_PAGE = 15;
    private const array ROLES = ['aprendiz', 'instructor', 'admin'];

    public function dashboard(): void
    {
        $users = new User();
        $this->view('admin/dashboard', [
            'title' => 'Panel de administración',
            'stats' => [
                'total_users' => $users->countAll(),
                'total_aprendices' => $users->countByRole('aprendiz'),
                'total_instructores' => $users->countByRole('instructor'),
                'total_admins' => $users->countByRole('admin'),
                'total_scenarios' => count((new Scenario())->listActive()),
                'total_achievements' => (int) ((new Achievement())->getStats()['total_achievements'] ?? 0),
                ...(new GameSession())->getGlobalStats(),
            ],
            'recentUsers' => $users->getRecentUsers(8),
        ]);
    }

    public function users(): void
    {
        $users = new User();
        $filters = ['role' => Request::query('role'), 'name' => Request::query('name'), 'email' => Request::query('email'), 'status' => Request::query('status')];
        $total = $users->countFiltered($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) Request::query('page', '1')));

        $this->view('admin/users/index', [
            'title' => 'Usuarios',
            'users' => $users->paginate($filters, $page, self::PER_PAGE),
            'filters' => $filters,
            'pagination' => ['page' => $page, 'total' => $total, 'totalPages' => $pages],
        ]);
    }

    public function createUser(): void
    {
        $this->view('admin/users/form', ['title' => 'Crear usuario', 'targetUser' => null]);
    }

    public function storeUser(): void
    {
        [$data, $errors] = $this->userInput(null);
        if ($errors !== []) {
            http_response_code(422);
            $this->view('admin/users/form', ['title' => 'Crear usuario', 'targetUser' => null, 'errors' => $errors, 'old' => $data]);
            return;
        }

        (new User())->create([...$data, 'password' => password_hash(Request::raw('password'), PASSWORD_DEFAULT)]);
        $this->redirectWithFlash('/admin/users', 'success', 'La cuenta quedó creada.');
    }

    public function editUser(string $id): void
    {
        $this->view('admin/users/form', ['title' => 'Editar usuario', 'targetUser' => $this->target((int) $id)]);
    }

    public function updateUser(string $id): void
    {
        $target = $this->target((int) $id);
        [$data, $errors] = $this->userInput((int) $id);
        $isSelf = (int) $id === $this->user()['id'];
        $data['active'] = $isSelf || isset($_POST['active']);
        if ($isSelf && $data['role'] !== 'admin') {
            $errors['role'][] = 'No puedes quitarte el rol de administrador.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->view('admin/users/form', ['title' => 'Editar usuario', 'targetUser' => $target, 'errors' => $errors, 'old' => $data]);
            return;
        }

        $password = Request::raw('password');
        (new User())->update((int) $id, [
            ...$data,
            ...($password !== '' ? ['password' => password_hash($password, PASSWORD_DEFAULT)] : []),
        ]);
        $this->redirectWithFlash('/admin/users', 'success', 'Los cambios de la cuenta quedaron guardados.');
    }

    public function deleteUser(string $id): never
    {
        if ((int) $id === $this->user()['id']) {
            $this->redirectWithFlash('/admin/users', 'error', 'No puedes eliminar tu propia cuenta.');
        }

        (new User())->delete((int) $this->target((int) $id)['id']);
        $this->redirectWithFlash('/admin/users', 'success', 'La cuenta quedó eliminada.');
    }

    public function scenarios(): void
    {
        $this->view('admin/scenarios/index', ['title' => 'Escenarios', 'scenarios' => (new Scenario())->listAll()]);
    }

    public function toggleScenario(string $id): never
    {
        $scenarios = new Scenario();
        $scenario = $scenarios->findById((int) $id) ?? $this->notFound('Este escenario ya no existe.');
        $active = !(bool) $scenario['is_active'];
        if ($active && $scenario['approved_at'] === null) {
            $this->redirectWithFlash("/scenarios/{$id}/review", 'warning', 'Este caso es un borrador. Léelo y apruébalo para mostrarlo.');
        }
        $scenarios->updateStatus((int) $id, $active);
        $this->redirectWithFlash('/admin/scenarios', 'success', $active ? 'El escenario quedó activo.' : 'El escenario quedó oculto para los aprendices.');
    }

    public function settings(): void
    {
        $this->view('admin/settings', ['title' => 'Ajustes', ...(new AdminMaintenanceService())->loadSettings()]);
    }

    public function saveSettings(): never
    {
        (new AdminMaintenanceService())->saveSettings($_POST);
        $this->redirectWithFlash('/admin/settings', 'success', 'Los ajustes quedaron guardados.');
    }

    public function settingsAction(): never
    {
        $maintenance = new AdminMaintenanceService();

        switch (Request::post('action')) {
            case 'clear_cache':
                $this->redirectWithFlash('/admin/settings', 'success', 'Caché limpia. Archivos eliminados: ' . $maintenance->clearCache() . '.');
                // no break: redirectWithFlash termina la petición

            case 'backup_db':
                $name = $maintenance->backupDatabase();
                $this->redirectWithFlash('/admin/settings', 'success', "Copia de seguridad guardada en storage/backup/{$name}.");
                // no break

            case 'export_data':
                $this->sendUsersCsv($maintenance);
                // no break

            case 'retroactive_achievements':
                $result = $maintenance->runRetroactiveAchievements();
                $this->redirectWithFlash('/admin/settings', 'success', "Revisamos {$result['users_processed']} cuentas y desbloqueamos {$result['total_unlocked']} logros.");
                // no break

            default:
                throw new HttpException(400, 'No reconocemos esa acción.');
        }
    }

    public function logs(): void
    {
        $this->view('admin/logs', ['title' => 'Registros del sistema', ...(new AdminMaintenanceService())->listLogs()]);
    }

    private function sendUsersCsv(AdminMaintenanceService $maintenance): never
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="usuarios-' . date('Ymd-His') . '.csv"');
        header('Cache-Control: private, no-store');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new \RuntimeException('No se pudo abrir la salida del CSV.');
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['id', 'nombre', 'correo', 'rol', 'ficha', 'fecha_creacion'], escape: '');
        foreach ($maintenance->usersForExport() as $row) {
            // Un texto que empieza como fórmula se ejecutaría al abrirlo en Excel.
            fputcsv($output, array_map(
                static fn(mixed $v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) === 1 ? "'" . $v : (string) $v,
                $row,
            ), escape: '');
        }
        fclose($output);
        exit;
    }

    /** @return array<string, mixed> */
    private function target(int $id): array
    {
        return (new User())->findById($id) ?? $this->notFound('No encontramos esta cuenta.');
    }

    /** @return array{0: array<string, mixed>, 1: array<string, list<string>>} */
    private function userInput(?int $id): array
    {
        $data = ['name' => Request::post('name'), 'email' => Request::post('email'), 'role' => Request::post('role'), 'ficha' => Request::post('ficha')];
        $errors = Validator::validate($data, ['name' => 'required|min:3|max:100', 'email' => 'required|email|max:150', 'role' => 'required', 'ficha' => 'max:50']);
        if (!in_array($data['role'], self::ROLES, true)) {
            $errors['role'] = ['Elige un rol de la lista.'];
        }
        if ($id === null || Request::raw('password') !== '') {
            $errors += Validator::newPassword(Request::raw('password'), Request::raw('password_confirmation'));
        }
        $existing = isset($errors['email']) ? null : (new User())->findByEmail($data['email']);
        if ($existing !== null && (int) $existing['id'] !== $id) {
            $errors['email'][] = 'Este correo ya lo usa otra cuenta.';
        }
        $data['ficha'] = $data['ficha'] !== '' ? $data['ficha'] : null;

        return [$data, $errors];
    }
}
