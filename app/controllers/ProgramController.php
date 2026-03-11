<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\ProgramWorkflowService;

final class ProgramController extends Controller
{
    private ProgramWorkflowService $workflow;

    public function __construct()
    {
        $this->workflow = new ProgramWorkflowService();
    }

    public function index(): void
    {
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $this->view('programs/index', [
            'title' => 'Programas',
            'user' => $user,
            'programs' => $this->workflow->listManageablePrograms($user),
        ]);
    }

    public function create(): void
    {
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $this->view('programs/create', [
            'title' => 'Cargar programa',
            'user' => $user,
            'errors' => [],
            'old' => [
                'title' => '',
                'codigo_programa' => '',
                'competencias' => '',
                'perfil_egreso' => '',
                'analysis_json' => '',
                'analysis_source' => '',
            ],
        ]);
    }

    public function store(): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $title = $this->sanitize((string) ($_POST['title'] ?? ''));
        $codigoPrograma = $this->sanitize((string) ($_POST['codigo_programa'] ?? ''));
        $competencias = $this->sanitize((string) ($_POST['competencias'] ?? ''));
        $perfilEgreso = $this->sanitize((string) ($_POST['perfil_egreso'] ?? ''));
        $analysisJsonRaw = (string) ($_POST['analysis_json'] ?? '');
        $analysisSource = $this->sanitize((string) ($_POST['analysis_source'] ?? ''));
        $confirmDuplicate = (string) ($_POST['confirm_duplicate_title'] ?? '') === '1';

        $analysisData = null;
        if ($analysisJsonRaw !== '') {
            $decoded = json_decode($analysisJsonRaw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $analysisData = $decoded;
            }
        }

        if ($analysisData) {
            if ($title === '' && !empty($analysisData['nombre'])) {
                $title = $this->sanitize((string) $analysisData['nombre']);
            }
            if ($codigoPrograma === '' && !empty($analysisData['codigo_programa'])) {
                $codigoPrograma = $this->sanitize((string) $analysisData['codigo_programa']);
            }
            if ($competencias === '' && !empty($analysisData['competencias']) && is_array($analysisData['competencias'])) {
                $competencias = $this->sanitize(implode("\n", array_map('strval', $analysisData['competencias'])));
            }
            if ($perfilEgreso === '' && !empty($analysisData['perfil_egresado'])) {
                $perfilEgreso = $this->sanitize((string) $analysisData['perfil_egresado']);
            }
        }

        $errors = [];
        $duplicateWarning = null;
        if ($analysisJsonRaw !== '' && !$analysisData) {
            $errors['analysis_json'][] = 'El analisis generado es invalido. Vuelve a analizar el PDF.';
        }
        if ($analysisJsonRaw === '' || !$analysisData) {
            $errors['analysis_json'][] = 'Debes analizar el PDF antes de guardar el programa.';
        }

        $pdfPath = null;
        $pdfOriginalName = null;
        try {
            $upload = $this->workflow->validateAndStorePdfUpload($_FILES['program_pdf'] ?? []);
            $pdfPath = $upload['path'];
            $pdfOriginalName = $upload['original_name'];
        } catch (\RuntimeException $e) {
            $errors['program_pdf'][] = $e->getMessage();
        }

        $validationErrors = $this->validate([
            'title' => $title,
            'competencias' => $competencias,
            'perfil_egreso' => $perfilEgreso,
        ], [
            'title' => 'required|min:4|max:255',
            'competencias' => 'required|min:20',
            'perfil_egreso' => 'required|min:20',
        ]);

        if (!empty($validationErrors)) {
            $errors = array_merge_recursive($errors, $validationErrors);
        }

        if ($errors === [] && $codigoPrograma !== '') {
            $existingByCode = $this->workflow->findDuplicateByCodigoPrograma($codigoPrograma);
            if ($existingByCode) {
                $errors['codigo_programa'][] = 'Ya existe un programa con ese codigo. Usa el programa existente.';
                $duplicateWarning = [
                    'type' => 'code',
                    'program' => $existingByCode,
                    'message' => 'Se detecto un programa existente con el mismo codigo. No se permiten duplicados por codigo_programa.',
                ];
            }
        }

        if ($errors === [] && $codigoPrograma === '') {
            $existingByTitle = $this->workflow->findDuplicateByTitle($title);
            if ($existingByTitle && !$confirmDuplicate) {
                $errors['title'][] = 'Ya existe un programa con el mismo titulo. Confirma si aun deseas crear un duplicado.';
                $duplicateWarning = [
                    'type' => 'title',
                    'program' => $existingByTitle,
                    'message' => 'Se detecto coincidencia exacta por titulo. Puedes usar el programa existente o confirmar la creacion del duplicado.',
                ];
            }
        }

        if (!empty($errors)) {
            $this->view('programs/create', [
                'title' => 'Cargar programa',
                'user' => $user,
                'errors' => $errors,
                'duplicateWarning' => $duplicateWarning,
                'old' => [
                    'title' => $title,
                    'codigo_programa' => $codigoPrograma,
                    'competencias' => $competencias,
                    'perfil_egreso' => $perfilEgreso,
                    'analysis_json' => $analysisJsonRaw,
                    'analysis_source' => $analysisSource,
                    'confirm_duplicate_title' => $confirmDuplicate ? '1' : '0',
                ],
            ]);
            return;
        }

        try {
            $programId = $this->workflow->createProgram(
                $user,
                $title,
                $codigoPrograma,
                $competencias,
                $perfilEgreso,
                $analysisData,
                $pdfPath,
                $pdfOriginalName
            );
        } catch (\Throwable $e) {
            error_log('Error creando programa: ' . $e->getMessage());
            $this->view('programs/create', [
                'title' => 'Cargar programa',
                'user' => $user,
                'errors' => ['program' => ['No se pudo guardar el programa.']],
                'old' => [
                    'title' => $title,
                    'codigo_programa' => $codigoPrograma,
                    'competencias' => $competencias,
                    'perfil_egreso' => $perfilEgreso,
                    'analysis_json' => $analysisJsonRaw,
                    'analysis_source' => $analysisSource,
                ],
            ]);
            return;
        }

        $this->redirect('/instructor/programs/' . $programId);
    }

    public function show(string $id): void
    {
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $programId = (int) $id;
        if ($programId <= 0) {
            $this->redirect('/instructor/programs');
            return;
        }

        $program = $this->workflow->findManageableProgram($user, $programId);
        if (!$program) {
            $program = $this->workflow->findAccessibleProgram($user, $programId);
        }
        if (!$program) {
            $this->abortNotFound('Programa no encontrado');
            return;
        }

        $showData = $this->workflow->loadProgramShowData($programId);

        $this->view('programs/show', [
            'program' => $program,
            'scenarios' => $showData['scenarios'],
            'softSkills' => $showData['softSkills'],
            'user' => $user,
        ]);
    }

    public function downloadPdf(string $id): void
    {
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $programId = (int) $id;
        if ($programId <= 0) {
            $this->redirect('/instructor/programs');
            return;
        }

        $program = $this->workflow->findManageableProgram($user, $programId);
        if (!$program) {
            $program = $this->workflow->findAccessibleProgram($user, $programId);
        }
        if (!$program) {
            $this->abortNotFound('Programa no encontrado');
            return;
        }

        $filepath = $this->workflow->resolveStoredPdfPath((string) ($program['pdf_path'] ?? ''));
        if ($filepath === null || !is_file($filepath)) {
            $this->flash('error', 'El PDF del programa no esta disponible.');
            $this->redirect('/instructor/programs/' . $programId);
            return;
        }

        $downloadName = basename((string) ($program['pdf_original_name'] ?? basename($filepath)));

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $downloadName . '"');
        header('Content-Length: ' . filesize($filepath));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');

        readfile($filepath);
        exit;
    }

    public function analyze(string $id): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $programId = (int) $id;
        if ($programId <= 0) {
            $this->redirect('/instructor/programs');
            return;
        }

        $program = $this->workflow->findAccessibleProgram($user, $programId);
        if (!$program) {
            $this->abortNotFound('Programa no encontrado');
            return;
        }

        try {
            $flash = $this->workflow->analyzeProgram($programId, $program);
            $this->flash($flash['type'], $flash['message']);
        } catch (\Throwable $e) {
            error_log('Error analizando programa: ' . $e->getMessage());
            $this->flash('error', 'Error al analizar: ' . $e->getMessage());
        }

        $this->redirect('/instructor/programs/' . $programId);
    }

    public function analyzeAsync(string $id): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $programId = (int) $id;
        if ($programId <= 0) {
            $this->json(['ok' => false, 'message' => 'Programa invalido.'], 400);
        }

        $program = $this->workflow->findAccessibleProgram($user, $programId);
        if (!$program) {
            $this->json(['ok' => false, 'message' => 'Programa no encontrado.'], 404);
        }

        ignore_user_abort(true);
        set_time_limit(0);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $payload = json_encode([
            'ok' => true,
            'status' => 'processing',
            'program_id' => $programId,
        ], JSON_UNESCAPED_UNICODE) ?: '{"ok":true,"status":"processing"}';

        if (ob_get_level() > 0) {
            @ob_end_clean();
        }
        ob_start();
        echo $payload;
        $size = ob_get_length();

        header('Content-Type: application/json; charset=utf-8');
        header('Content-Encoding: none');
        header('Content-Length: ' . $size);
        header('Connection: close');

        ob_end_flush();
        flush();

        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }

        $this->workflow->analyzeProgramAsync($programId, $program, (int) $user['id']);
    }

    public function analysisStatus(string $id): void
    {
        $user = $this->getAuthUser();
        if ($user === null) {
            $this->json(['ok' => false, 'message' => 'No autenticado.'], 401);
        }

        if (!in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->json(['ok' => false, 'message' => 'Sin permisos.'], 403);
        }

        $programId = (int) $id;
        if ($programId <= 0) {
            $this->json(['ok' => false, 'message' => 'Programa invalido.'], 400);
        }

        $program = $this->workflow->findAccessibleProgram($user, $programId);
        if (!$program) {
            $this->json(['ok' => false, 'message' => 'Programa no encontrado.'], 404);
        }

        $analysisStatus = (string) ($program['estado_analisis'] ?? 'PENDIENTE');
        $response = [
            'ok' => true,
            'status' => $analysisStatus,
        ];

        if ($analysisStatus === 'COMPLETADO') {
            $response['analysis'] = $program['analysis'] ?? null;
        }

        $this->json($response);
    }

    public function saveGeneratedScenario(string $id): void
    {
        $this->csrfVerify();
        $user = $this->getAuthUser();
        if ($user === null || !in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->json(['ok' => false, 'message' => 'No autorizado.'], 403);
        }

        $programId = (int) $id;
        if ($programId <= 0) {
            $this->json(['ok' => false, 'message' => 'ID de programa invalido.'], 400);
        }

        $program = $this->workflow->findAccessibleProgram($user, $programId);
        if (!$program) {
            $this->json(['ok' => false, 'message' => 'Programa no encontrado.'], 404);
        }

        $data = json_decode((string) file_get_contents('php://input'), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            $this->json(['ok' => false, 'message' => 'JSON invalido.'], 400);
        }

        try {
            $generator = new \App\Services\ScenarioGeneratorService();
            $scenarioId = $this->workflow->saveGeneratedScenario($programId, $generator->validateScenarioPayload($data));
            $this->json(['ok' => true, 'message' => 'Escenario guardado con ID: ' . $scenarioId]);
        } catch (\Throwable $e) {
            error_log('Error al guardar escenario IA: ' . $e->getMessage());
            $this->json(['ok' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function learnerIndex(): void
    {
        $user = $this->requireAuth();
        if ($user === null) {
            return;
        }

        $this->view('programs/learner_index', [
            'title' => 'Programas de Formacion',
            'user' => $user,
            'programs' => $this->workflow->listLearnerPrograms(),
        ]);
    }

    public function delete(string $id): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $programId = (int) $id;
        if ($programId <= 0) {
            $this->redirect('/instructor/programs');
            return;
        }

        $program = $this->workflow->findManageableProgram($user, $programId);
        if (!$program) {
            $this->redirectWithFlash('/instructor/programs', 'error', 'Programa no encontrado o no tienes permisos para eliminarlo.');
            return;
        }

        try {
            $this->workflow->deleteProgram($programId);
            $this->flash('success', 'Programa eliminado correctamente.');
        } catch (\Throwable $e) {
            $this->flash('error', 'Error al eliminar el programa: ' . $e->getMessage());
        }

        $this->redirect('/instructor/programs');
    }
}
