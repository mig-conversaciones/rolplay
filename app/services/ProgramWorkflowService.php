<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\UserMessageException;
use App\Models\Program;
use App\Models\ProgramSoftSkill;
use App\Models\Scenario;

final class ProgramWorkflowService
{
    private const string UPLOAD_DIR = 'storage/uploads/programs';
    private const int MAX_PDF_BYTES = 20 * 1024 * 1024;

    public function __construct(
        private readonly Program $programs = new Program(),
        private readonly ProgramSoftSkill $softSkills = new ProgramSoftSkill(),
        private readonly Scenario $scenarios = new Scenario(),
        private readonly SectorAnalysisService $sector = new SectorAnalysisService(),
    ) {}

    /** @return list<array<string, mixed>> */
    public function listPrograms(): array
    {
        return $this->programs->listAll();
    }

    /** @return array<string, mixed>|null */
    public function findProgram(int $id): ?array
    {
        return $this->programs->findById($id);
    }

    /**
     * @param array{id: int, role: string} $user
     * @param array<string, mixed> $program
     */
    public function canManage(array $user, array $program): bool
    {
        return $user['role'] === 'admin' || (int) $program['instructor_id'] === $user['id'];
    }

    /** @return array{type: string, program: array<string, mixed>}|null */
    public function findDuplicate(string $code, string $title): ?array
    {
        $program = $this->programs->findByCode($code);
        if ($program !== null) {
            return ['type' => 'code', 'program' => $program];
        }
        $program = $this->programs->findByTitle($title);

        return $program === null ? null : ['type' => 'title', 'program' => $program];
    }

    /**
     * @param array{title: string, codigo_programa: string, competencias: string, perfil_egreso: string} $data
     * @param array<string, mixed>|null $analysis
     */
    public function createProgram(int $instructorId, array $data, ?array $analysis, ?string $pdfPath, ?string $pdfName): int
    {
        return Database::transaction(function () use ($instructorId, $data, $analysis, $pdfPath, $pdfName): int {
            $id = $this->programs->create([
                ...$data,
                'codigo_programa' => $data['codigo_programa'] !== '' ? $data['codigo_programa'] : null,
                'instructor_id' => $instructorId,
                'pdf_path' => $pdfPath,
                'pdf_original_name' => $pdfName,
            ]);
            if ($analysis !== null) {
                $this->storeAnalysis($id, $analysis);
            }

            return $id;
        });
    }

    /**
     * Análisis sin IA a partir de las competencias y el perfil escritos en el programa.
     *
     * @param array<string, mixed> $program
     * @return array{type: string, message: string}
     */
    public function analyzeProgram(array $program): array
    {
        $competencies = self::lines((string) $program['competencias_text']);
        $profile = trim((string) $program['perfil_egreso_text']);
        if ($competencies === [] || $profile === '') {
            return ['type' => 'error', 'message' => 'Faltan las competencias o el perfil de egreso del programa.'];
        }

        // Se conserva lo que ya hubiera identificado la IA y se completa lo que falte.
        $analysis = $this->cleanAnalysis([
            ...$program['analysis'],
            'nombre' => $program['title'],
            'codigo_programa' => (string) $program['codigo_programa'],
            'competencias' => $competencies,
            'perfil_egresado' => $profile,
        ]);
        $count = Database::transaction(fn(): int => $this->storeAnalysis((int) $program['id'], $analysis));

        return ['type' => 'success', 'message' => "Análisis listo: {$count} habilidades identificadas."];
    }

    /**
     * Limpia un análisis enviado por el navegador: solo se guardan los campos conocidos.
     *
     * @param array<string, mixed> $raw
     * @return array{nombre: string, codigo_programa: string, nivel: string, perfil_egresado: string, competencias: list<string>, resultados_aprendizaje: list<string>, contextos_laborales: list<string>, sector: string, soft_skills: list<array{nombre: string, peso: float, criterios: list<string>, descripcion: string}>}
     */
    public function cleanAnalysis(array $raw): array
    {
        $skills = [];
        foreach (is_array($raw['soft_skills'] ?? null) ? $raw['soft_skills'] : [] as $skill) {
            $name = is_array($skill) ? self::text($skill['nombre'] ?? $skill['name'] ?? '', 100) : '';
            if ($name === '' || count($skills) === 10) {
                continue;
            }
            $weight = $skill['peso'] ?? $skill['weight'] ?? 20;
            $skills[] = [
                'nombre' => $name,
                'peso' => is_numeric($weight) ? max(1.0, min(100.0, (float) $weight)) : 20.0,
                'criterios' => self::list($skill['criterios'] ?? $skill['criteria'] ?? []),
                'descripcion' => self::text($skill['descripcion'] ?? $skill['description'] ?? '', 1000),
            ];
        }
        $defaults = $skills === [] ? $this->sector->defaults() : null;

        return [
            'nombre' => self::text($raw['nombre'] ?? '', 255),
            'codigo_programa' => self::text($raw['codigo_programa'] ?? '', 50),
            'nivel' => self::text($raw['nivel'] ?? '', 100),
            'perfil_egresado' => self::text($raw['perfil_egresado'] ?? '', 20000),
            'competencias' => self::list($raw['competencias'] ?? []),
            'resultados_aprendizaje' => self::list($raw['resultados_aprendizaje'] ?? []),
            'contextos_laborales' => self::list($raw['contextos_laborales'] ?? []),
            'sector' => mb_strtolower(self::text($raw['sector'] ?? '', 100)) ?: ($defaults['sector'] ?? 'general'),
            'soft_skills' => $defaults['soft_skills'] ?? $skills,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function listLearnerPrograms(): array
    {
        return array_map(fn(array $program): array => [
            ...$program,
            'sample_skills' => array_column(array_slice($this->softSkills->getByProgramId((int) $program['id']), 0, 3), 'soft_skill_name'),
        ], $this->programs->listCompletedForLearners());
    }

    /** @param array<string, mixed> $program */
    public function deleteProgram(array $program): void
    {
        $id = (int) $program['id'];
        Database::transaction(function () use ($id): void {
            $this->scenarios->deleteByProgramId($id);
            $this->programs->delete($id);
        });

        $pdf = $this->resolveStoredPdfPath((string) $program['pdf_path']);
        if ($pdf !== null) {
            unlink($pdf);
        }
    }

    /** @param array{title: string, description: string, area: string, difficulty: string, steps: list<mixed>} $scenario */
    public function saveGeneratedScenario(int $programId, array $scenario): int
    {
        return $this->scenarios->createFromAI($programId, $scenario);
    }

    /** @return array{scenarios: list<array<string, mixed>>, softSkills: list<array<string, mixed>>} */
    public function loadProgramShowData(int $programId): array
    {
        return ['scenarios' => $this->scenarios->listByProgram($programId), 'softSkills' => $this->softSkills->getByProgramId($programId)];
    }

    /**
     * El PDF es opcional: sin él, el programa se crea con los datos escritos.
     *
     * @param array<string, mixed> $file
     * @return array{path: ?string, original_name: ?string}
     */
    public function storePdfUpload(array $file): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'original_name' => null];
        }
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || ($file['size'] ?? 0) > self::MAX_PDF_BYTES) {
            throw new UserMessageException('El PDF es demasiado grande. Usa un archivo de máximo 20 MB.');
        }
        if ($error !== UPLOAD_ERR_OK || !is_string($file['tmp_name'] ?? null)) {
            throw new UserMessageException('No pudimos recibir el PDF. Inténtalo de nuevo.');
        }
        if ((new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== 'application/pdf') {
            throw new UserMessageException('El archivo no es un PDF válido.');
        }

        $directory = dirname(__DIR__, 2) . '/' . self::UPLOAD_DIR;
        if (!is_dir($directory) && !mkdir($directory, 0775, true)) {
            throw new \RuntimeException('No se pudo crear la carpeta de programas.');
        }
        $name = 'program_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.pdf';
        if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
            throw new \RuntimeException('No se pudo guardar el PDF.');
        }

        return ['path' => self::UPLOAD_DIR . '/' . $name, 'original_name' => self::text($file['name'] ?? 'programa.pdf', 255)];
    }

    /** Solo se usa el nombre del archivo: la ruta guardada no puede salir de las carpetas de programas. */
    public function resolveStoredPdfPath(string $storedPath): ?string
    {
        $name = basename(str_replace('\\', '/', $storedPath));
        if (!str_ends_with(strtolower($name), '.pdf')) {
            return null;
        }
        $root = dirname(__DIR__, 2);
        foreach ([$root . '/' . self::UPLOAD_DIR, $root . '/public/uploads/programs'] as $directory) {
            if (is_file($directory . '/' . $name)) {
                return $directory . '/' . $name;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $analysis */
    private function storeAnalysis(int $programId, array $analysis): int
    {
        $this->programs->saveAnalysis($programId, $analysis);

        return $this->softSkills->replaceForProgram($programId, $analysis['soft_skills']);
    }

    /** @return list<string> */
    private static function lines(string $text): array
    {
        return array_values(array_filter(array_map(trim(...), explode("\n", $text)), static fn(string $l): bool => $l !== ''));
    }

    /** @return list<string> */
    private static function list(mixed $value): array
    {
        $items = is_array($value) ? $value : (is_string($value) ? self::lines($value) : []);

        return array_slice(array_values(array_filter(array_map(static fn(mixed $v): string => self::text($v, 1000), $items), static fn(string $v): bool => $v !== '')), 0, 100);
    }

    private static function text(mixed $value, int $max): string
    {
        return is_scalar($value) ? mb_substr(trim(mb_scrub((string) $value, 'UTF-8')), 0, $max) : '';
    }
}
