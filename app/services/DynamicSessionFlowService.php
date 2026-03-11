<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Achievement;
use App\Models\Decision;
use App\Models\GameSession;
use App\Models\Program;
use App\Models\ProgramSoftSkill;

final class DynamicSessionFlowService
{
    public function __construct(
        private readonly Program $programModel = new Program(),
        private readonly ProgramSoftSkill $softSkillModel = new ProgramSoftSkill(),
        private readonly GameSession $sessionModel = new GameSession(),
        private readonly Decision $decisionModel = new Decision(),
        private readonly DynamicScenarioService $dynamicScenarioService = new DynamicScenarioService(),
    ) {
    }

    public function startSession(int $userId, int $programId): int
    {
        $program = $this->programModel->findById($programId);
        if (!$program) {
            throw new \RuntimeException('Programa no encontrado');
        }

        $softSkills = $this->softSkillModel->getByProgramId($programId);
        if ($softSkills === []) {
            throw new \RuntimeException('Este programa aun no tiene soft skills identificadas. Contacta al instructor.');
        }

        $stage1 = $this->dynamicScenarioService->generateStage1($program, $softSkills);

        return $this->sessionModel->create([
            'user_id' => $userId,
            'scenario_id' => null,
            'program_id' => $programId,
            'is_dynamic' => true,
            'current_stage' => 1,
            'stage1_json' => json_encode($stage1),
            'stage2_json' => null,
            'stage3_json' => null,
            'status' => 'in_progress',
            'scores_json' => json_encode([]),
        ]);
    }

    public function loadPlayData(int $userId, int $sessionId): ?array
    {
        $session = $this->sessionModel->findByIdForUser($sessionId, $userId);
        if (!$session || !($session['is_dynamic'] ?? false)) {
            return null;
        }

        $currentStage = (int) ($session['current_stage'] ?? 1);
        $stageContent = match ($currentStage) {
            1 => json_decode((string) $session['stage1_json'], true),
            2 => json_decode((string) $session['stage2_json'], true),
            3 => json_decode((string) $session['stage3_json'], true),
            default => null,
        };

        if (!is_array($stageContent)) {
            return null;
        }

        $programId = (int) ($session['program_id'] ?? 0);

        return [
            'session' => $session,
            'currentStage' => $currentStage,
            'stageContent' => $stageContent,
            'previousDecisions' => $this->decisionModel->listBySession($sessionId),
            'program' => $this->programModel->findById($programId) ?? [],
            'softSkills' => array_slice($this->softSkillModel->getByProgramId($programId), 0, 5),
        ];
    }

    public function submitDecision(int $userId, int $sessionId, int $chosenOption, ?array $generatedStagePayload): array
    {
        $session = $this->sessionModel->findByIdForUser($sessionId, $userId);
        if (!$session || !($session['is_dynamic'] ?? false)) {
            throw new \RuntimeException('Sesion no encontrada');
        }

        $currentStage = (int) ($session['current_stage'] ?? 1);
        $stageContent = json_decode((string) $session["stage{$currentStage}_json"], true);
        $chosenOptionData = $stageContent['options'][$chosenOption] ?? null;
        if (!is_array($chosenOptionData)) {
            throw new \RuntimeException('Opcion no encontrada en el contenido');
        }

        $scores = $chosenOptionData['scores'] ?? [];

        $this->decisionModel->create([
            'session_id' => $sessionId,
            'stage' => $currentStage,
            'step_number' => $currentStage,
            'option_chosen' => $chosenOption,
            'scores_impact' => json_encode($scores),
            'feedback_type' => 'neutral',
        ]);

        $currentScores = json_decode((string) ($session['scores_json'] ?? '{}'), true) ?? [];
        foreach ($scores as $skillName => $points) {
            $currentScores[$skillName] = ($currentScores[$skillName] ?? 0) + $points;
        }
        $this->sessionModel->updateScores($sessionId, $currentScores);

        if ($currentStage < 3) {
            return $this->advanceToNextStage($session, $currentStage, $chosenOption, $generatedStagePayload, $currentScores);
        }

        return $this->completeSession($userId, $sessionId, $session, $currentScores);
    }

    public function loadResultsData(int $userId, int $sessionId): ?array
    {
        $session = $this->sessionModel->findByIdForUser($sessionId, $userId);
        if (!$session || $session['status'] !== 'completed') {
            return null;
        }

        $stage3Content = json_decode((string) $session['stage3_json'], true);

        $query = "
            SELECT a.*, ua.unlocked_at
            FROM achievements a
            INNER JOIN user_achievements ua ON a.id = ua.achievement_id
            WHERE ua.user_id = :user_id
              AND ua.unlocked_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
            ORDER BY ua.unlocked_at DESC
        ";

        return [
            'session' => $session,
            'decisions' => $this->decisionModel->listBySession($sessionId),
            'softSkills' => array_slice($this->softSkillModel->getByProgramId((int) $session['program_id']), 0, 5),
            'finalScores' => json_decode((string) ($session['scores_json'] ?? '{}'), true) ?? [],
            'overallFeedback' => $stage3Content['overall_feedback'] ?? '',
            'recentAchievements' => Database::fetchAll($query, ['user_id' => $userId]),
        ];
    }

    private function advanceToNextStage(
        array $session,
        int $currentStage,
        int $chosenOption,
        ?array $generatedStagePayload,
        array $currentScores
    ): array {
        $program = $this->programModel->findById((int) $session['program_id']);
        $softSkills = array_slice($this->softSkillModel->getByProgramId((int) $session['program_id']), 0, 5);
        $sessionId = (int) $session['id'];

        if ($currentStage === 1) {
            $stage1Content = json_decode((string) $session['stage1_json'], true);
            $stage2 = $this->dynamicScenarioService->normalizeGeneratedStagePayload($generatedStagePayload, 2, $softSkills);
            $stageSource = $stage2 !== null ? 'puter' : 'backend';
            if ($stage2 === null) {
                $stage2 = $this->dynamicScenarioService->generateStage2($stage1Content, $chosenOption, $softSkills, $program ?? []);
            }

            $this->sessionModel->saveStage($sessionId, 2, $stage2);
            $this->sessionModel->updateStage($sessionId, 2);
            $this->logDynamicStageSource($sessionId, 2, $stageSource);

            return [
                'success' => true,
                'next_stage' => 2,
                'stage_source' => $stageSource,
                'message' => 'Avanzando a Etapa 2...',
            ];
        }

        $stage1Content = json_decode((string) $session['stage1_json'], true);
        $stage2Content = json_decode((string) $session['stage2_json'], true);
        $decisionStage1 = $this->decisionModel->getChoiceByStage($sessionId, 1);

        $stage3 = $this->dynamicScenarioService->normalizeGeneratedStagePayload($generatedStagePayload, 3, $softSkills);
        $stageSource = $stage3 !== null ? 'puter' : 'backend';
        if ($stage3 === null) {
            $stage3 = $this->dynamicScenarioService->generateStage3(
                $stage1Content,
                $stage2Content,
                $decisionStage1,
                $chosenOption,
                $softSkills,
                $currentScores,
                $program ?? []
            );
        }

        $this->sessionModel->saveStage($sessionId, 3, $stage3);
        $this->sessionModel->updateStage($sessionId, 3);
        $this->logDynamicStageSource($sessionId, 3, $stageSource);

        return [
            'success' => true,
            'next_stage' => 3,
            'stage_source' => $stageSource,
            'message' => 'Avanzando a Etapa Final...',
        ];
    }

    private function completeSession(int $userId, int $sessionId, array $session, array $currentScores): array
    {
        $program = $this->programModel->findById((int) $session['program_id']) ?? [];
        $softSkills = array_slice($this->softSkillModel->getByProgramId((int) $session['program_id']), 0, 5);

        $stage3Content = json_decode((string) $session['stage3_json'], true);
        if (!is_array($stage3Content)) {
            $stage3Content = [];
        }
        if (empty($stage3Content['overall_feedback'])) {
            $stage3Content['overall_feedback'] = $this->dynamicScenarioService->buildOverallFeedback($program, $softSkills, $currentScores);
        }

        $this->sessionModel->saveStage($sessionId, 3, $stage3Content);
        $this->sessionModel->complete($sessionId);

        $achievementModel = new Achievement();
        $newUnlocks = $achievementModel->checkAndUnlockAchievements($userId);

        return [
            'success' => true,
            'completed' => true,
            'message' => 'Escenario completado',
            'achievements_unlocked' => count($newUnlocks),
            'new_achievements' => $newUnlocks,
        ];
    }

    private function logDynamicStageSource(int $sessionId, int $stage, string $source): void
    {
        error_log(json_encode([
            'event' => 'dynamic_stage_generated',
            'session_id' => $sessionId,
            'stage' => $stage,
            'source' => $source,
        ], JSON_UNESCAPED_UNICODE));
    }
}
