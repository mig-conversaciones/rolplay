<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Genera escenarios dinamicos backend de forma deterministica.
 * Mantiene el flujo operativo aun cuando no haya proveedor IA disponible.
 */
final class DynamicScenarioService
{
    private const int MAX_TRACKED_SKILLS = 5;
    private const int MAX_TEXT_LENGTH = 1200;

    /** Mezcla las opciones antes de guardarlas para que la posición no delate la mejor. */
    public static function shuffleOptions(array $stage): array
    {
        shuffle($stage['options']);

        return $stage;
    }

    /** Explicación de una decisión según la estrategia que representa. */
    public static function strategyFeedback(string $strategy): string
    {
        return match ($strategy) {
            'collaborative' => 'Reunir a las personas clave alinea expectativas y reparte responsabilidades antes de que el problema crezca.',
            'structured' => 'Ordenar la información y priorizar da estabilidad. Compártelo pronto con el equipo para que el plan no se quede en el papel.',
            'decisive' => 'Actúas a tiempo, con responsables claros y un punto de control que permite corregir.',
            'coaching' => 'Cerrar con retroalimentación concreta convierte lo ocurrido en aprendizaje y deja compromisos claros.',
            'reactive' => 'Improvisar sin validar impactos ni roles traslada la incertidumbre al equipo y aumenta los errores.',
            'avoidant' => 'Esperar a que la presión baje deja el problema sin responsable y reduce el margen para corregir.',
            'defensive' => 'Los mensajes ambiguos y las justificaciones debilitan la confianza y dejan los compromisos sin dueño.',
            default => '',
        };
    }

    /**
     * Paso adicional para escenarios guardados demasiado cortos.
     *
     * @param list<array{soft_skill_name: string, weight: int}> $skills
     * @param array<string, mixed>|null $generated Textos de la IA: "text" y tres opciones de mejor a peor
     * @return array{text: string, options: list<array<string, mixed>>}
     */
    public function buildExtraStep(int $number, string $title, array $skills, ?array $generated): array
    {
        $text = $this->normalizeText($generated['text'] ?? '', '');
        $options = $text === '' ? [] : $this->normalizeGeneratedOptions($generated['options'] ?? null, $this->extractTrackedSkillNames($skills));

        if ($options === []) {
            $program = ['title' => $title];
            $stage1 = $this->generateStage1($program, $skills);
            $stage = match (true) {
                $number <= 1 => $stage1,
                $number === 2 => $this->generateStage2($stage1, 0, $skills, $program),
                default => $this->generateStage3($stage1, $this->generateStage2($stage1, 0, $skills, $program), 0, 1, $skills, [], $program),
            };
            $text = $stage['situation'] ?? $stage['new_situation'] ?? $this->finalSituation($title);
            $options = $stage['options'];
        }

        return self::shuffleOptions([
            'text' => $text,
            'options' => array_map(static fn(array $o): array => [
                'text' => $o['text'],
                'scores' => $o['scores'],
                'feedbackText' => ($o['feedbackText'] ?? '') !== '' ? $o['feedbackText'] : self::strategyFeedback((string) $o['strategy']),
            ], $options),
        ]);
    }

    public function normalizeGeneratedStagePayload(?array $payload, int $stage, array $softSkills): ?array
    {
        if (!is_array($payload) || !in_array($stage, [2, 3], true)) {
            return null;
        }

        $skillNames = $this->extractTrackedSkillNames($softSkills);
        if ($skillNames === []) {
            return null;
        }

        $normalizedOptions = $this->normalizeGeneratedOptions($payload['options'] ?? null, $skillNames);
        if ($normalizedOptions === []) {
            return null;
        }

        if ($stage === 2) {
            return [
                'title' => $this->normalizeText($payload['title'] ?? '', 'Escalada de la situación'),
                'consequence' => $this->normalizeText(
                    $payload['consequence'] ?? '',
                    'Tu decisión inicial generó consecuencias visibles y obliga a reordenar el caso con menos margen de error.'
                ),
                'new_situation' => $this->normalizeText(
                    $payload['new_situation'] ?? '',
                    'La situación cambia de nuevo y ahora debes responder con claridad, criterio y capacidad de coordinación.'
                ),
                'question' => $this->normalizeText(
                    $payload['question'] ?? '',
                    '¿Cómo respondes ante este nuevo punto de tensión?'
                ),
                'options' => $normalizedOptions,
            ];
        }

        return [
            'title' => $this->normalizeText($payload['title'] ?? '', 'Cierre de la simulación'),
            'resolution' => $this->normalizeText(
                $payload['resolution'] ?? '',
                'El caso entra en su tramo final y tu última decisión definirá si logras un cierre profesional o una salida frágil.'
            ),
            'final_situation' => $this->normalizeText(
                $payload['final_situation'] ?? '',
                'Debes cerrar compromisos, ordenar el mensaje final y asegurar continuidad sin reabrir el conflicto.'
            ),
            'question' => $this->normalizeText(
                $payload['question'] ?? '',
                '¿Cómo haces el cierre final del caso?'
            ),
            'overall_feedback' => $this->normalizeText($payload['overall_feedback'] ?? '', ''),
            'options' => $normalizedOptions,
        ];
    }

    public function generateStage1(array $program, array $softSkills, ?string $focus = null): array
    {
        $trackedSkills = $this->prepareSkills($softSkills, $focus);
        $skillNames = $this->skillNames($trackedSkills);
        $focusNames = $this->focusSkillNames($trackedSkills, 1);

        $programTitle = $this->programTitle($program);
        $sector = $this->programSector($program);
        $skillSummary = $this->humanList($skillNames);
        $contextIntro = $this->pickVariant('stage1-context', $programTitle, [
            "Estás participando en una práctica aplicada del programa {$programTitle}. El escenario ocurre en un entorno del sector {$sector} y observará cómo respondes ante presión, coordinación y seguimiento sobre {$skillSummary}.",
            "Te integras a una simulación del programa {$programTitle} en un contexto del sector {$sector}. La escena pone a prueba {$skillSummary} mientras debes sostener operación, criterio y relación con otras personas.",
            "Inicias una experiencia inmersiva del programa {$programTitle} dentro del sector {$sector}. El caso fue construido para evaluar {$skillSummary} en una situación cambiante y con margen de error limitado.",
        ]);
        $situation = $this->pickVariant('stage1-situation', $programTitle, [
            'Al iniciar la jornada aparece un quiebre operativo: hay retrasos, mensajes cruzados y prioridades distintas entre las personas involucradas. Debes tomar una primera acción para recuperar control sin perder el foco del servicio y del equipo.',
            'En los primeros minutos surge una tensión inesperada: una entrega crítica se desordena, aparecen versiones distintas de la prioridad y el equipo espera una respuesta clara. Tu primera intervención marcará el tono del resto del caso.',
            'La actividad arranca con una alerta concreta: se mezclan urgencia, información incompleta y expectativas opuestas entre actores clave. Lo que hagas ahora puede estabilizar el entorno o amplificar la fricción.',
        ]);

        return [
            'title' => 'Simulación dinámica: ' . $programTitle,
            'context' => $contextIntro,
            'situation' => $situation,
            'question' => '¿Cuál es tu primera acción frente a la situación?',
            'focus_skills' => $focusNames,
            'options' => [
                $this->buildOption(
                    'Reunes a las personas clave, aclaras expectativas y acuerdas una respuesta inicial con responsabilidades visibles.',
                    'collaborative',
                    $skillNames,
                    $focusNames
                ),
                $this->buildOption(
                    'Ordenas la información disponible, priorizas riesgos y defines una secuencia corta de decisiones antes de actuar.',
                    'structured',
                    $skillNames,
                    $focusNames
                ),
                $this->buildOption(
                    'Esperas a que la presión baje y dejas la situación avanzar sin intervenir de inmediato.',
                    'avoidant',
                    $skillNames,
                    $focusNames
                ),
            ],
        ];
    }

    public function generateStage2(
        array $stage1Content,
        int $chosenOptionIndex,
        array $softSkills,
        array $program
    ): array {
        $trackedSkills = $this->prepareSkills($softSkills);
        $skillNames = $this->skillNames($trackedSkills);
        $focusNames = $this->focusSkillNames($trackedSkills, 2);

        $selectedOption = $this->resolveOption($stage1Content, $chosenOptionIndex);
        $strategy = (string) ($selectedOption['strategy'] ?? 'collaborative');
        $programTitle = $this->programTitle($program);

        $consequence = match ($strategy) {
            'collaborative' => $this->pickVariant('stage2-collaborative', $programTitle, [
                'Tu apertura inicial mejora la disposición del equipo, pero ahora todos esperan que conviertas esa alineacion en decisiones concretas.',
                'La conversación inicial reduce fricciones y gana adhesiones, aunque el equipo ahora necesita ver resultados y no solo buena disposición.',
                'Tu enfoque colaborativo baja la tensión del primer momento, pero deja sobre la mesa la exigencia de ordenar la siguiente jugada con rapidez.',
            ]),
            'structured' => $this->pickVariant('stage2-structured', $programTitle, [
                'Tu orden inicial reduce el ruido, aunque algunas personas perciben lentitud y necesitan una dirección más visible.',
                'La estructura que propusiste aclara prioridades, pero una parte del equipo siente que falta una señal más decidida para ejecutar.',
                'Tu lectura analítica da estabilidad, aunque la situación ahora exige mostrar liderazgo visible y no solo buen criterio.',
            ]),
            default => $this->pickVariant('stage2-reactive', $programTitle, [
                'La falta de acción temprana aumentó la tensión y ahora debes recuperar confianza mientras el tiempo corre en contra.',
                'La demora inicial generó dudas sobre el rumbo del caso, así que ahora necesitas reparar coordinación y credibilidad al mismo tiempo.',
                'El escenario se desordenó más de lo esperado tras la primera respuesta y el margen para corregir se redujo de forma evidente.',
            ]),
        };

        $newSituation = $this->pickVariant('stage2-situation', $programTitle, [
            "A mitad del ejercicio en {$programTitle}, surge una nueva presión: un compromiso externo cambia el plazo y el equipo debe reorganizar recursos con información incompleta.",
            "Mientras avanzas en {$programTitle}, aparece un cambio fuera de control: una condición externa altera el plazo, tensiona recursos y obliga a reacomodar prioridades casi en tiempo real.",
            "El caso escala en {$programTitle}: una exigencia inesperada cambia la ventana de respuesta y deja al equipo trabajando con menos certeza y más presión.",
        ]);

        return [
            'title' => 'Ajuste de la situación',
            'consequence' => $consequence,
            'new_situation' => $newSituation,
            'question' => '¿Cómo sostienes la operación ahora que el escenario cambió?',
            'focus_skills' => $focusNames,
            'options' => [
                $this->buildOption(
                    'Redistribuyes tareas con el equipo, verificas entendimiento y confirmas un punto de control inmediato.',
                    'decisive',
                    $skillNames,
                    $focusNames
                ),
                $this->buildOption(
                    'Defines un plan corto con criterios de prioridad, escalas solo lo necesario y documentas los acuerdos.',
                    'structured',
                    $skillNames,
                    $focusNames
                ),
                $this->buildOption(
                    'Improvisas cambios sin validar impactos ni roles, confiando en que el equipo se acomodara sobre la marcha.',
                    'reactive',
                    $skillNames,
                    $focusNames
                ),
            ],
        ];
    }

    public function generateStage3(
        array $stage1Content,
        array $stage2Content,
        int $stage1Choice,
        int $stage2Choice,
        array $softSkills,
        array $accumulatedScores,
        array $program
    ): array {
        $trackedSkills = $this->prepareSkills($softSkills);
        $skillNames = $this->skillNames($trackedSkills);
        $focusNames = $this->focusSkillNames($trackedSkills, 3);

        $stage1Strategy = (string) ($this->resolveOption($stage1Content, $stage1Choice)['strategy'] ?? 'collaborative');
        $stage2Strategy = (string) ($this->resolveOption($stage2Content, $stage2Choice)['strategy'] ?? 'structured');
        $programTitle = $this->programTitle($program);

        $currentLevel = $this->scoreBand($accumulatedScores, $skillNames);
        $resolution = match ($currentLevel) {
            'strong' => $this->pickVariant('stage3-strong', $programTitle, [
                "Llegas al tramo final de {$programTitle} con una base de trabajo estable. Tu reto ya no es apagar incendios, sino cerrar con criterio y sostener la confianza ganada.",
                "En la recta final de {$programTitle} llegas con el caso bajo control. El cierre debe consolidar aprendizajes y dejar una salida profesional, no solo correcta.",
                "Has construido un cierre favorable en {$programTitle}. Ahora importa demostrar madurez para convertir una buena gestión en una conclusión clara y sostenible.",
            ]),
            'steady' => $this->pickVariant('stage3-steady', $programTitle, [
                "Llegas al tramo final de {$programTitle} con avances visibles, pero aún quedan tensiones por resolver antes de cerrar la simulación.",
                "En el cierre de {$programTitle} hay progreso, pero también cabos sueltos. La última decisión definirá si el caso termina en recuperación sólida o en aprendizaje parcial.",
                "Tu recorrido en {$programTitle} mantiene el caso vivo y encaminado, aunque todavía no completamente estabilizado. El desenlace sigue abierto.",
            ]),
            default => $this->pickVariant('stage3-fragile', $programTitle, [
                "Llegas al tramo final de {$programTitle} con desgaste acumulado. El cierre puede ayudarte a recuperar control o profundizar los puntos débiles del proceso.",
                "El cierre de {$programTitle} te encuentra con tensión acumulada y margen corto. La última respuesta debe reparar confianza y dejar claridad operativa.",
                "En la parte final de {$programTitle} el caso sigue frágil. Una mala última decisión consolidaría el deterioro; una buena puede rescatar el aprendizaje principal.",
            ]),
        };

        $finalSituation = $this->finalSituation($programTitle);
        $journeySummary = "Hasta ahora tu recorrido fue {$this->strategyLabel($stage1Strategy)} y luego {$this->strategyLabel($stage2Strategy)}.";

        return [
            'title' => 'Cierre de la simulación',
            'resolution' => $resolution,
            'final_situation' => $finalSituation . ' ' . $journeySummary,
            'question' => '¿Cómo realizas el cierre final?',
            'focus_skills' => $focusNames,
            'options' => [
                $this->buildOption(
                    'Cierras con retroalimentación concreta, confirmas responsables y dejas seguimiento acordado con el equipo.',
                    'coaching',
                    $skillNames,
                    $focusNames
                ),
                $this->buildOption(
                    'Priorizas el resultado final, documentas decisiones y aseguras un plan breve de verificacion.',
                    'decisive',
                    $skillNames,
                    $focusNames
                ),
                $this->buildOption(
                    'Das el cierre con mensajes ambiguos, justificas lo ocurrido y evitas revisar aprendizajes o compromisos.',
                    'defensive',
                    $skillNames,
                    $focusNames
                ),
            ],
            'overall_feedback' => '',
        ];
    }

    public function buildOverallFeedback(array $program, array $softSkills, array $accumulatedScores): string
    {
        $trackedSkills = $this->prepareSkills($softSkills);
        $skillNames = $this->skillNames($trackedSkills);

        $trackedScores = [];
        foreach ($skillNames as $skillName) {
            $trackedScores[$skillName] = (int) ($accumulatedScores[$skillName] ?? 0);
        }

        if ($trackedScores === []) {
            return 'No fue posible consolidar retroalimentación porque no se encontraron soft skills válidas para la sesión.';
        }

        arsort($trackedScores);
        $strongestSkill = (string) array_key_first($trackedScores);
        $strongestScore = (int) current($trackedScores);

        asort($trackedScores);
        $weakestSkill = (string) array_key_first($trackedScores);
        $weakestScore = (int) current($trackedScores);

        $programTitle = $this->programTitle($program);
        $totalScore = array_sum($trackedScores);

        $opening = match (true) {
            $totalScore >= 18 => "En la simulación de {$programTitle} lograste un cierre sólido y consistente.",
            $totalScore >= 8 => "En la simulación de {$programTitle} mostraste una base de respuesta funcional, aunque todavía hay margen claro de mejora.",
            default => "En la simulación de {$programTitle} aparecieron alertas que conviene trabajar antes de una situación real de mayor presión.",
        };

        $strongText = "Tu punto más fuerte fue {$strongestSkill}, donde sostuviste decisiones con un impacto acumulado de {$strongestScore} puntos.";
        $weakText = "La principal oportunidad de mejora estuvo en {$weakestSkill}, que termino con {$weakestScore} puntos.";
        $recommendation = $this->recommendationForSkill($trackedSkills, $weakestSkill);

        return trim($opening . ' ' . $strongText . ' ' . $weakText . ' ' . $recommendation);
    }

    private function finalSituation(string $programTitle): string
    {
        return $this->pickVariant('stage3-situation', $programTitle, [
            'Antes de terminar, debes dejar una decisión final clara: cerrar compromisos, alinear aprendizajes y asegurar continuidad sin generar más fricción.',
            'Antes del cierre formal necesitas definir una salida profesional: confirmar compromisos, ordenar mensajes finales y evitar que la tensión reaparezca apenas termine la simulación.',
            'El último momento del caso exige una respuesta completa: sintetizar lo ocurrido, fijar seguimiento y proteger la continuidad del trabajo sin abrir un nuevo conflicto.',
        ]);
    }

    private function prepareSkills(array $softSkills, ?string $focus = null): array
    {
        $normalized = [];
        foreach ($softSkills as $skill) {
            $name = trim((string) ($skill['soft_skill_name'] ?? $skill['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $skill['soft_skill_name'] = $name;
            $skill['weight'] = (float) ($skill['weight'] ?? 0);
            $normalized[] = $skill;
        }

        if ($normalized === []) {
            throw new RuntimeException('No hay soft skills disponibles para generar el escenario dinámico.');
        }

        usort($normalized, function (array $left, array $right) use ($focus): int {
            $focusName = trim((string) $focus);
            if ($focusName !== '') {
                $leftMatch = strcasecmp((string) $left['soft_skill_name'], $focusName) === 0 ? 1 : 0;
                $rightMatch = strcasecmp((string) $right['soft_skill_name'], $focusName) === 0 ? 1 : 0;
                if ($leftMatch !== $rightMatch) {
                    return $rightMatch <=> $leftMatch;
                }
            }

            return ((float) $right['weight']) <=> ((float) $left['weight']);
        });

        return array_slice($normalized, 0, self::MAX_TRACKED_SKILLS);
    }

    private function focusSkillNames(array $trackedSkills, int $stage): array
    {
        $names = $this->skillNames($trackedSkills);
        if ($names === []) {
            return [];
        }

        return match ($stage) {
            1 => array_values(array_unique(array_slice($names, 0, min(2, count($names))))),
            2 => array_values(array_unique(array_filter([
                $names[1] ?? $names[0] ?? null,
                $names[2] ?? $names[0] ?? null,
            ]))),
            default => array_values(array_unique(array_filter([
                $names[3] ?? $names[0] ?? null,
                $names[4] ?? $names[1] ?? $names[0] ?? null,
            ]))),
        };
    }

    private function skillNames(array $skills): array
    {
        return array_values(array_map(
            static fn(array $skill): string => (string) ($skill['soft_skill_name'] ?? ''),
            $skills
        ));
    }

    private function buildOption(string $text, string $strategy, array $skillNames, array $focusNames): array
    {
        return [
            'text' => $text,
            'strategy' => $strategy,
            'scores' => $this->buildScoreMap($strategy, $skillNames, $focusNames),
        ];
    }

    private function buildScoreMap(string $strategy, array $skillNames, array $focusNames): array
    {
        if ($skillNames === []) {
            throw new RuntimeException('No hay soft skills suficientes para construir puntajes.');
        }

        $primary = $focusNames[0] ?? $skillNames[0];
        $secondary = $focusNames[1] ?? $primary;

        $scores = [];
        foreach ($skillNames as $skillName) {
            $scores[$skillName] = $this->scoreForSkill($strategy, $skillName, $primary, $secondary);
        }

        return $scores;
    }

    private function extractTrackedSkillNames(array $softSkills): array
    {
        return $this->skillNames($this->prepareSkills($softSkills));
    }

    private function normalizeGeneratedOptions(mixed $options, array $skillNames): array
    {
        if (!is_array($options) || $skillNames === []) {
            return [];
        }

        $normalized = [];
        $candidates = array_slice(array_values($options), 0, 3);

        foreach ($candidates as $index => $option) {
            if (!is_array($option)) {
                continue;
            }

            $text = $this->normalizeText($option['text'] ?? '', '');
            if ($text === '') {
                continue;
            }

            $normalized[] = $this->generatedOption($text, $skillNames, (int) $index, $option['feedbackText'] ?? '');
        }

        while (count($normalized) < 3) {
            $index = count($normalized);
            $fallbackText = match ($index) {
                0 => 'Alineas al equipo, clarificas responsables y ejecutas con seguimiento inmediato.',
                1 => 'Resuelves lo urgente con una salida parcial, aunque dejas riesgos abiertos.',
                default => 'Actúas de forma improvisada y dejas al equipo sin una dirección clara.',
            };
            $normalized[] = $this->generatedOption($fallbackText, $skillNames, $index, '');
        }

        return $normalized;
    }

    /**
     * El orden de las opciones es fijo (fuerte, equilibrada, débil) y define el puntaje:
     * los valores que envíe el navegador se ignoran.
     */
    private function generatedOption(string $text, array $skillNames, int $index, mixed $feedback): array
    {
        return [
            'text' => $text,
            'strategy' => ['decisive', 'structured', 'reactive'][$index] ?? 'reactive',
            'scores' => $this->fallbackGeneratedScores($skillNames, $index),
            'feedbackText' => $this->normalizeText($feedback, ''),
        ];
    }

    private function fallbackGeneratedScores(array $skillNames, int $optionIndex): array
    {
        $scores = [];
        foreach ($skillNames as $index => $skillName) {
            if ($optionIndex === 0) {
                $scores[$skillName] = $index === 0 ? 2 : 1;
            } elseif ($optionIndex === 1) {
                $scores[$skillName] = $index === 0 ? 1 : 0;
            } else {
                $scores[$skillName] = $index === 0 ? -2 : -1;
            }
        }

        return $scores;
    }

    private function normalizeText(mixed $value, string $fallback): string
    {
        $text = is_scalar($value) ? trim(mb_scrub((string) $value, 'UTF-8')) : '';
        if ($text === '') {
            return $fallback;
        }
        $text = mb_substr($text, 0, self::MAX_TEXT_LENGTH);

        $text = str_replace(["\r\n", "\r", "\n"], ' ', $text);
        $text = preg_replace('/```(?:json)?/i', ' ', $text) ?? $text;
        $text = preg_replace('/\s+/', ' ', $text) ?? $text;

        return trim($text) !== '' ? trim($text) : $fallback;
    }

    private function scoreForSkill(string $strategy, string $skillName, string $primary, string $secondary): int
    {
        $isPrimary = $skillName === $primary;
        $isSecondary = $skillName === $secondary && $secondary !== $primary;

        return match ($strategy) {
            'collaborative' => $isPrimary ? 3 : ($isSecondary ? 2 : 1),
            'structured' => $isPrimary ? 2 : ($isSecondary ? 3 : 1),
            'decisive' => $isPrimary ? 3 : ($isSecondary ? 2 : 1),
            'coaching' => $isPrimary ? 2 : ($isSecondary ? 2 : 1),
            'reactive' => $isPrimary ? -2 : ($isSecondary ? -1 : 0),
            'avoidant' => $isPrimary ? -2 : ($isSecondary ? -2 : -1),
            'defensive' => $isPrimary ? -3 : ($isSecondary ? -2 : -1),
            default => 0,
        };
    }

    private function resolveOption(array $stageContent, int $optionIndex): array
    {
        $options = $stageContent['options'] ?? [];
        if (!isset($options[$optionIndex]) || !is_array($options[$optionIndex])) {
            throw new RuntimeException('La opción seleccionada no existe para la etapa actual.');
        }

        return $options[$optionIndex];
    }

    private function scoreBand(array $accumulatedScores, array $trackedSkillNames): string
    {
        $total = 0;
        foreach ($trackedSkillNames as $skillName) {
            $total += (int) ($accumulatedScores[$skillName] ?? 0);
        }

        if ($total >= 10) {
            return 'strong';
        }

        if ($total >= 3) {
            return 'steady';
        }

        return 'fragile';
    }

    private function strategyLabel(string $strategy): string
    {
        return match ($strategy) {
            'collaborative' => 'colaborativo',
            'structured' => 'estructurado',
            'decisive' => 'resolutivo',
            'coaching' => 'orientado al aprendizaje',
            'reactive' => 'reactivo',
            'avoidant' => 'evasivo',
            'defensive' => 'defensivo',
            default => 'mixto',
        };
    }

    private function recommendationForSkill(array $trackedSkills, string $skillName): string
    {
        foreach ($trackedSkills as $skill) {
            if ((string) ($skill['soft_skill_name'] ?? '') !== $skillName) {
                continue;
            }

            $description = trim((string) ($skill['description'] ?? ''));
            if ($description !== '') {
                return 'Para mejorar, conviene practicar esta habilidad con foco en: ' . $description . '.';
            }

            $criteria = $skill['criteria_json'] ?? [];
            if (is_array($criteria) && $criteria !== []) {
                $firstCriterion = trim((string) (reset($criteria) ?: ''));
                if ($firstCriterion !== '') {
                    return 'Una acción concreta de mejora es reforzar: ' . $firstCriterion . '.';
                }
            }

            break;
        }

        return 'La recomendación principal es revisar tu forma de anticipar riesgos, comunicar decisiones y cerrar compromisos medibles.';
    }

    private function humanList(array $values): string
    {
        $values = array_values(array_filter(array_map('trim', $values), static fn(string $value): bool => $value !== ''));
        if ($values === []) {
            return 'habilidades blandas clave';
        }

        if (count($values) === 1) {
            return $values[0];
        }

        if (count($values) === 2) {
            return $values[0] . ' y ' . $values[1];
        }

        $last = array_pop($values);
        return implode(', ', $values) . ' y ' . $last;
    }

    private function programTitle(array $program): string
    {
        $title = trim((string) ($program['title'] ?? 'Programa sin título'));
        return $title !== '' ? $title : 'Programa sin título';
    }

    private function programSector(array $program): string
    {
        $sector = trim((string) ($program['sector'] ?? 'servicios'));
        return $sector !== '' ? mb_strtolower(label($sector)) : 'servicios';
    }

    private function pickVariant(string $slot, string $signature, array $variants): string
    {
        if ($variants === []) {
            throw new RuntimeException('No hay variantes narrativas configuradas para ' . $slot . '.');
        }

        $hash = crc32($slot . '|' . $signature);
        $index = (int) ($hash % count($variants));
        return $variants[$index];
    }
}
