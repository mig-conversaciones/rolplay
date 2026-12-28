<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\GameSession;
use App\Models\Route;
use App\Models\Scenario;
use App\Services\ExpeditionService;
use App\Services\PuterSettings;
use App\Services\ScenarioReviewService;

final class ScenarioController extends Controller
{
    public function index(): void
    {
        $user = $this->user();
        $scenarios = new Scenario();
        $list = $scenarios->listActive();
        $completed = (new GameSession())->completedScenarioIdsByUser($user['id']);
        $fromRoute = false;

        // Mientras la ficha tenga una ruta sin terminar, se muestran solo los escenarios que faltan.
        if ($user['role'] === 'aprendiz' && $user['ficha'] !== '') {
            // Las expediciones se juegan desde su mapa: no limitan la práctica libre.
            $routes = array_filter((new Route())->listForLearnerByFicha($user['ficha']), static fn(array $r): bool => $r['mode'] !== 'expedicion' || !ExpeditionService::enabled());
            $assigned = array_merge(...array_column($routes, 'scenario_ids'));
            $pending = $scenarios->listActiveByIds(array_values(array_diff(array_unique(array_map(intval(...), $assigned)), $completed)));
            if ($pending !== []) {
                $list = $pending;
                $fromRoute = true;
            }
        }

        $this->view('scenarios/index', [
            'title' => 'Escenarios',
            'scenarios' => $list,
            'completedIds' => $completed,
            'fromRoute' => $fromRoute,
        ]);
    }

    public function show(string $id): void
    {
        $scenario = (new Scenario())->findById((int) $id);
        $isStaff = $this->user()['role'] !== 'aprendiz';
        if ($scenario !== null && $isStaff && !(bool) $scenario['is_active']) {
            $this->redirect("/scenarios/{$id}/review");
        }
        if ($scenario === null || !(bool) $scenario['is_active']) {
            $this->notFound('Este escenario no está disponible.');
        }
        $playable = count(array_filter($scenario['steps'], static fn(array $s): bool => count($s['options']) >= 2));
        $puter = PuterSettings::forClient();

        $this->view('scenarios/show', [
            'title' => $scenario['title'],
            'scenario' => $scenario,
            'steps' => $playable < 2 ? 3 : $playable,
            'resumable' => (new GameSession())->findResumable($this->user()['id'], (int) $id) !== null,
            'isStaff' => $isStaff,
            'puter' => $puter,
            'usesPuter' => $puter['enabled'] && $playable < 2,
        ]);
    }

    public function delete(string $id): never
    {
        $scenarios = new Scenario();
        $scenario = $scenarios->findById((int) $id) ?? $this->notFound('Este escenario ya no existe.');
        if (!ScenarioReviewService::canManage($this->user(), $scenario)) {
            $this->redirectWithFlash("/scenarios/{$id}", 'error', 'Solo puedes eliminar escenarios de tus programas.');
        }

        Database::transaction(static function () use ($scenarios, $id): void {
            (new Route())->removeScenarioFromAllRoutes((int) $id);
            $scenarios->deleteById((int) $id);
        });

        $programId = (int) ($scenario['program_id'] ?? 0);
        $this->redirectWithFlash(match (true) {
            $programId > 0 => "/instructor/programs/{$programId}",
            $this->user()['role'] === 'admin' => '/admin/scenarios',
            default => '/scenarios',
        }, 'success', 'El escenario quedó eliminado.');
    }
}
