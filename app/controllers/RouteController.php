<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\GameSession;
use App\Models\Route;
use App\Models\Scenario;

final class RouteController extends Controller
{
    public function index(): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        if (!in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->redirect('/');
            return;
        }

        $routeModel = new Route();
        $routes = $user['role'] === 'admin'
            ? $routeModel->listAll()
            : $routeModel->listByInstructor((int) $user['id']);

        $this->view('routes/index', [
            'title' => 'Rutas de aprendizaje',
            'user' => $user,
            'routes' => $routes,
        ]);
    }

    public function show(string $id): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        if (!in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->redirect('/');
            return;
        }

        $routeId = (int) $id;
        if ($routeId <= 0) {
            $this->redirect('/instructor/routes');
            return;
        }

        $routeModel = new Route();
        $route = $user['role'] === 'admin'
            ? $routeModel->findById($routeId)
            : $routeModel->findByIdForInstructor($routeId, (int) $user['id']);
        if (!$route) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Ruta no encontrada']);
            return;
        }

        $scenarioModel = new Scenario();
        $scenarioMap = $scenarioModel->findTitlesByIds($route['scenario_ids'] ?? []);

        $orderedScenarios = [];
        foreach (($route['scenario_ids'] ?? []) as $sid) {
            $sidInt = (int) $sid;
            if (isset($scenarioMap[$sidInt])) {
                $orderedScenarios[] = $scenarioMap[$sidInt];
            } else {
                $orderedScenarios[] = [
                    'id' => $sidInt,
                    'title' => 'Escenario #' . $sidInt,
                    'area' => '',
                    'difficulty' => '',
                ];
            }
        }

        $this->view('routes/show', [
            'title' => 'Detalle de ruta',
            'user' => $user,
            'route' => $route,
            'scenarios' => $orderedScenarios,
            'isInstructorView' => true,
        ]);
    }

    public function create(): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        if (!in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->redirect('/');
            return;
        }

        $scenarioModel = new Scenario();
        $scenarios = $scenarioModel->listActiveBasic();

        $this->renderRouteForm($user, [
            'title' => 'Crear ruta',
            'heading' => 'Crear Ruta',
            'subtitle' => 'Define una secuencia de escenarios y asignala a fichas/grupos',
            'formAction' => '/instructor/routes',
            'submitLabel' => 'Guardar Ruta',
            'routeData' => [
                'name' => '',
                'description' => '',
                'scenario_ids' => [],
                'groups' => '',
                'start_date' => '',
                'end_date' => '',
            ],
        ], $scenarios);
    }

    public function store(): void
    {
        $this->csrfVerify();
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        if (!in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->redirect('/');
            return;
        }

        $data = $this->buildRoutePayloadFromRequest();
        $errors = $this->validateRoutePayload($data);

        if (!empty($errors)) {
            $scenarioModel = new Scenario();
            $scenarios = $scenarioModel->listActiveBasic();

            $this->renderRouteForm($user, [
                'title' => 'Crear ruta',
                'heading' => 'Crear Ruta',
                'subtitle' => 'Define una secuencia de escenarios y asignala a fichas/grupos',
                'formAction' => '/instructor/routes',
                'submitLabel' => 'Guardar Ruta',
                'routeData' => $data,
                'errors' => $errors,
            ], $scenarios);
            return;
        }

        $routeModel = new Route();
        $routeModel->create([
            'name' => $data['name'],
            'description' => $data['description'],
            'instructor_id' => (int) $user['id'],
            'scenario_ids' => $data['scenario_ids'],
            'groups' => $data['groups'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
        ]);

        $this->redirect('/instructor/routes');
    }

    public function edit(string $id): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        if (!in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->redirect('/');
            return;
        }

        $routeId = (int) $id;
        if ($routeId <= 0) {
            $this->redirect('/instructor/routes');
            return;
        }

        $routeModel = new Route();
        $route = $this->findManageableRoute($routeModel, $user, $routeId);
        if (!$route) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Ruta no encontrada']);
            return;
        }

        $scenarioModel = new Scenario();
        $scenarios = $scenarioModel->listActiveBasic();

        $this->renderRouteForm($user, [
            'title' => 'Editar ruta',
            'heading' => 'Editar Ruta',
            'subtitle' => 'Actualiza fechas, fichas asignadas y escenarios sin duplicar la ruta',
            'formAction' => '/instructor/routes/' . $routeId,
            'submitLabel' => 'Guardar Cambios',
            'routeData' => [
                'name' => (string) ($route['name'] ?? ''),
                'description' => (string) ($route['description'] ?? ''),
                'scenario_ids' => $route['scenario_ids'] ?? [],
                'groups' => implode(', ', array_map('strval', $route['groups'] ?? [])),
                'start_date' => (string) ($route['start_date'] ?? ''),
                'end_date' => (string) ($route['end_date'] ?? ''),
            ],
        ], $scenarios);
    }

    public function update(string $id): void
    {
        $this->csrfVerify();

        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        if (!in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->redirect('/');
            return;
        }

        $routeId = (int) $id;
        if ($routeId <= 0) {
            $this->redirect('/instructor/routes');
            return;
        }

        $routeModel = new Route();
        $route = $this->findManageableRoute($routeModel, $user, $routeId);
        if (!$route) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Ruta no encontrada']);
            return;
        }

        $data = $this->buildRoutePayloadFromRequest();
        $errors = $this->validateRoutePayload($data);

        if (!empty($errors)) {
            $scenarioModel = new Scenario();
            $scenarios = $scenarioModel->listActiveBasic();

            $this->renderRouteForm($user, [
                'title' => 'Editar ruta',
                'heading' => 'Editar Ruta',
                'subtitle' => 'Actualiza fechas, fichas asignadas y escenarios sin duplicar la ruta',
                'formAction' => '/instructor/routes/' . $routeId,
                'submitLabel' => 'Guardar Cambios',
                'routeData' => $data,
                'errors' => $errors,
            ], $scenarios);
            return;
        }

        $routeModel->update($routeId, [
            'name' => $data['name'],
            'description' => $data['description'],
            'scenario_ids' => $data['scenario_ids'],
            'groups' => $data['groups_list'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
        ]);

        $this->redirect('/instructor/routes/' . $routeId);
    }

    public function learnerIndex(): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $ficha = trim((string) ($user['ficha'] ?? ''));
        $routeModel = new Route();
        $routes = $ficha !== '' ? $routeModel->listForLearnerByFicha($ficha) : [];

        $this->view('routes/learner_index', [
            'title' => 'Mis rutas',
            'user' => $user,
            'routes' => $routes,
            'ficha' => $ficha,
        ]);
    }

    public function learnerShow(string $id): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $routeId = (int) $id;
        if ($routeId <= 0) {
            $this->redirect('/routes');
            return;
        }

        $routeModel = new Route();
        $route = $routeModel->findAvailableByIdForLearner($routeId);
        if (!$route) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Ruta no encontrada']);
            return;
        }

        $ficha = trim((string) ($user['ficha'] ?? ''));
        $groups = array_map('strval', $route['groups'] ?? []);
        if ($ficha === '' || (!empty($groups) && !in_array($ficha, $groups, true))) {
            $this->redirect('/routes');
            return;
        }

        $scenarioIds = array_values(array_filter(array_map('intval', $route['scenario_ids'] ?? [])));
        $sessionModel = new GameSession();
        $completedIds = $sessionModel->completedScenarioIdsByUser((int) $user['id']);
        $remainingIds = array_values(array_diff($scenarioIds, $completedIds));

        $scenarioModel = new Scenario();
        $visibleIds = !empty($remainingIds) ? $remainingIds : $scenarioIds;
        $scenarioMap = $scenarioModel->findTitlesByIds($visibleIds);

        $orderedScenarios = [];
        foreach ($visibleIds as $sidInt) {
            $orderedScenarios[] = $scenarioMap[$sidInt] ?? [
                'id' => $sidInt,
                'title' => 'Escenario #' . $sidInt,
                'area' => '',
                'difficulty' => '',
            ];
        }

        $this->view('routes/learner_show', [
            'title' => 'Ruta asignada',
            'user' => $user,
            'route' => $route,
            'scenarios' => $orderedScenarios,
            'isInstructorView' => false,
        ]);
    }

    private function findManageableRoute(Route $routeModel, array $user, int $routeId): ?array
    {
        if (($user['role'] ?? '') === 'admin') {
            return $routeModel->findById($routeId);
        }

        return $routeModel->findByIdForInstructor($routeId, (int) $user['id']);
    }

    private function buildRoutePayloadFromRequest(): array
    {
        $scenarioIdsRaw = $_POST['scenario_ids'] ?? [];
        $scenarioIds = [];
        if (is_array($scenarioIdsRaw)) {
            foreach ($scenarioIdsRaw as $sid) {
                $sidInt = (int) $sid;
                if ($sidInt > 0) {
                    $scenarioIds[] = $sidInt;
                }
            }
        }

        $groupsText = $this->sanitize((string) ($_POST['groups'] ?? ''));
        $groups = array_values(array_filter(array_map('trim', preg_split('/[\s,;]+/', $groupsText) ?: [])));

        return [
            'name' => $this->sanitize((string) ($_POST['name'] ?? '')),
            'description' => $this->sanitize((string) ($_POST['description'] ?? '')),
            'scenario_ids' => $scenarioIds,
            'groups' => $groupsText,
            'groups_list' => $groups,
            'start_date' => trim((string) ($_POST['start_date'] ?? '')),
            'end_date' => trim((string) ($_POST['end_date'] ?? '')),
        ];
    }

    private function validateRoutePayload(array $data): array
    {
        $errors = $this->validate($data, [
            'name' => 'required|min:4|max:255',
        ]);

        if (empty($data['scenario_ids'])) {
            $errors['scenario_ids'][] = 'Selecciona al menos un escenario';
        }

        if ($data['start_date'] !== '' && !$this->isValidDate($data['start_date'])) {
            $errors['start_date'][] = 'La fecha de inicio no es valida';
        }

        if ($data['end_date'] !== '' && !$this->isValidDate($data['end_date'])) {
            $errors['end_date'][] = 'La fecha de fin no es valida';
        }

        if (
            $data['start_date'] !== ''
            && $data['end_date'] !== ''
            && $this->isValidDate($data['start_date'])
            && $this->isValidDate($data['end_date'])
            && $data['end_date'] < $data['start_date']
        ) {
            $errors['end_date'][] = 'La fecha de fin no puede ser anterior a la fecha de inicio';
        }

        return $errors;
    }

    private function isValidDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function renderRouteForm(array $user, array $config, array $scenarios): void
    {
        $this->view('routes/create', [
            'title' => $config['title'],
            'user' => $user,
            'scenarios' => $scenarios,
            'errors' => $config['errors'] ?? [],
            'old' => $config['routeData'],
            'heading' => $config['heading'],
            'subtitle' => $config['subtitle'],
            'formAction' => $config['formAction'],
            'submitLabel' => $config['submitLabel'],
        ]);
    }
}
