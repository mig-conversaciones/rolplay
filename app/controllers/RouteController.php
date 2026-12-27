<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Validator;
use App\Models\GameSession;
use App\Models\Route;
use App\Models\Scenario;

final class RouteController extends Controller
{
    private readonly Route $routes;

    public function __construct()
    {
        $this->routes = new Route();
    }

    public function index(): void
    {
        $user = $this->user();
        $this->view('routes/index', [
            'title' => 'Rutas de aprendizaje',
            'routes' => $user['role'] === 'admin' ? $this->routes->listAll() : $this->routes->listByInstructor($user['id']),
        ]);
    }

    public function show(string $id): void
    {
        $route = $this->manageable((int) $id);
        $this->view('routes/show', ['title' => $route['name'], 'route' => $route, 'scenarios' => $this->scenarios($route['scenario_ids'])]);
    }

    public function create(): void
    {
        $this->form(null, []);
    }

    public function store(): void
    {
        [$data, $errors] = $this->input();
        if ($errors !== []) {
            $this->form(null, $data, $errors);
            return;
        }

        $id = $this->routes->create([...$data, 'instructor_id' => $this->user()['id']]);
        $this->redirectWithFlash("/instructor/routes/{$id}", 'success', 'La ruta quedó creada.');
    }

    public function edit(string $id): void
    {
        $route = $this->manageable((int) $id);
        $this->form((int) $id, $route);
    }

    public function update(string $id): void
    {
        $this->manageable((int) $id);
        [$data, $errors] = $this->input();
        if ($errors !== []) {
            $this->form((int) $id, $data, $errors);
            return;
        }

        $this->routes->update((int) $id, $data);
        $this->redirectWithFlash("/instructor/routes/{$id}", 'success', 'Los cambios de la ruta quedaron guardados.');
    }

    public function learnerIndex(): void
    {
        $user = $this->user();
        $completed = (new GameSession())->completedScenarioIdsByUser($user['id']);
        $routes = array_map(static fn(array $route): array => [
            ...$route,
            'completed' => count(array_intersect($route['scenario_ids'], $completed)),
        ], $this->routes->listForLearnerByFicha($user['ficha']));

        $this->view('routes/learner_index', ['title' => 'Mis rutas', 'routes' => $routes]);
    }

    public function learnerShow(string $id): void
    {
        $user = $this->user();
        $available = array_column($this->routes->listForLearnerByFicha($user['ficha']), null, 'id');
        $route = $available[(int) $id] ?? $this->notFound('Esta ruta no está disponible para tu ficha.');

        $this->view('routes/learner_show', [
            'title' => $route['name'],
            'route' => $route,
            'scenarios' => $this->scenarios($route['scenario_ids'], onlyActive: true),
            'completedIds' => (new GameSession())->completedScenarioIdsByUser($user['id']),
        ]);
    }

    /** @return array<string, mixed> */
    private function manageable(int $id): array
    {
        $user = $this->user();
        $route = $user['role'] === 'admin' ? $this->routes->findById($id) : $this->routes->findByIdForInstructor($id, $user['id']);

        return $route ?? $this->notFound('No encontramos esta ruta.');
    }

    /**
     * Escenarios en el orden definido por la ruta.
     *
     * @param list<int> $ids
     * @return list<array<string, mixed>>
     */
    private function scenarios(array $ids, bool $onlyActive = false): array
    {
        $map = (new Scenario())->findSummariesByIds($ids);
        $ordered = array_values(array_filter(array_map(static fn(int $id): ?array => $map[$id] ?? null, $ids)));

        return $onlyActive ? array_values(array_filter($ordered, static fn(array $s): bool => (bool) $s['is_active'])) : $ordered;
    }

    /** @return array{0: array{name: string, description: string, scenario_ids: list<int>, groups: list<string>, start_date: string, end_date: string}, 1: array<string, list<string>>} */
    private function input(): array
    {
        $ids = is_array($_POST['scenario_ids'] ?? null) ? array_filter($_POST['scenario_ids'], is_string(...)) : [];
        $ids = array_values(array_unique(array_filter(array_map(intval(...), $ids), static fn(int $id): bool => $id > 0)));
        $data = [
            'name' => Request::post('name'),
            'description' => Request::postMultiline('description'),
            'scenario_ids' => $ids,
            'groups' => array_values(array_unique(preg_split('/[\s,;]+/', Request::postMultiline('groups'), -1, PREG_SPLIT_NO_EMPTY) ?: [])),
            'start_date' => Request::post('start_date'),
            'end_date' => Request::post('end_date'),
        ];

        $errors = Validator::validate($data, ['name' => 'required|min:4|max:255', 'description' => 'max:2000']);
        if ($ids === [] || count((new Scenario())->findSummariesByIds($ids)) !== count($ids)) {
            $errors['scenario_ids'][] = 'Elige al menos un escenario.';
        }
        foreach (['start_date', 'end_date'] as $field) {
            if ($data[$field] !== '' && !self::isDate($data[$field])) {
                $errors[$field][] = 'Escribe una fecha válida.';
            }
        }
        if (!isset($errors['start_date'], $errors['end_date']) && $data['start_date'] !== '' && $data['end_date'] !== '' && $data['end_date'] < $data['start_date']) {
            $errors['end_date'][] = 'La fecha final debe ser igual o posterior a la inicial.';
        }

        return [$data, $errors];
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, list<string>> $errors
     */
    private function form(?int $id, array $data, array $errors = []): void
    {
        if ($errors !== []) {
            http_response_code(422);
        }
        $this->view('routes/form', [
            'title' => $id === null ? 'Crear ruta' : 'Editar ruta',
            'routeId' => $id,
            'old' => $data,
            'errors' => $errors,
            'scenarios' => (new Scenario())->listActive(),
        ]);
    }

    private static function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
