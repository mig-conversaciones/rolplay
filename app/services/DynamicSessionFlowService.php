<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\UserMessageException;
use App\Models\Decision;
use App\Models\GameSession;
use App\Models\Program;
use App\Models\ProgramSoftSkill;

/** Simulaciones de tres etapas creadas a partir de un programa de formación. */
final class DynamicSessionFlowService
{
    private const int LAST_STAGE = 3;

    public function __construct(
        private readonly Program $programs = new Program(),
        private readonly ProgramSoftSkill $softSkills = new ProgramSoftSkill(),
        private readonly GameSession $sessions = new GameSession(),
        private readonly Decision $decisions = new Decision(),
        private readonly DynamicScenarioService $scenarios = new DynamicScenarioService(),
        private readonly ScenarioPlayService $play = new ScenarioPlayService(),
        private readonly SessionCompletionService $completion = new SessionCompletionService(),
    ) {}

    public function startSession(int $userId, int $programId): int
    {
        $program = $this->programs->findById($programId) ?? throw new HttpException(404, 'No encontramos este programa.');
        $skills = $this->softSkills->getByProgramId($programId);
        if ($skills === []) {
            throw new UserMessageException('Este programa aún no tiene habilidades identificadas. Avísale a tu instructor.');
        }

        $stage = DynamicScenarioService::shuffleOptions($this->scenarios->generateStage1($program, $skills));

        return $this->sessions->create([
            'user_id' => $userId,
            'program_id' => $programId,
            'is_dynamic' => true,
            'current_stage' => 1,
            'stage1_json' => json_encode($stage, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
    }

    /** @return array<string, mixed>|null */
    public function loadPlayData(int $userId, int $sessionId): ?array
    {
        $session = $this->sessions->findByIdForUser($sessionId, $userId);
        if ($session === null || !(bool) $session['is_dynamic']) {
            return null;
        }

        $stage = (int) $session['current_stage'];
        $content = $this->stage($session, $stage);
        if ($content === []) {
            return null;
        }

        $programId = (int) $session['program_id'];
        $history = [];
        foreach ($this->decisions->listBySession($sessionId) as $decision) {
            $past = $this->stage($session, (int) $decision['stage']);
            $history[] = [
                'stage' => (int) $decision['stage'],
                'text' => self::situation($past),
                'choice' => (string) ($past['options'][(int) $decision['option_chosen']]['text'] ?? ''),
            ];
        }

        return [
            'session' => $session,
            'currentStage' => $stage,
            'stageContent' => $content,
            'history' => $history,
            'program' => $this->programs->findById($programId) ?? [],
            'softSkills' => array_slice($this->softSkills->getByProgramId($programId), 0, 5),
        ];
    }

    /**
     * @param array<string, mixed>|null $generated Textos de la siguiente etapa creados en el navegador
     * @return array<string, mixed>
     */
    public function submitDecision(int $userId, int $sessionId, int $stage, int $option, ?array $generated): array
    {
        $result = Database::transaction(function () use ($userId, $sessionId, $stage, $option, $generated): array {
            $session = $this->sessions->lockForUser($sessionId, $userId);
            if ($session === null || !(bool) $session['is_dynamic']) {
                throw new HttpException(404, 'No encontramos esta simulación.');
            }
            if ($session['status'] === 'completed' || $stage !== (int) $session['current_stage']) {
                throw new HttpException(409, 'Esta decisión ya quedó registrada.');
            }

            $options = $this->stage($session, $stage)['options'] ?? [];
            $chosen = $options[$option] ?? throw new HttpException(422, 'Elige una de las opciones disponibles.');
            $type = ScoreCalculator::feedbackType($options, $option);
            $this->decisions->create([
                'session_id' => $sessionId,
                'stage' => $stage,
                'step_number' => $stage,
                'option_chosen' => $option,
                'scores_impact' => $chosen['scores'],
                'feedback_type' => $type,
            ]);

            $scores = ScoreCalculator::add($session['scores'], $chosen['scores']);
            $this->sessions->saveProgress($sessionId, $scores, $stage, round($stage / self::LAST_STAGE * 100, 2));

            $programId = (int) $session['program_id'];
            $program = $this->programs->findById($programId) ?? [];
            $skills = array_slice($this->softSkills->getByProgramId($programId), 0, 5);
            $source = null;
            if ($stage < self::LAST_STAGE) {
                $source = $this->saveNextStage($session, $stage, $option, $generated, $scores, $program, $skills);
            } else {
                $final = $this->stage($session, self::LAST_STAGE);
                // El resumen final siempre se calcula con el puntaje real, no con texto enviado por el navegador.
                $final['overall_feedback'] = $this->scenarios->buildOverallFeedback($program, $skills, $scores);
                $this->sessions->saveStage($sessionId, self::LAST_STAGE, $final);
            }

            return [
                'source' => $source,
                'feedback' => [
                    'type' => $type,
                    'label' => label($type),
                    'text' => self::feedbackText($chosen, $type),
                    'better' => $type === 'good' ? null : $options[ScoreCalculator::bestOption($options)]['text'],
                ],
            ];
        });

        $completed = $stage === self::LAST_STAGE;
        $unlocked = $completed ? $this->completion->complete($userId, $sessionId, $this->answers($userId, $sessionId)) : [];

        return [
            'success' => true,
            'completed' => $completed,
            'next_stage' => $completed ? null : $stage + 1,
            'stage_source' => $result['source'],
            'feedback' => $result['feedback'],
            'achievements' => array_map(static fn(array $a): array => ['name' => $a['name'], 'points' => (int) $a['points']], $unlocked),
        ];
    }

    /**
     * @param array<string, mixed> $session
     * @param list<array<string, mixed>> $decisions
     * @return array{trail: list<array<string, mixed>>, skills: array<string, float>, closing: string}
     */
    public function review(array $session, array $decisions): array
    {
        $steps = array_map(fn(int $n): array => [
            'text' => self::situation($this->stage($session, $n)),
            'options' => $this->stage($session, $n)['options'] ?? [],
        ], [1, 2, 3]);

        return [
            'trail' => $this->play->trail($steps, $decisions, self::feedbackText(...)),
            'skills' => ScoreCalculator::percentBySkill($this->answers((int) $session['user_id'], (int) $session['id'])),
            'closing' => (string) ($this->stage($session, self::LAST_STAGE)['overall_feedback'] ?? ''),
        ];
    }

    /**
     * @param array<string, mixed> $session
     * @param array<string, mixed>|null $generated
     * @param array<string, int> $scores
     * @param array<string, mixed> $program
     * @param list<array<string, mixed>> $skills
     */
    private function saveNextStage(array $session, int $stage, int $option, ?array $generated, array $scores, array $program, array $skills): string
    {
        $next = $stage + 1;
        $content = $this->scenarios->normalizeGeneratedStagePayload($generated, $next, $skills);
        $source = $content === null ? 'plantilla' : 'puter';
        $first = $this->stage($session, 1);

        $content ??= $next === 2
            ? $this->scenarios->generateStage2($first, $option, $skills, $program)
            : $this->scenarios->generateStage3($first, $this->stage($session, 2), $this->choice((int) $session['id'], 1), $option, $skills, $scores, $program);

        $this->sessions->saveStage((int) $session['id'], $next, DynamicScenarioService::shuffleOptions($content));

        return $source;
    }

    private function choice(int $sessionId, int $stage): int
    {
        return (int) (array_column($this->decisions->listBySession($sessionId), 'option_chosen', 'stage')[$stage] ?? 0);
    }

    /** @return list<array{options: list<array<string, mixed>>, chosen: int}> */
    private function answers(int $userId, int $sessionId): array
    {
        $session = $this->sessions->findByIdForUser($sessionId, $userId) ?? [];
        $answers = [];
        foreach ($this->decisions->listBySession($sessionId) as $decision) {
            $options = $this->stage($session, (int) $decision['stage'])['options'] ?? [];
            if ($options !== []) {
                $answers[] = ['options' => $options, 'chosen' => (int) $decision['option_chosen']];
            }
        }

        return $answers;
    }

    /**
     * @param array<string, mixed> $session
     * @return array<string, mixed>
     */
    private function stage(array $session, int $stage): array
    {
        $content = json_decode((string) ($session["stage{$stage}_json"] ?? ''), true);

        return is_array($content) ? $content : [];
    }

    /** @param array<string, mixed> $stage */
    private static function situation(array $stage): string
    {
        return (string) ($stage['situation'] ?? $stage['new_situation'] ?? $stage['final_situation'] ?? '');
    }

    /** @param array<string, mixed> $option */
    private static function feedbackText(array $option, string $type): string
    {
        $text = trim((string) ($option['feedbackText'] ?? ''));

        return $text !== '' ? $text : (DynamicScenarioService::strategyFeedback((string) ($option['strategy'] ?? '')) ?: label($type));
    }
}
