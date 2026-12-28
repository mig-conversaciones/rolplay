<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\UserMessageException;
use App\Services\ExpeditionService;
use App\Services\PuterSettings;
use App\Services\ScenarioPlayService;
use App\Services\SkillTree;

final class ExpeditionController extends Controller
{
    private readonly ExpeditionService $expeditions;

    public function __construct()
    {
        $this->expeditions = new ExpeditionService();
    }

    public function start(string $routeId): never
    {
        try {
            $user = $this->user();
            $id = $this->expeditions->start($user['id'], $user['ficha'], (int) $routeId);
        } catch (UserMessageException $error) {
            $this->redirectWithFlash("/routes/{$routeId}", 'error', $error->getMessage());
        }

        $this->redirect("/expeditions/{$id}");
    }

    public function show(string $id): void
    {
        $expedition = $this->expeditions->open($this->user()['id'], (int) $id);
        $finished = $expedition['status'] !== 'active';
        $stop = $expedition['map']['stops'][$expedition['current_stop']];
        $paused = !$finished && $stop['chosen'] !== null && $stop['options'][$stop['chosen']]['type'] === 'pause';

        $this->view($finished ? 'expeditions/summary' : 'expeditions/show', [
            'title' => $expedition['route_name'] ?? 'Expedición',
            'expedition' => $expedition,
            'paused' => $paused,
            'lessons' => $finished || $paused ? $this->expeditions->lessons($expedition) : [],
            'ready' => (new SkillTree())->ready($this->user()['id']),
            'enabled' => ExpeditionService::enabled(),
        ], 'game');
    }

    public function choose(string $id): never
    {
        $isCase = $this->expeditions->choose($this->user()['id'], (int) $id, Request::postInt('stop', -1), Request::postInt('option', -1));
        $this->redirect("/expeditions/{$id}" . ($isCase ? '/play' : ''));
    }

    public function play(string $id): void
    {
        $case = $this->expeditions->currentCase($this->user()['id'], (int) $id);
        if ($case === null) {
            $this->redirect("/expeditions/{$id}");
        }

        $puter = PuterSettings::forClient();
        $this->view('expeditions/play', [
            'title' => $case['scenario']['title'],
            'expeditionId' => (int) $id,
            'scenario' => $case['scenario'],
            'puter' => $puter,
            'usesPuter' => $puter['enabled'] && $case['scenario']['short'],
            'stop' => $case['stop'],
            'stops' => $case['stops'],
            'seed' => $case['session_id'],
        ], 'game');
    }

    public function swap(string $id): never
    {
        try {
            $this->expeditions->swap($this->user()['id'], (int) $id, Request::postInt('stop', -1), Request::postInt('option', -1));
        } catch (UserMessageException $error) {
            $this->redirectWithFlash("/expeditions/{$id}", 'warning', $error->getMessage());
        }
        $this->redirect("/expeditions/{$id}");
    }

    public function hint(string $id): never
    {
        $this->json(['success' => true, 'hint' => $this->expeditions->hint($this->user()['id'], (int) $id, Request::postInt('step'))]);
    }

    /** Estado de la partida en curso para el reproductor de casos. */
    public function resume(string $id): never
    {
        $userId = $this->user()['id'];
        $case = $this->expeditions->currentCase($userId, (int) $id);
        if ($case === null) {
            $this->json(['success' => false, 'message' => 'Este caso ya terminó. Vuelve al mapa para continuar.'], 410);
        }
        $this->json(['success' => true, ...(new ScenarioPlayService())->currentState($userId, $case['session_id'])]);
    }

    public function finishPause(string $id): never
    {
        $this->expeditions->finishPause($this->user()['id'], (int) $id, Request::postInt('stop', -1));
        $this->redirect("/expeditions/{$id}");
    }

    public function abandon(string $id): never
    {
        $this->expeditions->abandon($this->user()['id'], (int) $id);
        $this->redirect("/expeditions/{$id}");
    }
}
