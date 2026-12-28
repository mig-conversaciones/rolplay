<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\UserMessageException;
use App\Models\Decision;
use App\Models\Expedition;
use App\Models\GameSession;
use App\Models\Route;
use App\Models\Scenario;
use App\Models\SystemSetting;
use App\Models\UserPerk;

/** Acciones de la persona sobre el mapa de una expedición. */
final class ExpeditionService
{
    public function __construct(
        private readonly Expedition $expeditions = new Expedition(),
        private readonly GameSession $sessions = new GameSession(),
        private readonly Scenario $scenarios = new Scenario(),
        private readonly Route $routes = new Route(),
        private readonly ExpeditionProgress $progress = new ExpeditionProgress(),
        private readonly ScenarioPlayService $play = new ScenarioPlayService(),
        private readonly ExpeditionMapBuilder $builder = new ExpeditionMapBuilder(),
    ) {}

    /** Si administración apaga este modo, las rutas se ven como lista. Lo ya empezado se puede terminar. */
    public static function enabled(): bool
    {
        return SystemSetting::get('gamification_expeditions_enabled', '1') === '1';
    }

    /** Empieza una expedición o devuelve la que ya está en curso. */
    public function start(int $userId, string $ficha, int $routeId): int
    {
        return Database::transaction(function () use ($userId, $ficha, $routeId): int {
            $this->expeditions->lockUser($userId);
            $active = $this->expeditions->findActiveId($userId, $routeId);
            if ($active !== null) {
                return $active;
            }

            $route = array_column($this->routes->listForLearnerByFicha($ficha), null, 'id')[$routeId] ?? null;
            if ($route === null || $route['mode'] !== 'expedicion') {
                throw new HttpException(404, 'Esta expedición no está disponible para tu ficha.');
            }
            if (!self::enabled()) {
                throw new UserMessageException('El modo Expedición está apagado por ahora. Puedes practicar los escenarios de esta ruta.');
            }
            $scenarios = $this->scenarios->listActiveByIds($route['scenario_ids']);
            if (count($scenarios) < ExpeditionRules::MIN_SCENARIOS) {
                throw new UserMessageException('Esta ruta aún no tiene casos suficientes para una expedición. Avísale a tu instructor.');
            }

            $perks = ExpeditionRules::newPerks(...(new UserPerk())->owned($userId));
            $stops = $this->builder->build($scenarios, $this->sessions->timesCompletedByScenario($userId), ExpeditionRules::pauses($perks));

            return $this->expeditions->create($userId, $routeId, [
                'stops' => array_map($this->withSkills(...), $stops),
                'pool' => array_map(intval(...), array_column($scenarios, 'id')),
            ], $perks, ExpeditionRules::CONFIDENCE);
        });
    }

    /** @return array<string, mixed> La expedición al día */
    public function open(int $userId, int $id): array
    {
        if ($this->progress->closeStop($userId, $id)) {
            (new SessionCompletionService())->award($userId);
        }
        Database::transaction(fn() => $this->repair($this->locked($userId, $id)));

        return $this->find($userId, $id);
    }

    /** Elige el camino de la parada actual. Devuelve true si el camino es un caso. */
    public function choose(int $userId, int $id, int $stopIndex, int $optionIndex): bool
    {
        return Database::transaction(function () use ($userId, $id, $stopIndex, $optionIndex): bool {
            $expedition = $this->active($userId, $id);
            $stop = $expedition['map']['stops'][$expedition['current_stop']];
            if ($stopIndex !== $expedition['current_stop'] || ($stop['chosen'] !== null && $stop['chosen'] !== $optionIndex)) {
                throw new HttpException(409, 'Ya elegiste otro camino. Vuelve al mapa para continuar.');
            }
            $option = $stop['options'][$optionIndex] ?? throw new HttpException(422, 'Elige uno de los caminos disponibles.');
            if ($stop['chosen'] !== null) {
                return $option['type'] === 'case'; // Es un envío repetido.
            }

            $stop['chosen'] = $optionIndex;
            if ($option['type'] === 'case') {
                $scenario = $this->scenarios->findActiveById((int) $option['scenario_id'])
                    ?? throw new HttpException(409, 'Este caso ya no está disponible. Vuelve al mapa para ver los caminos actualizados.');
                $stop['session_id'] = $this->play->createSession($userId, $scenario, $id);
            }
            $expedition['map']['stops'][$stopIndex] = $stop;
            $this->expeditions->save($expedition);

            return $option['type'] === 'case';
        });
    }

    /**
     * Partida en curso de la parada actual.
     *
     * @return array{session_id: int, scenario: array<string, mixed>, stop: int, stops: int}|null
     */
    public function currentCase(int $userId, int $id): ?array
    {
        $expedition = $this->find($userId, $id);
        $stop = $expedition['map']['stops'][$expedition['current_stop']];
        if ($expedition['status'] !== 'active' || $stop['session_id'] === null) {
            return null;
        }
        $session = $this->sessions->findByIdForUser((int) $stop['session_id'], $userId);
        if ($session === null || $session['status'] === 'completed') {
            return null;
        }

        return ['session_id' => (int) $session['id'], 'scenario' => [
            'title' => (string) $session['scenario_title'], 'description' => (string) $session['description'],
            'area' => (string) $session['area'], 'difficulty' => (string) $session['difficulty'],
            'short' => (bool) ($session['context']['extended'] ?? false),
        ], 'stop' => $expedition['current_stop'], 'stops' => count($expedition['map']['stops'])];
    }

    /**
     * Habilidad «Relevo»: cambia un caso de la parada actual por otro que no esté en el mapa.
     */
    public function swap(int $userId, int $id, int $stopIndex, int $optionIndex): void
    {
        Database::transaction(function () use ($userId, $id, $stopIndex, $optionIndex): void {
            $expedition = $this->active($userId, $id);
            $stop = $expedition['map']['stops'][$expedition['current_stop']];
            if ($stopIndex !== $expedition['current_stop'] || $stop['chosen'] !== null || !ExpeditionRules::canSwap($expedition['perks'])) {
                throw new HttpException(409, 'Ya no puedes cambiar este caso. Vuelve al mapa para continuar.');
            }
            if (($stop['options'][$optionIndex]['type'] ?? '') !== 'case') {
                throw new HttpException(422, 'Elige uno de los casos disponibles.');
            }
            $used = array_flip(array_column(array_merge(...array_column($expedition['map']['stops'], 'options')), 'scenario_id'));
            $free = array_values(array_filter($this->scenarios->listActiveByIds($expedition['map']['pool']), static fn(array $s): bool => !isset($used[(int) $s['id']])));
            $scenario = $this->builder->pick($free, $stop['level'], $this->sessions->timesCompletedByScenario($userId))
                ?? throw new UserMessageException('Esta ruta no tiene más casos para cambiar. Tu relevo sigue disponible.');

            $stop['options'][$optionIndex] = $this->withSkills(['options' => [ExpeditionMapBuilder::option($scenario)]])['options'][0];
            $expedition['map']['stops'][$stopIndex] = $stop;
            $expedition['perks']['uses']['relevo'] = 1;
            $this->expeditions->save($expedition);
        });
    }

    /**
     * Pista: la competencia que más pesa en la decisión, sin decir qué opción conviene. Pedirla dos veces no la gasta de nuevo.
     *
     * @return array{left: int, skill: string}
     */
    public function hint(int $userId, int $id, int $stepNumber): array
    {
        return Database::transaction(function () use ($userId, $id, $stepNumber): array {
            $expedition = $this->active($userId, $id);
            $index = $expedition['current_stop'];
            $sessionId = $expedition['map']['stops'][$index]['session_id'];
            $session = $sessionId === null ? null : $this->sessions->findByIdForUser((int) $sessionId, $userId);
            $step = $session === null || $session['status'] === 'completed' || (new Decision())->countBySession((int) $session['id']) !== $stepNumber - 1
                ? null
                : $session['context']['steps'][$stepNumber - 1] ?? null;
            if ($step === null) {
                throw new HttpException(409, 'Esta decisión ya quedó registrada.');
            }
            $stops = $expedition['map']['stops'];
            if (!isset($stops[$index]['hints'][$stepNumber])) {
                if (ExpeditionRules::hintsLeft($expedition['perks'], $stops, $index) === 0) {
                    throw new HttpException(422, 'No te quedan pistas en esta parte de la expedición.');
                }
                $stops[$index]['hints'][$stepNumber] = ScoreCalculator::mainSkill($step['options']);
                $expedition['map']['stops'] = $stops;
                $this->expeditions->save($expedition);
            }

            return ['left' => ExpeditionRules::hintsLeft($expedition['perks'], $stops, $index), 'skill' => label($stops[$index]['hints'][$stepNumber])];
        });
    }

    /** Termina la pausa de reflexión: recupera confianza y sigue el camino. */
    public function finishPause(int $userId, int $id, int $stopIndex): void
    {
        Database::transaction(function () use ($userId, $id, $stopIndex): void {
            $expedition = $this->active($userId, $id);
            $index = $expedition['current_stop'];
            $stop = $expedition['map']['stops'][$index];
            if ($stopIndex !== $index || $stop['chosen'] === null || $stop['options'][$stop['chosen']]['type'] !== 'pause') {
                return; // Es un envío repetido.
            }
            $expedition['confidence'] = ExpeditionRules::afterPause($expedition['confidence'], $expedition['perks']);
            $expedition['map']['stops'][$index]['result'] = ['confidence' => $expedition['confidence']];
            $this->expeditions->save(ExpeditionProgress::advance($expedition));
        });
    }

    /** Conserva la experiencia ganada y elimina el caso que quedó sin terminar. */
    public function abandon(int $userId, int $id): void
    {
        $this->progress->closeStop($userId, $id);
        Database::transaction(function () use ($userId, $id): void {
            $expedition = $this->locked($userId, $id);
            if ($expedition['status'] !== 'active') {
                return;
            }
            $sessionId = $expedition['map']['stops'][$expedition['current_stop']]['session_id'];
            if ($sessionId !== null) {
                $this->sessions->deleteForUser((int) $sessionId, $userId);
            }
            $this->expeditions->save([...$expedition, 'status' => 'abandoned']);
        });
    }

    /**
     * Decisiones de la expedición que tenían una alternativa mejor, de la más reciente a la más antigua.
     *
     * @param array<string, mixed> $expedition
     * @return list<array<string, mixed>>
     */
    public function lessons(array $expedition): array
    {
        $lessons = [];
        foreach (array_reverse($expedition['map']['stops']) as $stop) {
            $session = $stop['session_id'] === null ? null : $this->sessions->findByIdForUser((int) $stop['session_id'], (int) $expedition['user_id']);
            if ($session === null || $session['status'] !== 'completed') {
                continue;
            }
            $trail = $this->play->review($session, (new Decision())->listBySession((int) $session['id']))['trail'];
            foreach ($trail as $step) {
                if ($step['better'] !== null) {
                    $lessons[] = [...$step, 'case' => (string) $session['scenario_title']];
                }
            }
        }
        // Las desacertadas enseñan más que las aceptables.
        usort($lessons, static fn(array $a, array $b): int => ($b['type'] === 'bad') <=> ($a['type'] === 'bad'));

        return $lessons;
    }

    /**
     * Las que conviene conversar: hasta cinco de la expedición terminada más reciente.
     *
     * @param list<array<string, mixed>> $attempts De la más reciente a la más antigua
     * @return list<array<string, mixed>>
     */
    public function latestLessons(array $attempts): array
    {
        $finished = array_find($attempts, static fn(array $e): bool => in_array($e['status'], ['won', 'lost'], true));

        return $finished === null ? [] : array_slice($this->lessons($finished), 0, 5);
    }

    /** @return array<string, mixed> */
    private function find(int $userId, int $id): array
    {
        return $this->expeditions->findForUser($id, $userId) ?? throw new HttpException(404, 'No encontramos esta expedición.');
    }

    /** @return array<string, mixed> */
    private function locked(int $userId, int $id): array
    {
        return $this->expeditions->lockForUser($id, $userId) ?? throw new HttpException(404, 'No encontramos esta expedición.');
    }

    /** @return array<string, mixed> */
    private function active(int $userId, int $id): array
    {
        $expedition = $this->locked($userId, $id);

        return $expedition['status'] === 'active' ? $expedition : throw new HttpException(409, 'Esta expedición ya terminó.');
    }

    /**
     * Sustituye los casos de la parada actual que el instructor ocultó o eliminó.
     *
     * @param array<string, mixed> $expedition
     */
    private function repair(array $expedition): void
    {
        if ($expedition['status'] !== 'active') {
            return;
        }
        $index = $expedition['current_stop'];
        $original = $stop = $expedition['map']['stops'][$index];
        if ($stop['session_id'] !== null && $this->sessions->findByIdForUser((int) $stop['session_id'], $expedition['user_id']) === null) {
            // Al eliminar un caso se elimina también su partida.
            $stop['chosen'] = $stop['session_id'] = null;
        }
        if ($stop['chosen'] === null) {
            $available = array_column($this->scenarios->listActiveByIds($expedition['map']['pool']), null, 'id');
            $used = array_column(array_merge(...array_column($expedition['map']['stops'], 'options')), 'scenario_id');
            $options = [];
            foreach ($stop['options'] as $option) {
                if ($option['type'] === 'case' && !isset($available[$option['scenario_id']])) {
                    $free = array_values(array_diff_key($available, array_flip($used)));
                    $scenario = $this->builder->pick($free, $stop['level']);
                    if ($scenario === null) {
                        continue;
                    }
                    $used[] = (int) $scenario['id'];
                    $option = $this->withSkills(['options' => [ExpeditionMapBuilder::option($scenario)]])['options'][0];
                }
                $options[] = $option;
            }
            $stop['options'] = $options === [] ? [ExpeditionMapBuilder::PAUSE] : $options;
        }
        if ($stop !== $original) {
            $expedition['map']['stops'][$index] = $stop;
            $this->expeditions->save($expedition);
        }
    }

    /**
     * Añade a cada caso las competencias que practica.
     *
     * @param array<string, mixed> $stop
     * @return array<string, mixed>
     */
    private function withSkills(array $stop): array
    {
        foreach ($stop['options'] as $i => $option) {
            if ($option['type'] === 'case') {
                $scenario = $this->scenarios->findById((int) $option['scenario_id']);
                $stop['options'][$i]['skills'] = $scenario === null ? [] : ScenarioPlayService::skills($scenario);
            }
        }

        return $stop;
    }
}
