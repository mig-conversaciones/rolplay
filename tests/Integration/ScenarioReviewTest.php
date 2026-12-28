<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\UserMessageException;
use App\Models\Decision;
use App\Models\GameSession;
use App\Models\Scenario;
use App\Services\ScenarioPlayService;
use App\Services\ScenarioReviewService as Review;
use Tests\DatabaseTestCase;

final class ScenarioReviewTest extends DatabaseTestCase
{
    public function testUnCasoGeneradoNaceComoBorrador(): void
    {
        $instructor = $this->createUser(['role' => 'instructor']);
        $id = (new Scenario())->createFromAI($this->createProgram($instructor), [
            'title' => 'Nuevo', 'description' => 'Descripción', 'area' => 'salud', 'difficulty' => 'basico', 'steps' => self::steps(),
        ]);
        $scenario = $this->scenario($id);

        self::assertSame('Borrador', Review::status($scenario)[0]);
        self::assertNull((new Scenario())->findActiveById($id));
        self::assertNotContains($id, array_map(intval(...), array_column((new Scenario())->listActive(), 'id')));

        (new Review())->approve($id, Review::revision($scenario), $instructor);
        $scenario = $this->scenario($id);
        self::assertSame('Aprobado', Review::status($scenario)[0]);
        self::assertSame($instructor, (int) $scenario['approved_by']);
        self::assertNotNull((new Scenario())->findActiveById($id));
    }

    public function testLoPublicadoAntesSigueVisibleYSeMarcaSinRevisar(): void
    {
        $id = $this->createScenario();
        self::assertSame('Publicado sin revisar', Review::status($this->scenario($id))[0]);
        self::assertNotNull((new Scenario())->findActiveById($id));
    }

    public function testNoSeApruebaUnCasoIncompleto(): void
    {
        $same = ['text' => 'Igual', 'options' => [['text' => 'A', 'scores' => ['liderazgo' => 5]], ['text' => 'B', 'scores' => ['comunicacion' => 5]]]];
        foreach ([[self::steps()[0]], [self::steps()[0], $same]] as $steps) {
            $id = $this->createScenario($steps);
            $scenario = $this->scenario($id);
            self::assertNotSame([], Review::issues(Review::content($scenario)['decisions'])['blocking']);
            try {
                (new Review())->approve($id, Review::revision($scenario), $this->createUser(['role' => 'admin']));
                self::fail('Aprobó un caso incompleto.');
            } catch (UserMessageException) {
                self::assertNull($this->scenario($id)['approved_at']);
            }
        }
    }

    public function testGuardarSinCambiosConservaElContenido(): void
    {
        $id = $this->createScenario([...self::steps(), ['text' => 'Fin', 'feedbackText' => "Escuchar primero.\nLuego decidir.", 'options' => []]]);
        $before = $this->scenario($id);
        [$data, $errors] = Review::read($this->input($before));
        self::assertSame([], $errors);
        (new Review())->save($id, $data, Review::revision($before), $this->createUser(['role' => 'admin']));

        self::assertSame(Review::content($before), Review::content($this->scenario($id)));
        self::assertNull($this->scenario($id)['approved_at']);
    }

    public function testEditarNoCambiaLoYaJugado(): void
    {
        $user = $this->createUser();
        $id = $this->createScenario();
        $play = new ScenarioPlayService();
        $state = $play->start($user, $id);
        // Partida de la versión anterior: no guardaba el contenido.
        $old = (new GameSession())->create(['user_id' => $user, 'scenario_id' => $id, 'status' => 'completed']);
        (new Decision())->create(['session_id' => $old, 'stage' => 1, 'step_number' => 1, 'option_chosen' => 0, 'scores_impact' => ['comunicacion' => 10], 'feedback_type' => 'good']);

        $before = $this->scenario($id);
        $input = $this->input($before);
        $input['decisions'] = array_slice($input['decisions'], 1);
        $input['decisions'][0]['text'] = 'Otra situación';
        [$data] = Review::read($input);
        (new Review())->save($id, $data, Review::revision($before), $this->createUser(['role' => 'admin']));

        self::assertSame('Otra situación', $this->scenario($id)['steps'][0]['text']);
        self::assertSame('Situación 1', $play->currentState($user, $state['session_id'])['step']['text']);
        $sessions = new GameSession();
        $session = $sessions->findByIdForUser($old, $user);
        self::assertNotNull($session);
        self::assertSame('Situación 1', $play->review($session, (new Decision())->listBySession($old))['trail'][0]['text']);
    }

    public function testLaAprobacionQuedaANombreDeQuienHizoElUltimoCambio(): void
    {
        [$first, $second] = [$this->createUser(['role' => 'admin']), $this->createUser(['role' => 'admin'])];
        $id = $this->createScenario();
        $review = new Review();
        $review->approve($id, Review::revision($this->scenario($id)), $first);
        $scenario = $this->scenario($id);
        [$data] = Review::read([...$this->input($scenario), 'title' => 'Título corregido']);
        $review->save($id, $data, Review::revision($scenario), $second);
        self::assertSame($second, (int) $this->scenario($id)['approved_by']);

        // La revisión anterior ya no sirve, ni un caso publicado puede quedar con una sola decisión.
        foreach ([[$data, Review::revision($scenario)], [[...$data, 'decisions' => array_slice($data['decisions'], 0, 1)], Review::revision($this->scenario($id))]] as [$change, $revision]) {
            try {
                $review->save($id, $change, $revision, $first);
                self::fail('Guardó un cambio que debía rechazar.');
            } catch (UserMessageException) {
                self::assertCount(3, $this->scenario($id)['steps']);
            }
        }
    }

    public function testCadaErrorSenalaSuCampo(): void
    {
        $input = $this->input($this->scenario($this->createScenario()));
        $input['decisions'][1]['text'] = '';
        $input['decisions'][1]['options'][0]['scores'][0] = '21';
        $input['decisions'][1]['options'][1]['scores'][0] = '1.5';
        $input['decisions'][2]['options'] = array_slice($input['decisions'][2]['options'], 0, 1);
        [, $errors] = Review::read($input);
        self::assertEqualsCanonicalizing(
            ['decisions[1][text]', 'decisions[1][options][0][scores][0]', 'decisions[1][options][1][scores][0]', 'decisions[2][text]'],
            array_keys($errors),
        );
        foreach ([[], ['decisions' => 'x', 'skills' => 'y'], ['decisions' => ['x', ['options' => 'z']], 'title' => ['a']]] as $broken) {
            self::assertNotSame([], Review::read($broken)[1]);
        }
    }

    public function testUnaCompetenciaNuevaUsaSuClaveComun(): void
    {
        $input = $this->input($this->scenario($this->createScenario()));
        $input['skills'][107] = 'Trabajo en equipo';
        $input['decisions'][0]['options'][2]['scores'][107] = '-4';
        [$data, $errors] = Review::read($input);
        self::assertSame([], $errors);
        self::assertSame('trabajo_equipo', $data['skills'][2]);
        self::assertSame('-4', $data['decisions'][0]['options'][2]['scores'][2]);
    }

    /** @return array<string, mixed> */
    private function scenario(int $id): array
    {
        $scenario = (new Scenario())->findById($id);
        self::assertNotNull($scenario);

        return $scenario;
    }

    /**
     * @param array<string, mixed> $scenario
     * @return array<string, mixed> Lo que enviaría el formulario
     */
    private function input(array $scenario): array
    {
        return [...Review::form($scenario), 'title' => 'Escenario de prueba', 'description' => 'Descripción', 'estimated_duration' => '15'];
    }
}
