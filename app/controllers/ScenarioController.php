<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\GameSession;
use App\Models\Program;
use App\Models\Route;
use App\Models\Scenario;
use App\Services\PuterSettings;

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
            $assigned = array_merge(...array_column((new Route())->listForLearnerByFicha($user['ficha']), 'scenario_ids'));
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
        $scenario = (new Scenario())->findActiveById((int) $id) ?? $this->notFound('Este escenario no está disponible.');
        $playable = count(array_filter($scenario['steps'], static fn(array $s): bool => count($s['options']) >= 2));
        $puter = PuterSettings::forClient();

        $this->view('scenarios/show', [
            'title' => $scenario['title'],
            'scenario' => $scenario,
            'steps' => $playable < 2 ? 3 : $playable,
            'resumable' => (new GameSession())->findResumable($this->user()['id'], (int) $id) !== null,
            'canManage' => $this->canManage($scenario),
            'puter' => $puter,
            'usesPuter' => $puter['enabled'] && $playable < 2,
        ]);
    }

    public function delete(string $id): never
    {
        $scenarios = new Scenario();
        $scenario = $scenarios->findById((int) $id) ?? $this->notFound('Este escenario ya no existe.');
        if (!$this->canManage($scenario)) {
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

    /** @param array<string, mixed> $scenario */
    private function canManage(array $scenario): bool
    {
        $user = $this->user();
        $programId = (int) ($scenario['program_id'] ?? 0);

        return $user['role'] === 'admin'
            || ($user['role'] === 'instructor' && $programId > 0 && (new Program())->findByIdForInstructor($programId, $user['id']) !== null);
    }
}
