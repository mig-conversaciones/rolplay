<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\ScenarioPlayService;

/** API de las partidas de escenarios guardados. */
final class PlayerController extends Controller
{
    private readonly ScenarioPlayService $play;

    public function __construct()
    {
        $this->play = new ScenarioPlayService();
    }

    public function start(string $scenarioId): never
    {
        $this->json(['success' => true, ...$this->play->start($this->user()['id'], (int) $scenarioId)]);
    }

    public function state(string $sessionId): never
    {
        $this->json(['success' => true, ...$this->play->currentState($this->user()['id'], (int) $sessionId)]);
    }

    public function decide(string $sessionId): never
    {
        $this->json(['success' => true, ...$this->play->decide(
            $this->user()['id'],
            (int) $sessionId,
            Request::postInt('step'),
            Request::postInt('option', -1),
        )]);
    }

    public function extend(string $sessionId): never
    {
        $generated = json_decode(Request::raw('generated'), true);
        $this->json(['success' => true, ...$this->play->extend($this->user()['id'], (int) $sessionId, is_array($generated) ? $generated : null)]);
    }
}
