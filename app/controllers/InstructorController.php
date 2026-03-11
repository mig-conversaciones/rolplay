<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\InstructorReport;
use App\Models\User;
use App\Services\ReportService;

final class InstructorController extends Controller
{
    public function dashboard(): void
    {
        $user = $this->getAuthUser();
        if (!$user) {
            $this->redirect('/login');
            return;
        }

        if (!in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->redirect('/');
            return;
        }

        $report = new InstructorReport();
        $selectedFicha = isset($_GET['ficha']) ? $this->sanitize((string) $_GET['ficha']) : '';
        $selectedArea = isset($_GET['area']) ? $this->sanitize((string) $_GET['area']) : '';

        $summary = $report->platformSummary();
        $aprendices = $report->aprendizPerformance(60, $selectedFicha !== '' ? $selectedFicha : null);
        $scenarios = $report->scenarioPerformance(30, $selectedArea !== '' ? $selectedArea : null);
        $alerts = $report->lowPerformanceAlerts(2, 40.0, 20, $selectedFicha !== '' ? $selectedFicha : null);
        $fichas = $report->availableFichas();
        $areas = $report->availableAreas();

        $this->view('instructor/dashboard', [
            'title' => 'Dashboard Instructor',
            'user' => $user,
            'summary' => $summary,
            'aprendices' => $aprendices,
            'scenarios' => $scenarios,
            'alerts' => $alerts,
            'fichas' => $fichas,
            'areas' => $areas,
            'selectedFicha' => $selectedFicha,
            'selectedArea' => $selectedArea,
        ]);
    }

    public function generateIndividualReport(string $userId): void
    {
        $user = $this->getAuthUser();
        if (!$user || !in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->redirect('/');
            return;
        }

        $aprendizId = (int) $userId;
        if ($aprendizId <= 0) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'ID de aprendiz invalido',
            ];
            $this->redirect('/instructor');
            return;
        }

        try {
            $reportService = new ReportService();
            $filepath = $reportService->generateIndividualReport($aprendizId, (int) $user['id']);
            $this->downloadFile($filepath);
        } catch (\Exception $e) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Error al generar reporte: ' . $e->getMessage(),
            ];
            $this->redirect('/instructor');
        }
    }

    public function generateGroupReport(): void
    {
        $user = $this->getAuthUser();
        if (!$user || !in_array($user['role'], ['instructor', 'admin'], true)) {
            $this->redirect('/');
            return;
        }

        $ficha = $this->sanitize((string) ($_GET['ficha'] ?? ''));
        if ($ficha === '') {
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Debe especificar una ficha',
            ];
            $this->redirect('/instructor');
            return;
        }

        try {
            $reportService = new ReportService();
            $filepath = $reportService->generateGroupReport($ficha, (int) $user['id']);
            $this->downloadFile($filepath);
        } catch (\Exception $e) {
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Error al generar reporte: ' . $e->getMessage(),
            ];
            $this->redirect('/instructor');
        }
    }

    public function learners(): void
    {
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $userModel = new User();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $filters = [
            'name' => $this->sanitize((string) ($_GET['name'] ?? '')),
            'email' => $this->sanitize((string) ($_GET['email'] ?? '')),
            'ficha' => $this->sanitize((string) ($_GET['ficha'] ?? '')),
            'status' => $this->sanitize((string) ($_GET['status'] ?? '')),
        ];
        $perPage = 15;
        $totalLearners = $userModel->countFilteredLearners($filters);
        $totalPages = max(1, (int) ceil($totalLearners / $perPage));
        $page = min($page, $totalPages);

        $this->view('instructor/learners/index', [
            'title' => 'Gestion de Aprendices',
            'user' => $user,
            'learners' => $userModel->paginateLearners($filters, $page, $perPage),
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'perPage' => $perPage,
                'total' => $totalLearners,
                'totalPages' => $totalPages,
            ],
        ]);
    }

    public function editLearner(string $id): void
    {
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $learner = (new User())->findById((int) $id);
        if (!$learner || ($learner['role'] ?? '') !== 'aprendiz') {
            $this->redirectWithFlash('/instructor/aprendices', 'error', 'Aprendiz no encontrado.');
            return;
        }

        $this->view('instructor/learners/edit', [
            'title' => 'Editar Aprendiz',
            'user' => $user,
            'learner' => $learner,
            'errors' => [],
            'old' => [],
        ]);
    }

    public function updateLearner(string $id): void
    {
        $this->csrfVerify();
        $user = $this->requireAnyRole(['instructor', 'admin']);
        if ($user === null) {
            return;
        }

        $userModel = new User();
        $learnerId = (int) $id;
        $learner = $userModel->findById($learnerId);
        if (!$learner || ($learner['role'] ?? '') !== 'aprendiz') {
            $this->redirectWithFlash('/instructor/aprendices', 'error', 'Aprendiz no encontrado.');
            return;
        }

        $name = $this->sanitize((string) ($_POST['name'] ?? ''));
        $email = $this->sanitize((string) ($_POST['email'] ?? ''));
        $ficha = $this->sanitize((string) ($_POST['ficha'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;

        $errors = $this->validate([
            'name' => $name,
            'email' => $email,
        ], [
            'name' => 'required|min:3|max:100',
            'email' => 'required|email',
        ]);

        $existingUser = $userModel->findByEmail($email);
        if ($existingUser && (int) $existingUser['id'] !== $learnerId) {
            $errors['email'][] = 'El email ya esta registrado por otro usuario.';
        }

        if ($password !== '' && strlen($password) < 6) {
            $errors['password'][] = 'La contrasena debe tener al menos 6 caracteres.';
        }

        if ($password !== '' && $password !== $passwordConfirmation) {
            $errors['password_confirmation'][] = 'Las contrasenas no coinciden.';
        }

        $old = [
            'name' => $name,
            'email' => $email,
            'ficha' => $ficha,
            'active' => $active,
        ];

        if ($errors !== []) {
            $this->view('instructor/learners/edit', [
                'title' => 'Editar Aprendiz',
                'user' => $user,
                'learner' => $learner,
                'errors' => $errors,
                'old' => $old,
            ]);
            return;
        }

        $updateData = [
            'name' => $name,
            'email' => $email,
            'ficha' => $ficha !== '' ? $ficha : null,
            'active' => $active,
        ];

        if ($password !== '') {
            $updateData['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $userModel->update($learnerId, $updateData);
        $this->redirectWithFlash('/instructor/aprendices', 'success', 'Aprendiz actualizado correctamente.');
    }

    private function downloadFile(string $filepath): void
    {
        if (!file_exists($filepath)) {
            throw new \Exception('Archivo no encontrado');
        }

        $filename = basename($filepath);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        header('X-Content-Type-Options: nosniff');

        readfile($filepath);
        @unlink($filepath);

        exit;
    }
}
