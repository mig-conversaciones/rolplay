<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\UserMessageException;
use App\Core\Validator;
use App\Services\ProgramWorkflowService;
use App\Services\PuterSettings;
use App\Services\ScenarioGeneratorService;

final class ProgramController extends Controller
{
    private const int MAX_JSON_BYTES = 200_000;

    private readonly ProgramWorkflowService $workflow;

    public function __construct()
    {
        $this->workflow = new ProgramWorkflowService();
    }

    public function index(): void
    {
        $this->view('programs/index', ['title' => 'Programas', 'programs' => $this->workflow->listPrograms()]);
    }

    public function create(): void
    {
        $this->form();
    }

    public function store(): void
    {
        $rawAnalysis = Request::raw('analysis_json');
        $analysis = strlen($rawAnalysis) <= self::MAX_JSON_BYTES ? json_decode($rawAnalysis, true) : null;
        $analysis = is_array($analysis) ? $this->workflow->cleanAnalysis($analysis) : null;

        $data = [
            'title' => Request::post('title') ?: ($analysis['nombre'] ?? ''),
            'codigo_programa' => Request::post('codigo_programa') ?: ($analysis['codigo_programa'] ?? ''),
            'competencias' => Request::postMultiline('competencias') ?: implode("\n", $analysis['competencias'] ?? []),
            'perfil_egreso' => Request::postMultiline('perfil_egreso') ?: ($analysis['perfil_egresado'] ?? ''),
        ];
        $old = [...$data, 'analysis_json' => $analysis === null ? '' : $rawAnalysis];

        $errors = Validator::validate($data, [
            'title' => 'required|min:4|max:255',
            'codigo_programa' => 'max:50',
            'competencias' => 'required|min:20|max:20000',
            'perfil_egreso' => 'required|min:20|max:20000',
        ]);

        $duplicate = null;
        if ($errors === []) {
            $duplicate = $this->workflow->findDuplicate($data['codigo_programa'], $data['title']);
            if ($duplicate !== null && $duplicate['type'] === 'code') {
                $errors['codigo_programa'][] = 'Ya existe un programa con este código.';
            } elseif ($duplicate !== null && Request::post('confirm_duplicate_title') !== '1') {
                $errors['title'][] = 'Ya existe un programa con este título. Confirma si quieres crear otro.';
            }
        }

        $pdf = ['path' => null, 'original_name' => null];
        if ($errors === []) {
            try {
                $pdf = $this->workflow->storePdfUpload($_FILES['program_pdf'] ?? []);
            } catch (UserMessageException $error) {
                $errors['program_pdf'][] = $error->getMessage();
            }
        }

        if ($errors !== []) {
            $this->form($old, $errors, $duplicate);
            return;
        }

        $id = $this->workflow->createProgram($this->user()['id'], $data, $analysis, $pdf['path'], $pdf['original_name']);
        $this->redirectWithFlash("/instructor/programs/{$id}", 'success', 'El programa quedó guardado.');
    }

    public function show(string $id): void
    {
        $program = $this->program((int) $id);
        $puter = PuterSettings::forClient();
        $this->view('programs/show', [
            'title' => $program['title'],
            'program' => $program,
            ...$this->workflow->loadProgramShowData((int) $id),
            'canManage' => $this->workflow->canManage($this->user(), $program),
            'puter' => $puter,
            'usesPuter' => $puter['enabled'],
        ]);
    }

    public function downloadPdf(string $id): never
    {
        $program = $this->program((int) $id);
        $path = $this->workflow->resolveStoredPdfPath((string) ($program['pdf_path'] ?? ''));
        if ($path === null) {
            $this->redirectWithFlash("/instructor/programs/{$id}", 'error', 'El PDF de este programa no está disponible.');
        }
        $this->sendFile($path, basename((string) ($program['pdf_original_name'] ?: $path)), inline: true);
    }

    public function analyze(string $id): never
    {
        $flash = $this->workflow->analyzeProgram($this->manageable((int) $id));
        $this->redirectWithFlash("/instructor/programs/{$id}", $flash['type'], $flash['message']);
    }

    public function saveGeneratedScenario(string $id): never
    {
        $this->manageable((int) $id);
        $raw = (string) file_get_contents('php://input', length: self::MAX_JSON_BYTES + 1);
        $payload = strlen($raw) <= self::MAX_JSON_BYTES ? json_decode($raw, true) : null;
        if (!is_array($payload)) {
            throw new HttpException(400, 'El escenario generado no se pudo leer. Genera uno nuevo.');
        }

        try {
            $scenario = (new ScenarioGeneratorService())->validateScenarioPayload($payload);
        } catch (UserMessageException $error) {
            throw new HttpException(422, $error->getMessage());
        }

        $this->json(['success' => true, 'scenario_id' => $this->workflow->saveGeneratedScenario((int) $id, $scenario)], 201);
    }

    public function learnerIndex(): void
    {
        $this->view('programs/learner_index', ['title' => 'Programas de formación', 'programs' => $this->workflow->listLearnerPrograms()]);
    }

    public function delete(string $id): never
    {
        $this->workflow->deleteProgram($this->manageable((int) $id));
        $this->redirectWithFlash('/instructor/programs', 'success', 'El programa quedó eliminado.');
    }

    /** @return array<string, mixed> */
    private function program(int $id): array
    {
        return $this->workflow->findProgram($id) ?? $this->notFound('No encontramos este programa.');
    }

    /** @return array<string, mixed> */
    private function manageable(int $id): array
    {
        $program = $this->program($id);

        return $this->workflow->canManage($this->user(), $program)
            ? $program
            : throw new HttpException(403, 'Solo quien creó el programa puede modificarlo.');
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, list<string>> $errors
     * @param array{type: string, program: array<string, mixed>}|null $duplicate
     */
    private function form(array $old = [], array $errors = [], ?array $duplicate = null): void
    {
        if ($errors !== []) {
            http_response_code(422);
        }
        $puter = PuterSettings::forClient();
        $this->view('programs/create', [
            'title' => 'Cargar programa',
            'old' => $old,
            'errors' => $errors,
            'duplicate' => $duplicate,
            'puter' => $puter,
            'usesPuter' => $puter['enabled'],
        ]);
    }
}
