<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Decision;
use App\Models\GameSession;
use App\Services\DynamicSessionFlowService;

final class SessionController extends Controller
{
    private DynamicSessionFlowService $flow;

    public function __construct()
    {
        $this->flow = new DynamicSessionFlowService();
    }

    public function startDynamic(string $programId): void
    {
        $this->csrfVerify();
        $user = $this->requireAuth();
        if ($user === null) {
            return;
        }

        $programIdInt = (int) $programId;
        if ($programIdInt <= 0) {
            $this->redirectWithFlash('/routes', 'error', 'ID de programa invalido');
            return;
        }

        try {
            $sessionId = $this->flow->startSession((int) $user['id'], $programIdInt);
            $this->redirectWithFlash('/sessions/' . $sessionId . '/play', 'success', 'Escenario dinamico generado. Comienza tu simulacion.');
        } catch (\Throwable $e) {
            error_log('Error iniciando sesion dinamica: ' . $e->getMessage());
            $this->redirectWithFlash('/routes', 'error', $e->getMessage());
        }
    }

    public function play(string $id): void
    {
        $user = $this->requireAuth();
        if ($user === null) {
            return;
        }

        $sessionId = (int) $id;
        if ($sessionId <= 0) {
            $this->redirect('/profile');
            return;
        }

        $data = $this->flow->loadPlayData((int) $user['id'], $sessionId);
        if ($data === null) {
            $this->abortNotFound('Sesion no encontrada');
            return;
        }

        if (($data['session']['status'] ?? '') === 'completed') {
            $this->redirect('/sessions/' . $sessionId . '/results');
            return;
        }

        $this->view('sessions/play_dynamic', [
            'title' => 'Escenario Dinamico - Etapa ' . $data['currentStage'],
            'user' => $user,
            'session' => $data['session'],
            'currentStage' => $data['currentStage'],
            'stageContent' => $data['stageContent'],
            'previousDecisions' => $data['previousDecisions'],
            'program' => $data['program'],
            'softSkills' => $data['softSkills'],
        ]);
    }

    public function submitDecision(string $id): void
    {
        $this->csrfVerify();

        $user = $this->getAuthUser();
        if ($user === null) {
            $this->json(['success' => false, 'message' => 'No autenticado'], 401);
        }

        $chosenOption = (int) ($_POST['option'] ?? -1);
        if ($chosenOption < 0 || $chosenOption > 2) {
            $this->json(['success' => false, 'message' => 'Opcion invalida'], 400);
        }

        $generatedPayload = $this->decodeGeneratedStagePayload((string) ($_POST['generated_stage_json'] ?? ''));

        try {
            $this->json(
                $this->flow->submitDecision((int) $user['id'], (int) $id, $chosenOption, $generatedPayload)
            );
        } catch (\RuntimeException $e) {
            $this->json(['success' => false, 'message' => $e->getMessage()], 404);
        } catch (\Throwable $e) {
            error_log('Error procesando decision: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => 'Error procesando decision: ' . $e->getMessage()], 500);
        }
    }

    public function results(string $id): void
    {
        $user = $this->requireAuth();
        if ($user === null) {
            return;
        }

        $sessionId = (int) $id;
        $data = $this->flow->loadResultsData((int) $user['id'], $sessionId);
        if ($data === null) {
            $sessionModel = new GameSession();
            $session = $sessionModel->findByIdForUser($sessionId, (int) $user['id']);
            if ($session && ($session['status'] ?? '') !== 'completed') {
                $this->redirectWithFlash('/sessions/' . $sessionId . '/play', 'warning', 'Esta sesion aun no esta completada');
                return;
            }

            $this->abortNotFound('Sesion no encontrada');
            return;
        }

        $this->view('sessions/results_dynamic', [
            'title' => 'Resultados del Escenario',
            'user' => $user,
            'session' => $data['session'],
            'decisions' => $data['decisions'],
            'softSkills' => $data['softSkills'],
            'finalScores' => $data['finalScores'],
            'overallFeedback' => $data['overallFeedback'],
            'recentAchievements' => $data['recentAchievements'],
        ]);
    }

    public function show(string $id): void
    {
        $user = $this->requireAuth();
        if ($user === null) {
            return;
        }

        $sessionId = (int) $id;
        if ($sessionId <= 0) {
            $this->redirect('/profile');
            return;
        }

        $sessionModel = new GameSession();
        $session = $sessionModel->findByIdForUser($sessionId, (int) $user['id']);
        if (!$session) {
            $this->abortNotFound('Sesion no encontrada');
            return;
        }

        $decisionModel = new Decision();
        $decisions = $decisionModel->listBySession($sessionId);

        $this->view('sessions/show', [
            'title' => 'Detalle de sesion',
            'user' => $user,
            'session' => $session,
            'decisions' => $decisions,
        ]);
    }

    public function delete(string $id): void
    {
        $this->csrfVerify();
        $user = $this->requireAuth();
        if ($user === null) {
            return;
        }

        $sessionId = (int) $id;
        if ($sessionId <= 0) {
            $_SESSION['error'] = 'ID de sesion invalido.';
            $this->redirect('/profile');
            return;
        }

        $sessionModel = new GameSession();
        $session = $sessionModel->findByIdForUser($sessionId, (int) $user['id']);
        if (!$session) {
            $_SESSION['error'] = 'Sesion no encontrada o no tienes permiso para eliminarla.';
            $this->redirect('/profile');
            return;
        }

        try {
            $sessionModel->deleteSession($sessionId);
            $_SESSION['success'] = 'Sesion eliminada correctamente del historial.';
        } catch (\Throwable $e) {
            error_log('Error eliminando sesion: ' . $e->getMessage());
            $_SESSION['error'] = 'No se pudo eliminar la sesion. Intenta mas tarde.';
        }

        $redirect = $_GET['redirect'] ?? '';
        if ($redirect === 'history' && isset($session['scenario_id'])) {
            $this->redirect('/profile/scenarios/' . $session['scenario_id'] . '/history');
            return;
        }

        $this->redirect('/profile');
    }

    private function decodeGeneratedStagePayload(string $payload): ?array
    {
        if (trim($payload) === '') {
            return null;
        }

        $decoded = json_decode($payload, true);
        return is_array($decoded) ? $decoded : null;
    }
}
