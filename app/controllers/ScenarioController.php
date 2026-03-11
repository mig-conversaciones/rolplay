<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\GameSession;
use App\Models\Program;
use App\Models\Route;
use App\Models\Scenario;

final class ScenarioController extends Controller
{
    public function index(): void
    {
        $model = new Scenario();
        $user = $this->getAuthUser();
        $scenarios = $model->allActive();

        if ($user && ($user['role'] ?? '') === 'aprendiz') {
            $ficha = trim((string) ($user['ficha'] ?? ''));
            if ($ficha !== '') {
                $routeModel = new Route();
                $routes = $routeModel->listForLearnerByFicha($ficha);
                $routeScenarioIds = [];
                foreach ($routes as $route) {
                    foreach (($route['scenario_ids'] ?? []) as $sid) {
                        $sidInt = (int) $sid;
                        if ($sidInt > 0) {
                            $routeScenarioIds[] = $sidInt;
                        }
                    }
                }
                $routeScenarioIds = array_values(array_unique($routeScenarioIds));

                if (!empty($routeScenarioIds)) {
                    $sessionModel = new GameSession();
                    $completedIds = $sessionModel->completedScenarioIdsByUser((int) $user['id']);
                    $remaining = array_values(array_diff($routeScenarioIds, $completedIds));

                    // Hasta completar toda la ruta, ocultar escenarios ya entrenados.
                    if (!empty($remaining)) {
                        $scenarios = $model->listActiveByIds($remaining);
                    }
                }
            }
        }

        $this->view('scenarios/index', [
            'title' => 'Escenarios',
            'scenarios' => $scenarios,
            'user' => $user,
        ]);
    }

    public function show(string $id): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        $scenarioId = (int) $id;
        if ($scenarioId <= 0) {
            $this->redirect('/scenarios');
            return;
        }

        $model = new Scenario();
        $scenario = $model->findActiveById($scenarioId);

        if (!$scenario) {
            http_response_code(404);
            $this->view('errors/404', [
                'title' => 'Escenario no encontrado',
            ]);
            return;
        }

        $canManageScenario = $this->canManageScenario($user, $scenario);

        $this->view('scenarios/show', [
            'title' => $scenario['title'],
            'scenario' => $scenario,
            'user' => $user,
            'canManageScenario' => $canManageScenario,
        ]);
    }

    public function delete(string $id): void
    {
        $this->csrfVerify();
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        if (!in_array($user['role'] ?? '', ['instructor', 'admin'], true)) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'No tienes permisos para eliminar escenarios.',
            ];
            $this->redirect('/scenarios');
            return;
        }

        $scenarioId = (int) $id;
        if ($scenarioId <= 0) {
            $this->redirect('/scenarios');
            return;
        }

        $scenarioModel = new Scenario();
        $scenario = $scenarioModel->findById($scenarioId);

        if (!$scenario) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Escenario no encontrado.',
            ];
            $this->redirect('/scenarios');
            return;
        }

        if (!$this->canManageScenario($user, $scenario)) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'No tienes permisos para eliminar este escenario.',
            ];
            $this->redirect('/scenarios/' . $scenarioId);
            return;
        }

        try {
            $routeModel = new Route();
            $routeModel->removeScenarioFromAllRoutes($scenarioId);
            $scenarioModel->deleteById($scenarioId);

            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Escenario eliminado correctamente.',
            ];
        } catch (\Throwable $e) {
            error_log('Error eliminando escenario ' . $scenarioId . ': ' . $e->getMessage());
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'No se pudo eliminar el escenario.',
            ];
            $this->redirect('/scenarios/' . $scenarioId);
            return;
        }

        $programId = (int) ($scenario['program_id'] ?? 0);
        if ($programId > 0) {
            $this->redirect('/instructor/programs/' . $programId);
            return;
        }

        if (($user['role'] ?? '') === 'admin') {
            $this->redirect('/admin/scenarios');
            return;
        }

        $this->redirect('/scenarios');
    }

    private function canManageScenario(array $user, array $scenario): bool
    {
        if (($user['role'] ?? '') === 'admin') {
            return true;
        }

        if (($user['role'] ?? '') !== 'instructor') {
            return false;
        }

        $programId = (int) ($scenario['program_id'] ?? 0);
        if ($programId <= 0) {
            return false;
        }

        $programModel = new Program();
        $program = $programModel->findByIdForInstructor($programId, (int) ($user['id'] ?? 0));

        return $program !== null;
    }
}
