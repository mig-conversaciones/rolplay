<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Expedition;
use App\Models\ExpeditionReport;
use App\Models\Route;
use App\Services\ExpeditionService;
use App\Services\ReportService;

/** Seguimiento de las expediciones de una ruta. Cada instructor ve las suyas; administración, todas. */
final class ExpeditionReportController extends Controller
{
    private const int PER_PAGE = 20;

    public function route(string $id): void
    {
        $route = $this->managedRoute($id);
        $report = new ExpeditionReport();
        $filters = ['ficha' => Request::query('ficha'), 'jugo' => Request::query('jugo')];
        $total = $report->countLearners($route, $filters['ficha'], $filters['jugo']);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) Request::query('page', '1')));

        $this->view('expeditions/report', [
            'title' => 'Seguimiento: ' . $route['name'],
            'route' => $route,
            'filters' => $filters,
            'fichas' => $report->fichas($route),
            'summary' => $report->summary($route, $filters['ficha']),
            'support' => $report->needSupport($route, $filters['ficha']),
            'skills' => $report->skills((int) $route['id'], $filters['ficha']),
            'cases' => $report->hardestCases((int) $route['id'], $filters['ficha']),
            'learners' => $report->learners($route, $filters['ficha'], $filters['jugo'], $page, self::PER_PAGE),
            'pagination' => ['page' => $page, 'total' => $total, 'totalPages' => $pages],
        ]);
    }

    public function learner(string $id, string $userId): void
    {
        $route = $this->managedRoute($id);
        $report = new ExpeditionReport();
        $learner = $report->learner($route, (int) $userId) ?? $this->notFound('No encontramos a este aprendiz en la ruta.');
        $attempts = (new Expedition())->listByRoute((int) $userId, (int) $id);

        $this->view('expeditions/report_learner', [
            'title' => $learner['name'] . ' · ' . $route['name'],
            'route' => $route,
            'learner' => $learner,
            'attempts' => $attempts,
            'skills' => $report->skills((int) $id, userId: (int) $userId),
            'lessons' => (new ExpeditionService())->latestLessons($attempts),
        ]);
    }

    public function routePdf(string $id): never
    {
        $path = (new ReportService())->expeditionRoute($this->managedRoute($id), Request::query('ficha'), Request::query('jugo'));
        $this->sendFile($path, basename($path), deleteAfter: true);
    }

    public function learnerPdf(string $id, string $userId): never
    {
        $route = $this->managedRoute($id);
        $learner = (new ExpeditionReport())->learner($route, (int) $userId) ?? $this->notFound('No encontramos a este aprendiz en la ruta.');
        $path = (new ReportService())->expeditionLearner($route, $learner);
        $this->sendFile($path, basename($path), deleteAfter: true);
    }

    /** @return array<string, mixed> */
    private function managedRoute(string $id): array
    {
        $user = $this->user();

        return (new Route())->findManageable((int) $id, $user['id'], $user['role']) ?? $this->notFound('No encontramos esta ruta.');
    }
}
