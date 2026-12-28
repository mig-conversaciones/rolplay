<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\UserMessageException;
use App\Models\Achievement;
use App\Models\Decision;
use App\Models\Expedition;
use App\Models\GameSession;
use App\Services\DynamicSessionFlowService;
use App\Services\PuterSettings;
use App\Services\ScenarioPlayService;

final class SessionController extends Controller
{
    private readonly DynamicSessionFlowService $flow;

    public function __construct()
    {
        $this->flow = new DynamicSessionFlowService();
    }

    public function startDynamic(string $programId): never
    {
        try {
            $sessionId = $this->flow->startSession($this->user()['id'], (int) $programId);
        } catch (UserMessageException $error) {
            $this->redirectWithFlash('/learner/programs', 'error', $error->getMessage());
        }

        $this->redirect("/sessions/{$sessionId}/play");
    }

    public function play(string $id): void
    {
        $data = $this->flow->loadPlayData($this->user()['id'], (int) $id) ?? $this->notFound('No encontramos esta simulación.');
        if ($data['session']['status'] === 'completed') {
            $this->redirect("/sessions/{$id}/results");
        }

        $puter = PuterSettings::forClient();
        $this->view('sessions/play_dynamic', [
            'title' => 'Etapa ' . $data['currentStage'] . ' de 3',
            ...$data,
            'puter' => $puter,
            'usesPuter' => $puter['enabled'] && $data['currentStage'] < 3,
        ]);
    }

    public function submitDecision(string $id): never
    {
        $generated = json_decode(Request::raw('generated'), true);
        $this->json($this->flow->submitDecision(
            $this->user()['id'],
            (int) $id,
            Request::postInt('stage'),
            Request::postInt('option', -1),
            is_array($generated) ? $generated : null,
        ));
    }

    public function results(string $id): void
    {
        $userId = $this->user()['id'];
        $session = (new GameSession())->findByIdForUser((int) $id, $userId) ?? $this->notFound('No encontramos esta simulación.');
        $isDynamic = (bool) $session['is_dynamic'];

        if ($session['status'] !== 'completed') {
            $this->redirectWithFlash(
                match (true) {
                    $isDynamic => "/sessions/{$id}/play",
                    $session['expedition_id'] !== null => '/expeditions/' . (int) $session['expedition_id'],
                    default => '/scenarios/' . (int) $session['scenario_id'],
                },
                'warning',
                'Termina la simulación para ver tus resultados.',
            );
        }

        $decisions = (new Decision())->listBySession((int) $id);
        $this->view('sessions/results', [
            'title' => 'Resultados',
            'session' => $session,
            'review' => $isDynamic ? $this->flow->review($session, $decisions) : (new ScenarioPlayService())->review($session, $decisions),
            'achievements' => (new Achievement())->unlockedSince($userId, (string) $session['completed_at']),
        ]);
    }

    /** Dirección anterior del detalle: se conserva para no romper enlaces guardados. */
    public function show(string $id): never
    {
        $this->redirect("/sessions/{$id}/results");
    }

    public function delete(string $id): never
    {
        $sessions = new GameSession();
        $userId = $this->user()['id'];
        $session = $sessions->findByIdForUser((int) $id, $userId) ?? $this->notFound('No encontramos esta simulación.');
        if ($session['expedition_id'] !== null && ((new Expedition())->findForUser((int) $session['expedition_id'], $userId)['status'] ?? '') === 'active') {
            $this->redirectWithFlash('/expeditions/' . (int) $session['expedition_id'], 'error', 'Esta simulación es parte de tu expedición en curso. Podrás eliminarla cuando la expedición termine.');
        }
        $sessions->deleteForUser((int) $id, $userId);

        $target = Request::post('return_to') === 'history' && $session['scenario_id'] !== null
            && $sessions->historyByUser($userId, 1, (int) $session['scenario_id']) !== []
                ? '/profile/scenarios/' . (int) $session['scenario_id'] . '/history'
                : '/profile';
        $this->redirectWithFlash($target, 'success', 'Eliminaste la simulación de tu historial.');
    }
}
