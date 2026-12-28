<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\Decision;
use App\Models\GameSession;
use App\Models\Scenario;

/**
 * Partidas de escenarios guardados. El contenido se copia en la sesión al empezar:
 * el navegador solo envía el número de paso y la opción elegida.
 */
final class ScenarioPlayService
{
    /** Pasos mínimos cuando el escenario guardado trae menos de dos decisiones. */
    private const int EXTENDED_STEPS = 3;
    private const array DEFAULT_SKILLS = ['comunicacion', 'liderazgo', 'trabajo_equipo', 'toma_decisiones'];

    public function __construct(
        private readonly Scenario $scenarios = new Scenario(),
        private readonly GameSession $sessions = new GameSession(),
        private readonly Decision $decisions = new Decision(),
        private readonly DynamicScenarioService $templates = new DynamicScenarioService(),
        private readonly SessionCompletionService $completion = new SessionCompletionService(),
        private readonly ExpeditionProgress $expedition = new ExpeditionProgress(),
    ) {}

    /** @return array<string, mixed> */
    public function start(int $userId, int $scenarioId): array
    {
        $scenario = $this->scenarios->findActiveById($scenarioId)
            ?? throw new HttpException(404, 'Este escenario no está disponible.');

        $open = $this->sessions->findResumable($userId, $scenarioId);
        if ($open !== null) {
            return $this->state($open);
        }

        return $this->currentState($userId, $this->createSession($userId, $scenario));
    }

    /** @param array<string, mixed> $scenario */
    public function createSession(int $userId, array $scenario, ?int $expeditionId = null): int
    {
        return $this->sessions->create([
            'user_id' => $userId,
            'scenario_id' => (int) $scenario['id'],
            'expedition_id' => $expeditionId,
            'status' => 'in_progress',
            'context_json' => json_encode($this->buildContext($scenario), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    /**
     * Competencias que practica un escenario.
     *
     * @param array<string, mixed> $scenario
     * @return list<string>
     */
    public static function skills(array $scenario): array
    {
        $skills = [];
        foreach ($scenario['steps'] as $step) {
            foreach (count($step['options']) < 2 ? [] : $step['options'] as $option) {
                $skills += array_flip(array_keys($option['scores']));
            }
        }

        return $skills === [] ? self::DEFAULT_SKILLS : array_map(strval(...), array_keys($skills));
    }

    /** @return array<string, mixed> */
    public function currentState(int $userId, int $sessionId): array
    {
        return $this->state($this->requirePlayable($this->sessions->findByIdForUser($sessionId, $userId)));
    }

    /** @return array<string, mixed> */
    public function decide(int $userId, int $sessionId, int $stepNumber, int $option): array
    {
        $result = Database::transaction(function () use ($userId, $sessionId, $stepNumber, $option): array {
            $session = $this->requirePlayable($this->sessions->lockForUser($sessionId, $userId));
            if ($session['status'] === 'completed') {
                throw new HttpException(409, 'Esta simulación ya terminó.');
            }

            $context = $session['context'];
            $answered = $this->decisions->countBySession($sessionId);
            $step = $context['steps'][$answered] ?? null;
            if ($step === null || $stepNumber !== $answered + 1) {
                throw new HttpException(409, 'Esta decisión ya quedó registrada.');
            }
            if (!isset($step['options'][$option])) {
                throw new HttpException(422, 'Elige una de las opciones disponibles.');
            }

            $chosen = $step['options'][$option];
            $type = ScoreCalculator::feedbackType($step['options'], $option);
            $this->decisions->create([
                'session_id' => $sessionId,
                'stage' => $stepNumber,
                'step_number' => $stepNumber,
                'option_chosen' => $option,
                'scores_impact' => $chosen['scores'],
                'feedback_type' => $type,
            ]);

            $scores = ScoreCalculator::add($session['scores'], $chosen['scores']);
            $expeditionId = $session['expedition_id'] === null ? null : (int) $session['expedition_id'];
            $effect = $expeditionId === null ? ['delta' => null, 'perk' => null] : $this->expedition->decide($userId, $expeditionId, $sessionId, $type);
            $done = $answered + 1;
            $total = $this->totalSteps($context);
            $finished = $done >= $total;
            $this->sessions->saveProgress($sessionId, $scores, $done, $finished ? 100.0 : round($done / $total * 100, 2));

            return [
                'finished' => $finished,
                'expedition_id' => $expeditionId,
                'delta' => $effect['delta'],
                'perk' => $effect['perk'],
                'context' => $context,
                'feedback' => [
                    'type' => $type,
                    'label' => label($type),
                    'text' => $this->feedbackText($chosen, $type),
                    'better' => $type === 'good' ? null : $step['options'][ScoreCalculator::bestOption($step['options'])]['text'],
                ],
            ];
        });

        $unlocked = [];
        if ($result['finished']) {
            $answers = $this->answers($result['context'], $this->decisions->listBySession($sessionId));
            $unlocked = $this->completion->complete($userId, $sessionId, $answers);
            if ($result['expedition_id'] !== null && $this->expedition->closeStop($userId, $result['expedition_id'])) {
                $unlocked = [...$unlocked, ...$this->completion->award($userId)];
            }
        }

        return [
            ...$this->currentState($userId, $sessionId),
            'delta' => $result['delta'],
            'perk' => $result['perk'] === null ? null : SkillTree::name($result['perk']),
            'feedback' => $result['feedback'],
            'achievements' => array_map(static fn(array $a): array => ['name' => $a['name'], 'points' => (int) $a['points']], $unlocked),
        ];
    }

    /**
     * Añade el siguiente paso cuando el escenario guardado es demasiado corto.
     * Del texto generado por la IA solo se aceptan palabras; los puntajes los asigna el servidor.
     *
     * @param array<string, mixed>|null $generated
     * @return array<string, mixed>
     */
    public function extend(int $userId, int $sessionId, ?array $generated): array
    {
        Database::transaction(function () use ($userId, $sessionId, $generated): void {
            $session = $this->requirePlayable($this->sessions->lockForUser($sessionId, $userId));
            $context = $session['context'];
            $existing = count($context['steps']);
            if ($existing > $this->decisions->countBySession($sessionId)) {
                return; // Ya hay un paso pendiente: es un envío repetido.
            }
            if ($session['status'] === 'completed' || $existing >= $this->totalSteps($context)) {
                throw new HttpException(409, 'Esta simulación ya tiene todos sus pasos.');
            }

            $skills = array_map(static fn(string $s): array => ['soft_skill_name' => $s, 'weight' => 1], $context['skills']);
            $context['steps'][] = $this->templates->buildExtraStep($existing + 1, (string) $context['title'], $skills, $generated);
            $this->sessions->saveContext($sessionId, $context);
        });

        return $this->currentState($userId, $sessionId);
    }

    /**
     * Recorrido de decisiones para la página de resultados.
     *
     * @param array<string, mixed> $session
     * @param list<array<string, mixed>> $decisions
     * @return array{trail: list<array<string, mixed>>, skills: array<string, float>, closing: string}
     */
    public function review(array $session, array $decisions): array
    {
        $context = $session['context'];
        if ($context === []) {
            // Partidas anteriores: se guardó el índice sobre los pasos originales del escenario.
            $scenario = $this->scenarios->findById((int) ($session['scenario_id'] ?? 0));
            $context = ['steps' => $scenario['steps'] ?? [], 'closing' => ''];
        }

        return [
            'trail' => $this->trail($context['steps'], $decisions, $this->feedbackText(...)),
            'skills' => ScoreCalculator::percentBySkill($this->answers($context, $decisions)),
            'closing' => (string) ($context['closing'] ?? ''),
        ];
    }

    /**
     * @param list<array<string, mixed>> $steps
     * @param list<array<string, mixed>> $decisions
     * @param callable(array<string, mixed>, string): string $feedback
     * @return list<array<string, mixed>>
     */
    public function trail(array $steps, array $decisions, callable $feedback): array
    {
        $trail = [];
        foreach ($decisions as $decision) {
            $number = (int) $decision['step_number'];
            $step = $steps[$number - 1] ?? null;
            $options = $step['options'] ?? [];
            $chosen = $options[(int) $decision['option_chosen']] ?? null;
            $type = $chosen === null ? (string) ($decision['feedback_type'] ?? 'neutral') : ScoreCalculator::feedbackType($options, (int) $decision['option_chosen']);
            $trail[] = [
                'number' => $number,
                'text' => (string) ($step['text'] ?? 'Situación no disponible'),
                'choice' => (string) ($chosen['text'] ?? 'Opción ' . ((int) $decision['option_chosen'] + 1)),
                'type' => $type,
                'feedback' => $chosen === null ? '' : $feedback($chosen, $type),
                'better' => $chosen === null || $type === 'good' ? null : $options[ScoreCalculator::bestOption($options)]['text'],
            ];
        }

        return $trail;
    }

    /**
     * @param array<string, mixed> $context
     * @param list<array<string, mixed>> $decisions
     * @return list<array{options: list<array<string, mixed>>, chosen: int}>
     */
    private function answers(array $context, array $decisions): array
    {
        $answers = [];
        foreach ($decisions as $decision) {
            $options = $context['steps'][(int) $decision['step_number'] - 1]['options'] ?? [];
            if ($options !== []) {
                $answers[] = ['options' => $options, 'chosen' => (int) $decision['option_chosen']];
            }
        }

        return $answers;
    }

    /**
     * @param array<string, mixed> $scenario
     * @return array<string, mixed>
     */
    private function buildContext(array $scenario): array
    {
        $steps = [];
        $closing = '';
        foreach ($scenario['steps'] as $step) {
            if (count($step['options']) < 2) {
                $closing = $step['feedbackText'] !== '' ? $step['feedbackText'] : $step['text'];
                continue;
            }
            $options = $step['options'];
            shuffle($options);
            $steps[] = [
                'text' => $step['text'],
                'options' => array_map(static fn(array $o): array => [
                    'text' => $o['text'], 'scores' => $o['scores'], 'feedbackText' => $o['feedbackText'],
                ], $options),
            ];
        }

        return [
            'title' => $scenario['title'],
            'skills' => self::skills($scenario),
            'steps' => $steps,
            'closing' => $closing,
            'extended' => count($steps) < 2,
        ];
    }

    /** @param array<string, mixed> $context */
    private function totalSteps(array $context): int
    {
        return $context['extended'] ? self::EXTENDED_STEPS : count($context['steps']);
    }

    /**
     * @param array<string, mixed>|null $session
     * @return array<string, mixed>
     */
    private function requirePlayable(?array $session): array
    {
        if ($session === null || (bool) $session['is_dynamic'] || $session['context'] === []) {
            throw new HttpException(404, 'No encontramos esta simulación.');
        }

        return $session;
    }

    /**
     * Vista pública: sin puntajes de las opciones ni pistas sobre cuál es mejor.
     *
     * @param array<string, mixed> $session
     * @return array<string, mixed>
     */
    private function state(array $session): array
    {
        $context = $session['context'];
        $answered = $this->decisions->countBySession((int) $session['id']);
        $total = $this->totalSteps($context);
        $step = $context['steps'][$answered] ?? null;
        $completed = $session['status'] === 'completed';

        return [
            'session_id' => (int) $session['id'],
            'answered' => $answered,
            'total' => $total,
            'completed' => $completed,
            ...($session['expedition_id'] === null
                ? ['confidence' => null, 'hint' => null]
                : $this->expedition->status((int) $session['user_id'], (int) $session['expedition_id'], $answered + 1)),
            'needs_step' => !$completed && $step === null,
            'step' => $completed || $step === null ? null : [
                'number' => $answered + 1,
                'text' => $step['text'],
                'options' => array_column($step['options'], 'text'),
            ],
            'history' => array_map(
                static fn(array $d): array => [
                    'text' => $context['steps'][(int) $d['step_number'] - 1]['text'] ?? '',
                    'choice' => $context['steps'][(int) $d['step_number'] - 1]['options'][(int) $d['option_chosen']]['text'] ?? '',
                ],
                $this->decisions->listBySession((int) $session['id']),
            ),
        ];
    }

    /** @param array<string, mixed> $option */
    private function feedbackText(array $option, string $type): string
    {
        $text = trim((string) ($option['feedbackText'] ?? ''));

        return $text !== '' ? $text : match ($type) {
            'good' => 'Esta decisión atiende la situación de fondo y cuida a las personas involucradas.',
            'bad' => 'Esta decisión deja el problema abierto y puede aumentar la tensión o el riesgo.',
            default => 'Esta decisión ayuda, pero deja algún aspecto importante sin resolver.',
        };
    }
}
