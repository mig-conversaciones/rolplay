<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\UserMessageException;
use App\Models\ProgramSoftSkill;
use App\Models\Scenario;
use App\Models\User;
use App\Services\ScenarioReviewService;
use App\Services\SkillName;

/** Lectura completa, edición y aprobación de escenarios para quien enseña y para administración. */
final class ScenarioReviewController extends Controller
{
    private readonly Scenario $scenarios;
    private readonly ScenarioReviewService $review;

    public function __construct()
    {
        $this->scenarios = new Scenario();
        $this->review = new ScenarioReviewService();
    }

    public function show(string $id): void
    {
        $scenario = $this->scenario((int) $id);
        $content = ScenarioReviewService::content($scenario);

        $this->view('scenarios/review', [
            'title' => 'Revisar: ' . $scenario['title'],
            'scenario' => $scenario,
            ...$content,
            'issues' => ScenarioReviewService::issues($content['decisions']),
            'status' => ScenarioReviewService::status($scenario),
            'revision' => ScenarioReviewService::revision($scenario),
            'approver' => $scenario['approved_by'] === null ? null : ((new User())->findById((int) $scenario['approved_by'])['name'] ?? null),
            'back' => match (true) {
                (int) ($scenario['program_id'] ?? 0) > 0 => '/instructor/programs/' . (int) $scenario['program_id'],
                $this->user()['role'] === 'admin' => '/admin/scenarios',
                default => '/scenarios',
            },
            'canManage' => ScenarioReviewService::canManage($this->user(), $scenario),
        ]);
    }

    public function edit(string $id): void
    {
        $scenario = $this->manageable((int) $id);
        $this->form($scenario, ScenarioReviewService::form($scenario));
    }

    public function update(string $id): void
    {
        $scenario = $this->manageable((int) $id);
        // PHP descarta en silencio los campos que pasan de su límite: el último confirma que llegó todo.
        if (Request::post('complete') !== '1') {
            throw new HttpException(422, 'El formulario llegó incompleto y no se guardó nada. Vuelve atrás y reduce el número de decisiones o competencias.');
        }
        [$data, $errors] = ScenarioReviewService::read($_POST);
        $message = null;
        $revision = Request::post('revision');
        if ($errors === []) {
            try {
                $this->review->save((int) $id, $data, $revision, $this->user()['id']);
                $this->redirectWithFlash("/scenarios/{$id}/review", 'success', (bool) $scenario['is_active']
                    ? 'Los cambios quedaron guardados. Los verá quien empiece una partida nueva.'
                    : 'Los cambios quedaron guardados. El caso sigue sin mostrarse a los aprendices.');
            } catch (UserMessageException $error) {
                $message = $error->getMessage();
                $revision = null;
            }
        }

        http_response_code(422);
        $this->form($this->manageable((int) $id), $data, $errors, $message, $revision);
    }

    public function approve(string $id): never
    {
        $this->manageable((int) $id);
        try {
            $this->review->approve((int) $id, Request::post('revision'), $this->user()['id']);
        } catch (UserMessageException $error) {
            $this->redirectWithFlash("/scenarios/{$id}/review", 'error', $error->getMessage());
        }
        $this->redirectWithFlash("/scenarios/{$id}/review", 'success', 'Caso aprobado. Ya se puede jugar y agregar a rutas.');
    }

    public function hide(string $id): never
    {
        $this->manageable((int) $id);
        $this->scenarios->updateStatus((int) $id, false);
        $this->redirectWithFlash("/scenarios/{$id}/review", 'success', 'El caso quedó oculto para los aprendices.');
    }

    /**
     * @param array<string, mixed> $scenario
     * @param array<string, mixed> $old
     * @param array<string, list<string>> $errors
     */
    private function form(array $scenario, array $old, array $errors = [], ?string $message = null, ?string $revision = null): void
    {
        $program = (int) ($scenario['program_id'] ?? 0);
        $suggested = $program === 0 ? [] : array_map(SkillName::canonical(...), array_column((new ProgramSoftSkill())->getByProgramId($program), 'soft_skill_name'));

        $this->view('scenarios/edit', [
            'title' => 'Editar caso',
            'scenario' => $scenario,
            'old' => $old,
            'errors' => $errors,
            'message' => $message,
            'revision' => $revision ?? ScenarioReviewService::revision($scenario),
            'suggested' => array_values(array_unique([...ScenarioReviewService::SKILLS, ...$suggested])),
        ]);
    }

    /** @return array<string, mixed> */
    private function scenario(int $id): array
    {
        return $this->scenarios->findById($id) ?? $this->notFound('Este caso ya no existe.');
    }

    /** @return array<string, mixed> */
    private function manageable(int $id): array
    {
        $scenario = $this->scenario($id);

        return ScenarioReviewService::canManage($this->user(), $scenario)
            ? $scenario
            : throw new HttpException(403, 'Este caso solo lo puede cambiar quien creó su programa o administración.');
    }
}
