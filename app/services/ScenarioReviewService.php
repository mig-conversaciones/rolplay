<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Request;
use App\Core\UserMessageException;
use App\Core\Validator;
use App\Models\GameSession;
use App\Models\Program;
use App\Models\Scenario;

/**
 * Revisión, edición y aprobación de escenarios.
 *
 * Un escenario visible está activo. Uno oculto y sin aprobar es un borrador, y para mostrarlo hay que aprobarlo.
 */
final class ScenarioReviewService
{
    public const array AREAS = ['tecnologia', 'comercio', 'salud', 'industrial', 'agropecuario', 'general'];
    public const array DIFFICULTIES = ['basico', 'intermedio', 'avanzado'];
    public const array SKILLS = ['comunicacion', 'liderazgo', 'trabajo_equipo', 'toma_decisiones'];
    /** Con menos decisiones, la partida se completa con situaciones automáticas que nadie revisó. */
    public const int MIN_DECISIONS = 2;
    public const int MAX_DECISIONS = 12;
    public const int MAX_OPTIONS = 5;
    public const int MAX_SKILLS = 10;
    public const int MAX_POINTS = 20;

    public function __construct(
        private readonly Scenario $scenarios = new Scenario(),
        private readonly GameSession $sessions = new GameSession(),
    ) {}

    /**
     * Administración gestiona todos; quien enseña, los de sus programas.
     *
     * @param array{id: int, role: string} $user
     * @param array<string, mixed> $scenario
     */
    public static function canManage(array $user, array $scenario): bool
    {
        $programId = (int) ($scenario['program_id'] ?? 0);

        return $user['role'] === 'admin'
            || ($user['role'] === 'instructor' && $programId > 0 && (new Program())->findByIdForInstructor($programId, $user['id']) !== null);
    }

    /**
     * @param array<string, mixed> $scenario
     * @return array{0: string, 1: string} Texto y tono
     */
    public static function status(array $scenario): array
    {
        $approved = $scenario['approved_at'] !== null;

        return match (true) {
            (bool) $scenario['is_active'] => $approved ? ['Aprobado', 'good'] : ['Publicado sin revisar', 'warn'],
            $approved => ['Oculto', ''],
            default => ['Borrador', 'warn'],
        };
    }

    /**
     * Huella del contenido: permite saber si cambió entre que se leyó y se aprobó o guardó.
     *
     * @param array<string, mixed> $scenario
     */
    public static function revision(array $scenario): string
    {
        $content = array_map(static fn(string $key): mixed => $scenario[$key], ['title', 'description', 'area', 'difficulty', 'estimated_duration', 'steps']);

        return hash('sha256', json_encode($content, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /**
     * Separa las decisiones del cierre, igual que al empezar una partida.
     *
     * @param array<string, mixed> $scenario
     * @return array{decisions: list<array<string, mixed>>, closing: string}
     */
    public static function content(array $scenario): array
    {
        $decisions = [];
        $closing = '';
        foreach ($scenario['steps'] as $step) {
            if (count($step['options']) < 2) {
                $closing = $step['feedbackText'] !== '' ? $step['feedbackText'] : $step['text'];
                continue;
            }
            $decisions[] = $step;
        }

        return ['decisions' => $decisions, 'closing' => $closing];
    }

    /**
     * @param list<array<string, mixed>> $decisions
     * @return array{blocking: list<string>, warnings: list<string>}
     */
    public static function issues(array $decisions): array
    {
        $blocking = $warnings = [];
        if (count($decisions) < self::MIN_DECISIONS) {
            $blocking[] = 'Necesita al menos ' . self::MIN_DECISIONS . ' decisiones. Con menos, la partida se completa con situaciones automáticas que nadie ha revisado.';
        }
        foreach ($decisions as $index => $decision) {
            $number = $index + 1;
            $totals = array_map(static fn(array $o): int => (int) array_sum($o['scores']), $decision['options']);
            if (min($totals) === max($totals)) {
                $blocking[] = "En la decisión {$number}, todas las opciones suman lo mismo: ninguna funciona mejor que otra.";
            }
            $missing = count(array_filter($decision['options'], static fn(array $o): bool => $o['feedbackText'] === ''));
            if ($missing > 0) {
                $warnings[] = "En la decisión {$number}, " . ($missing === 1 ? 'una opción no tiene explicación' : "{$missing} opciones no tienen explicación") . '. El aprendiz verá un texto general.';
            }
        }

        return ['blocking' => $blocking, 'warnings' => $warnings];
    }

    /**
     * Datos del formulario de edición a partir del escenario guardado.
     *
     * @param array<string, mixed> $scenario
     * @return array<string, mixed>
     */
    public static function form(array $scenario): array
    {
        ['decisions' => $decisions, 'closing' => $closing] = self::content($scenario);
        $skills = [];
        foreach ($decisions as $decision) {
            foreach ($decision['options'] as $option) {
                $skills += array_flip(array_keys($option['scores']));
            }
        }
        $skills = $skills === [] ? self::SKILLS : array_map(strval(...), array_keys($skills));

        return [
            'title' => $scenario['title'],
            'description' => $scenario['description'],
            'area' => $scenario['area'],
            'difficulty' => $scenario['difficulty'],
            'estimated_duration' => $scenario['estimated_duration'] ?? 15,
            'skills' => $skills,
            'closing' => $closing,
            'decisions' => array_map(static fn(array $d): array => [
                'text' => $d['text'],
                'options' => array_map(static fn(array $o): array => [
                    'text' => $o['text'],
                    'feedbackText' => $o['feedbackText'],
                    'scores' => array_map(static fn(string $s): string => (string) ($o['scores'][$s] ?? ''), $skills),
                ], $d['options']),
            ], $decisions),
        ];
    }

    /**
     * Lee y valida lo enviado. Cada error queda con el nombre del campo que hay que corregir.
     *
     * @param array<mixed> $input
     * @return array{0: array<string, mixed>, 1: array<string, list<string>>}
     */
    public static function read(array $input): array
    {
        $line = static fn(mixed $v): string => trim(preg_replace('/\s+/u', ' ', Request::multiline($v)) ?? '');
        $skills = [];
        foreach (self::rows($input['skills'] ?? null) as $key => $name) {
            $name = SkillName::canonical($line($name));
            if ($name !== '' && !in_array($name, $skills, true)) {
                $skills[$key] = mb_substr($name, 0, 100);
            }
        }

        $data = [
            'title' => $line($input['title'] ?? ''),
            'description' => Request::multiline($input['description'] ?? ''),
            'area' => $line($input['area'] ?? ''),
            'difficulty' => $line($input['difficulty'] ?? ''),
            'estimated_duration' => $line($input['estimated_duration'] ?? ''),
            'skills' => array_values($skills),
            'closing' => Request::multiline($input['closing'] ?? ''),
            'decisions' => [],
        ];
        $errors = Validator::validate($data, [
            'title' => 'required|min:4|max:255', 'description' => 'required|min:10|max:2000', 'area' => 'required|max:100',
            'estimated_duration' => 'required|between:1,240', 'closing' => 'max:3000',
        ], ['area' => 'el área', 'estimated_duration' => 'la duración', 'closing' => 'el cierre']);
        if (!in_array($data['difficulty'], self::DIFFICULTIES, true)) {
            $errors['difficulty'][] = 'Elige una dificultad de la lista.';
        }

        foreach (array_values(self::rows($input['decisions'] ?? null)) as $i => $row) {
            $row = self::rows($row);
            $name = "decisions[{$i}]";
            $decision = ['text' => Request::multiline($row['text'] ?? ''), 'options' => []];
            $errors += self::textErrors("{$name}[text]", $decision['text'], 'la situación', 3000);
            foreach (array_values(self::rows($row['options'] ?? null)) as $j => $option) {
                $option = self::rows($option);
                $field = "{$name}[options][{$j}]";
                $scores = self::rows($option['scores'] ?? null);
                $values = array_map(static fn(int|string $key): string => $line($scores[$key] ?? ''), array_keys($skills));
                foreach ($values as $k => $value) {
                    if ($value !== '' && (preg_match('/^[+-]?\d{1,3}$/', $value) !== 1 || abs((int) $value) > self::MAX_POINTS)) {
                        $errors["{$field}[scores][{$k}]"][] = 'Entre -' . self::MAX_POINTS . ' y ' . self::MAX_POINTS . ', sin decimales.';
                    }
                }
                $answer = ['text' => Request::multiline($option['text'] ?? ''), 'feedbackText' => Request::multiline($option['feedbackText'] ?? ''), 'scores' => $values];
                $errors += self::textErrors("{$field}[text]", $answer['text'], 'la opción', 1000);
                if (mb_strlen($answer['feedbackText']) > 1000) {
                    $errors["{$field}[feedbackText]"][] = 'Usa máximo 1000 caracteres en la explicación.';
                }
                $decision['options'][] = $answer;
            }
            if (count($decision['options']) < 2 || count($decision['options']) > self::MAX_OPTIONS) {
                $errors["{$name}[text]"][] = 'Cada decisión necesita entre 2 y ' . self::MAX_OPTIONS . ' opciones.';
            }
            $data['decisions'][] = $decision;
        }
        if ($data['decisions'] === [] || count($data['decisions']) > self::MAX_DECISIONS) {
            $errors['decisions'][] = 'El caso debe tener entre 1 y ' . self::MAX_DECISIONS . ' decisiones.';
        }
        if ($skills === [] || count($skills) > self::MAX_SKILLS) {
            $errors['decisions'][] = 'El caso debe puntuar entre 1 y ' . self::MAX_SKILLS . ' competencias.';
        }

        return [$data, $errors];
    }

    /**
     * Guarda los cambios. En un caso ya publicado deben dejarlo listo para jugar.
     *
     * @param array<string, mixed> $data Resultado de read() sin errores
     */
    public function save(int $id, array $data, string $revision, int $userId): void
    {
        $steps = self::steps($data);
        Database::transaction(function () use ($id, $data, $steps, $revision, $userId): void {
            $current = $this->locked($id);
            if (!hash_equals(self::revision($current), $revision)) {
                throw new UserMessageException('Alguien cambió este caso mientras lo editabas. Tus cambios siguen aquí. Si guardas otra vez, reemplazarán los suyos.');
            }
            $blocking = self::issues(self::content(['steps' => $steps])['decisions'])['blocking'];
            if ((bool) $current['is_active'] && $blocking !== []) {
                throw new UserMessageException('Este caso está publicado y así no se puede jugar bien. ' . implode(' ', $blocking));
            }

            $this->sessions->freezeLegacyContent($id, $current['steps']);
            $this->scenarios->updateContent($id, [
                'title' => $data['title'], 'description' => $data['description'], 'area' => $data['area'], 'difficulty' => $data['difficulty'],
                'estimated_duration' => (int) $data['estimated_duration'], 'steps' => $steps,
            ]);
            // La aprobación queda a nombre de quien responde por el contenido actual.
            if ((bool) $current['is_active'] && $current['approved_at'] !== null) {
                $this->scenarios->approve($id, $userId);
            }
        });
    }

    public function approve(int $id, string $revision, int $userId): void
    {
        Database::transaction(function () use ($id, $revision, $userId): void {
            $current = $this->locked($id);
            if (!hash_equals(self::revision($current), $revision)) {
                throw new UserMessageException('El caso cambió después de que lo abriste. Léelo de nuevo antes de aprobarlo.');
            }
            $blocking = self::issues(self::content($current)['decisions'])['blocking'];
            if ($blocking !== []) {
                throw new UserMessageException('Todavía no se puede aprobar. ' . implode(' ', $blocking));
            }
            $this->scenarios->approve($id, $userId);
        });
    }

    /** @return array<string, mixed> */
    private function locked(int $id): array
    {
        return $this->scenarios->findById($id, lock: true) ?? throw new UserMessageException('Este caso ya no existe.');
    }

    /**
     * @param array<string, mixed> $data
     * @return list<array<string, mixed>>
     */
    private static function steps(array $data): array
    {
        $steps = [];
        foreach ($data['decisions'] as $decision) {
            $steps[] = ['id' => count($steps) + 1, 'text' => $decision['text'], 'feedbackText' => '', 'options' => array_map(static fn(array $o): array => [
                'text' => $o['text'],
                // Una casilla vacía no puntúa esa competencia.
                'scores' => array_map(intval(...), array_filter(array_combine($data['skills'], $o['scores']), static fn(string $v): bool => $v !== '')),
                'feedbackText' => $o['feedbackText'],
            ], $decision['options'])];
        }
        if ($data['closing'] !== '') {
            $steps[] = ['id' => count($steps) + 1, 'text' => 'Cierre', 'feedbackText' => $data['closing'], 'options' => []];
        }

        return $steps;
    }

    /** @return array<string, list<string>> */
    private static function textErrors(string $field, string $value, string $label, int $max): array
    {
        return Validator::validate([$field => $value], [$field => "required|max:{$max}"], [$field => $label]);
    }

    /** @return array<mixed> */
    private static function rows(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
