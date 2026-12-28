<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\UserMessageException;
use App\Core\Validator;
use App\Models\InstructorReport;
use App\Models\Route;
use App\Models\User;
use App\Services\ReportService;

final class InstructorController extends Controller
{
    private const int PER_PAGE = 15;

    public function dashboard(): void
    {
        $report = new InstructorReport();
        $ficha = Request::query('ficha');
        $area = Request::query('area');
        $user = $this->user();
        $routes = $user['role'] === 'admin' ? (new Route())->listAll() : (new Route())->listByInstructor($user['id']);

        $this->view('instructor/dashboard', [
            'title' => 'Seguimiento',
            'summary' => $report->platformSummary(),
            'learners' => $report->learnerPerformance(60, $ficha),
            'scenarios' => $report->scenarioPerformance(30, $area),
            'alerts' => $report->lowPerformanceAlerts(2, 40.0, 20, $ficha),
            'fichas' => $report->availableFichas(),
            'areas' => $report->availableAreas(),
            'expeditionRoutes' => array_values(array_filter($routes, static fn(array $r): bool => $r['mode'] === 'expedicion')),
            'selectedFicha' => $ficha,
            'selectedArea' => $area,
        ]);
    }

    public function individualReport(string $userId): never
    {
        $this->sendReport(static fn(ReportService $s): string => $s->individual((int) $userId));
    }

    public function groupReport(): never
    {
        $ficha = Request::query('ficha');
        if ($ficha === '') {
            $this->redirectWithFlash('/instructor', 'error', 'Elige una ficha para generar el informe.');
        }
        $this->sendReport(static fn(ReportService $s): string => $s->group($ficha));
    }

    public function learners(): void
    {
        $users = new User();
        $filters = ['name' => Request::query('name'), 'email' => Request::query('email'), 'ficha' => Request::query('ficha'), 'status' => Request::query('status'), 'role' => 'aprendiz'];
        $total = $users->countFiltered($filters);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) Request::query('page', '1')));

        $this->view('instructor/learners/index', [
            'title' => 'Aprendices',
            'learners' => $users->paginate($filters, $page, self::PER_PAGE),
            'filters' => $filters,
            'pagination' => ['page' => $page, 'total' => $total, 'totalPages' => $pages],
        ]);
    }

    public function editLearner(string $id): void
    {
        $this->view('instructor/learners/edit', ['title' => 'Editar aprendiz', 'learner' => $this->learner((int) $id)]);
    }

    public function updateLearner(string $id): void
    {
        $learner = $this->learner((int) $id);
        $data = ['name' => Request::post('name'), 'email' => Request::post('email'), 'ficha' => Request::post('ficha')];
        $password = Request::raw('password');
        $active = isset($_POST['active']);

        $errors = Validator::validate($data, ['name' => 'required|min:3|max:100', 'email' => 'required|email|max:150', 'ficha' => 'max:50']);
        if ($password !== '') {
            $errors += Validator::newPassword($password, Request::raw('password_confirmation'));
        }

        $users = new User();
        $existing = isset($errors['email']) ? null : $users->findByEmail($data['email']);
        if ($existing !== null && (int) $existing['id'] !== (int) $learner['id']) {
            $errors['email'][] = 'Este correo ya lo usa otra cuenta.';
        }

        if ($errors !== []) {
            http_response_code(422);
            $this->view('instructor/learners/edit', ['title' => 'Editar aprendiz', 'learner' => $learner, 'errors' => $errors, 'old' => [...$data, 'active' => $active]]);
            return;
        }

        $users->update((int) $learner['id'], [
            ...$data,
            'ficha' => $data['ficha'] !== '' ? $data['ficha'] : null,
            'active' => $active,
            ...($password !== '' ? ['password' => password_hash($password, PASSWORD_DEFAULT)] : []),
        ]);
        $this->redirectWithFlash('/instructor/aprendices', 'success', 'Los datos del aprendiz quedaron actualizados.');
    }

    /** @return array<string, mixed> */
    private function learner(int $id): array
    {
        $learner = (new User())->findById($id);

        return $learner !== null && $learner['role'] === 'aprendiz' ? $learner : $this->notFound('No encontramos a este aprendiz.');
    }

    /** @param callable(ReportService): string $generate */
    private function sendReport(callable $generate): never
    {
        try {
            $path = $generate(new ReportService());
        } catch (UserMessageException $error) {
            $this->redirectWithFlash('/instructor', 'error', $error->getMessage());
        }
        $this->sendFile($path, basename($path), deleteAfter: true);
    }
}
