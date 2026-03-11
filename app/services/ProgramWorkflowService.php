<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Notification;
use App\Models\Program;
use App\Models\ProgramSoftSkill;
use App\Models\Scenario;

final class ProgramWorkflowService
{
    public function __construct(
        private readonly Program $programModel = new Program(),
        private readonly ProgramSoftSkill $softSkillModel = new ProgramSoftSkill(),
        private readonly Scenario $scenarioModel = new Scenario(),
        private readonly ProgramAnalysisService $analysisService = new ProgramAnalysisService(),
    ) {
    }

    public function listManageablePrograms(array $user): array
    {
        return $this->programModel->listAll();
    }

    public function findAccessibleProgram(array $user, int $programId): ?array
    {
        if (!in_array($user['role'] ?? '', ['admin', 'instructor'], true)) {
            return null;
        }

        return $this->programModel->findById($programId);
    }

    public function findManageableProgram(array $user, int $programId): ?array
    {
        if (($user['role'] ?? '') === 'admin') {
            return $this->programModel->findById($programId);
        }

        return $this->programModel->findByIdForInstructor($programId, (int) $user['id']);
    }

    public function findDuplicateByCodigoPrograma(string $codigoPrograma): ?array
    {
        return $this->programModel->findByCodigoPrograma($codigoPrograma);
    }

    public function findDuplicateByTitle(string $title): ?array
    {
        return $this->programModel->findByTitle($title);
    }

    public function createProgram(
        array $user,
        string $title,
        string $codigoPrograma,
        string $competencias,
        string $perfilEgreso,
        ?array $analysisData,
        ?string $pdfPath,
        ?string $pdfOriginalName
    ): int {
        $analysisPayload = $analysisData ? json_encode($analysisData, JSON_UNESCAPED_UNICODE) : null;
        $status = $analysisData ? 'completed' : 'pending';

        $programId = $this->programModel->create([
            'instructor_id' => (int) $user['id'],
            'title' => $title,
            'codigo_programa' => $codigoPrograma,
            'competencias_text' => $competencias,
            'perfil_egreso_text' => $perfilEgreso,
            'analysis_json' => $analysisPayload,
            'status' => $status,
            'pdf_path' => $pdfPath,
            'pdf_original_name' => $pdfOriginalName,
        ]);

        if ($analysisData !== null) {
            $this->persistAnalysisArtifacts($programId, $analysisData);
        }

        return $programId;
    }

    public function analyzeProgram(int $programId, array $program): array
    {
        $this->programModel->updateStatus($programId, 'analyzing');
        $this->programModel->updateAnalysisAsyncFields($programId, 'PROCESANDO');

        $analysis = $this->analysisService->analyzeInputsAndIdentifySoftSkills(
            (string) $program['title'],
            (string) ($program['codigo_programa'] ?? ''),
            (string) ($program['competencias_text'] ?? ''),
            (string) ($program['perfil_egreso_text'] ?? '')
        );

        $skillsCount = $this->persistAnalysisArtifacts($programId, $analysis);

        if (empty($analysis['soft_skills']) || !is_array($analysis['soft_skills'])) {
            return [
                'type' => 'warning',
                'message' => 'Analisis completado pero no se pudieron identificar soft skills especificas.',
            ];
        }

        if (!empty($analysis['_meta']['stub'])) {
            $stubReason = $analysis['_meta']['reason'] ?? 'Revisa la configuracion del analisis o los datos del programa';
            return [
                'type' => 'warning',
                'message' => "Analisis parcial: {$stubReason}",
            ];
        }

        return [
            'type' => 'success',
            'message' => "Analisis completado. Se identificaron {$skillsCount} soft skills para el sector: " . ucfirst((string) ($analysis['sector'] ?? 'general')),
        ];
    }

    public function analyzeProgramAsync(int $programId, array $program, int $userId): void
    {
        try {
            $this->analyzeProgram($programId, $program);

            $notification = new Notification();
            $notification->create(
                $userId,
                'system',
                'Analisis de programa completado',
                'El analisis del programa "' . (string) ($program['title'] ?? '') . '" ya finalizo.',
                '/instructor/programs/' . $programId
            );
        } catch (\Throwable $e) {
            $this->programModel->updateStatus($programId, 'error');
            $this->programModel->updateAnalysisAsyncFields($programId, 'ERROR');
            error_log('Program analysis async error: ' . $e->getMessage());

            $notification = new Notification();
            $notification->create(
                $userId,
                'system',
                'Error en analisis de programa',
                'El analisis del programa "' . (string) ($program['title'] ?? '') . '" termino con error.',
                '/instructor/programs/' . $programId
            );
        }
    }

    public function listLearnerPrograms(): array
    {
        $programs = $this->programModel->listCompletedForLearners();
        foreach ($programs as &$program) {
            $skills = $this->softSkillModel->getByProgramId((int) $program['id']);
            $program['sample_skills'] = array_column(array_slice($skills, 0, 3), 'soft_skill_name');
        }
        unset($program);

        return $programs;
    }

    public function deleteProgram(int $programId): void
    {
        $program = $this->programModel->findById($programId);
        if ($program && !empty($program['pdf_path'])) {
            $resolvedPath = $this->resolveStoredPdfPath((string) $program['pdf_path']);
            if ($resolvedPath !== null && is_file($resolvedPath)) {
                @unlink($resolvedPath);
            }
        }

        $this->softSkillModel->deleteByProgramId($programId);
        $this->scenarioModel->deleteByProgramId($programId);
        $this->programModel->delete($programId);
    }

    public function saveGeneratedScenario(int $programId, array $payload): int
    {
        return $this->scenarioModel->createFromAI($programId, $payload);
    }

    public function loadProgramShowData(int $programId): array
    {
        return [
            'scenarios' => $this->scenarioModel->listByProgram($programId),
            'softSkills' => $this->softSkillModel->getByProgramId($programId),
        ];
    }

    public function validateAndStorePdfUpload(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new \RuntimeException('El PDF es requerido.');
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('No se pudo cargar el PDF.');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        $originalName = (string) ($file['name'] ?? '');
        $size = (int) ($file['size'] ?? 0);

        if ($size <= 0) {
            throw new \RuntimeException('El PDF esta vacio.');
        }

        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'pdf') {
            throw new \RuntimeException('El archivo debe ser un PDF.');
        }

        if (!$this->isValidPdfUpload($tmpName)) {
            throw new \RuntimeException('El archivo no parece ser un PDF valido.');
        }

        $uploadDir = dirname(__DIR__, 2) . '/storage/uploads/programs';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $uniqueName = 'program_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.pdf';
        $destination = $uploadDir . '/' . $uniqueName;

        if (!move_uploaded_file($tmpName, $destination)) {
            throw new \RuntimeException('No se pudo guardar el PDF en el servidor.');
        }

        return [
            'path' => 'storage/uploads/programs/' . $uniqueName,
            'original_name' => $originalName,
        ];
    }

    public function resolveStoredPdfPath(string $storedPath): ?string
    {
        $normalized = ltrim(str_replace('\\', '/', $storedPath), '/');
        if ($normalized === '') {
            return null;
        }

        $root = dirname(__DIR__, 2);
        $candidates = [
            $root . '/' . $normalized,
            $root . '/public/' . $normalized,
            $root . '/storage/uploads/programs/' . basename($normalized),
            $root . '/public/uploads/programs/' . basename($normalized),
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function persistAnalysisArtifacts(int $programId, array $analysisData): int
    {
        $softSkills = $analysisData['soft_skills'] ?? null;
        $softSkillsGenerated = false;

        if (empty($softSkills) || !is_array($softSkills)) {
            $sectorService = new SectorAnalysisService();
            $softSkillsData = $sectorService->identifySoftSkills($analysisData);
            $analysisData['sector'] = $softSkillsData['sector'];
            $analysisData['soft_skills'] = $softSkillsData['soft_skills'];
            $softSkillsGenerated = !empty($analysisData['soft_skills']);
            $analysisData['soft_skills_generated'] = $softSkillsGenerated;
        } else {
            $analysisData['soft_skills_generated'] = true;
            $softSkillsGenerated = true;
        }

        $this->programModel->updateAnalysis($programId, $analysisData, 'completed');
        $this->programModel->updateAnalysisAsyncFields($programId, 'COMPLETADO', $analysisData);

        if (!empty($analysisData['sector'])) {
            $this->programModel->updateSoftSkillsInfo(
                $programId,
                (string) $analysisData['sector'],
                $softSkillsGenerated
            );
        }

        if (!empty($analysisData['soft_skills']) && is_array($analysisData['soft_skills'])) {
            return $this->softSkillModel->saveSoftSkills($programId, $analysisData['soft_skills']);
        }

        return 0;
    }

    private function isValidPdfUpload(string $tmpName): bool
    {
        if ($tmpName === '' || !is_file($tmpName) || !is_readable($tmpName)) {
            return false;
        }

        if (class_exists(\finfo::class)) {
            try {
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($tmpName);
                if (in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
                    return true;
                }
            } catch (\Throwable $e) {
                error_log('No se pudo validar MIME con finfo: ' . $e->getMessage());
            }
        }

        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($tmpName);
            if (in_array($mime, ['application/pdf', 'application/x-pdf'], true)) {
                return true;
            }
        }

        $handle = @fopen($tmpName, 'rb');
        if ($handle === false) {
            return false;
        }

        $header = fread($handle, 1024);
        fclose($handle);

        return is_string($header) && str_contains($header, '%PDF-');
    }
}
