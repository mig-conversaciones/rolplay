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
    private const MAX_TRACKED_SKILLS = 5;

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
                'title' => $this->normalizeText($payload['title'] ?? '', 'Escalada de la situacion'),
                'consequence' => $this->normalizeText(
                    $payload['consequence'] ?? '',
                    'Tu decision inicial genero consecuencias visibles y obliga a reordenar el caso con menos margen de error.'
                ),
                'new_situation' => $this->normalizeText(
                    $payload['new_situation'] ?? '',
                    'La situacion cambia de nuevo y ahora debes responder con claridad, criterio y capacidad de coordinacion.'
                ),
                'question' => $this->normalizeText(
                    $payload['question'] ?? '',
                    'Como respondes ante este nuevo punto de tension?'
                ),
                'options' => $normalizedOptions,
            ];
        }

        return [
            'title' => $this->normalizeText($payload['title'] ?? '', 'Cierre de la simulacion'),
            'resolution' => $this->normalizeText(
                $payload['resolution'] ?? '',
                'El caso entra en su tramo final y tu ultima decision definira si logras un cierre profesional o una salida fragil.'
            ),
            'final_situation' => $this->normalizeText(
                $payload['final_situation'] ?? '',
                'Debes cerrar compromisos, ordenar el mensaje final y asegurar continuidad sin reabrir el conflicto.'
            ),
            'question' => $this->normalizeText(
                $payload['question'] ?? '',
                'Como haces el cierre final del caso?'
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
            "Estas participando en una practica aplicada del programa {$programTitle}. El escenario ocurre en un entorno del sector {$sector} y observara como respondes ante presion, coordinacion y seguimiento sobre {$skillSummary}.",
            "Te integras a una simulacion del programa {$programTitle} en un contexto del sector {$sector}. La escena pone a prueba {$skillSummary} mientras debes sostener operacion, criterio y relacion con otras personas.",
            "Inicias una experiencia inmersiva del programa {$programTitle} dentro del sector {$sector}. El caso fue construido para evaluar {$skillSummary} en una situacion cambiante y con margen de error limitado.",
        ]);
        $situation = $this->pickVariant('stage1-situation', $programTitle, [
            'Al iniciar la jornada aparece un quiebre operativo: hay retrasos, mensajes cruzados y prioridades distintas entre las personas involucradas. Debes tomar una primera accion para recuperar control sin perder el foco del servicio y del equipo.',
            'En los primeros minutos surge una tension inesperada: una entrega critica se desordena, aparecen versiones distintas de la prioridad y el equipo espera una respuesta clara. Tu primera intervencion marcara el tono del resto del caso.',
            'La actividad arranca con una alerta concreta: se mezclan urgencia, informacion incompleta y expectativas opuestas entre actores clave. Lo que hagas ahora puede estabilizar el entorno o amplificar la friccion.',
        ]);

        return [
            'title' => 'Simulacion dinamica: ' . $programTitle,
            'context' => $contextIntro,
            'situation' => $situation,
            'question' => '¿Cual es tu primera accion frente a la situacion?',
            'focus_skills' => $focusNames,
            'options' => [
                $this->buildOption(
                    'Reunes a las personas clave, aclaras expectativas y acuerdas una respuesta inicial con responsabilidades visibles.',
                    'collaborative',
                    $skillNames,
                    $focusNames
                ),
                $this->buildOption(
                    'Ordenas la informacion disponible, priorizas riesgos y defines una secuencia corta de decisiones antes de actuar.',
                    'structured',
                    $skillNames,
                    $focusNames
                ),
                $this->buildOption(
                    'Esperas a que la presion baje y dejas la situacion avanzar sin intervenir de inmediato.',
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
                'Tu apertura inicial mejora la disposicion del equipo, pero ahora todos esperan que conviertas esa alineacion en decisiones concretas.',
                'La conversacion inicial reduce fricciones y gana adhesiones, aunque el equipo ahora necesita ver resultados y no solo buena disposicion.',
                'Tu enfoque colaborativo baja la tension del primer momento, pero deja sobre la mesa la exigencia de ordenar la siguiente jugada con rapidez.',
            ]),
            'structured' => $this->pickVariant('stage2-structured', $programTitle, [
                'Tu orden inicial reduce el ruido, aunque algunas personas perciben lentitud y necesitan una direccion mas visible.',
                'La estructura que propusiste aclara prioridades, pero una parte del equipo siente que falta una senal mas decidida para ejecutar.',
                'Tu lectura analitica da estabilidad, aunque la situacion ahora exige mostrar liderazgo visible y no solo buen criterio.',
            ]),
            default => $this->pickVariant('stage2-reactive', $programTitle, [
                'La falta de accion temprana aumento la tension y ahora debes recuperar confianza mientras el tiempo corre en contra.',
                'La demora inicial genero dudas sobre el rumbo del caso, asi que ahora necesitas reparar coordinacion y credibilidad al mismo tiempo.',
                'El escenario se desordeno mas de lo esperado tras la primera respuesta y el margen para corregir se redujo de forma evidente.',
            ]),
        };

        $newSituation = $this->pickVariant('stage2-situation', $programTitle, [
            "A mitad del ejercicio en {$programTitle}, surge una nueva presion: un compromiso externo cambia el plazo y el equipo debe reorganizar recursos con informacion incompleta.",
            "Mientras avanzas en {$programTitle}, aparece un cambio fuera de control: una condicion externa altera el plazo, tensiona recursos y obliga a reacomodar prioridades casi en tiempo real.",
            "El caso escala en {$programTitle}: una exigencia inesperada cambia la ventana de respuesta y deja al equipo trabajando con menos certeza y mas presion.",
        ]);

        return [
            'title' => 'Ajuste de la situacion',
            'consequence' => $consequence,
            'new_situation' => $newSituation,
            'question' => '¿Como sostienes la operacion ahora que el escenario cambio?',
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
                "Has construido un cierre favorable en {$programTitle}. Ahora importa demostrar madurez para convertir una buena gestion en una conclusion clara y sostenible.",
            ]),
            'steady' => $this->pickVariant('stage3-steady', $programTitle, [
                "Llegas al tramo final de {$programTitle} con avances visibles, pero aun quedan tensiones por resolver antes de cerrar la simulacion.",
                "En el cierre de {$programTitle} hay progreso, pero tambien cabos sueltos. La ultima decision definira si el caso termina en recuperacion solida o en aprendizaje parcial.",
                "Tu recorrido en {$programTitle} mantiene el caso vivo y encaminado, aunque todavia no completamente estabilizado. El desenlace sigue abierto.",
            ]),
            default => $this->pickVariant('stage3-fragile', $programTitle, [
                "Llegas al tramo final de {$programTitle} con desgaste acumulado. El cierre puede ayudarte a recuperar control o profundizar los puntos debiles del proceso.",
                "El cierre de {$programTitle} te encuentra con tension acumulada y margen corto. La ultima respuesta debe reparar confianza y dejar claridad operativa.",
                "En la parte final de {$programTitle} el caso sigue fragil. Una mala ultima decision consolidaria el deterioro; una buena puede rescatar el aprendizaje principal.",
            ]),
        };

        $finalSituation = $this->pickVariant('stage3-situation', $programTitle, [
            'Antes de terminar, debes dejar una decision final clara: cerrar compromisos, alinear aprendizajes y asegurar continuidad sin generar mas friccion.',
            'Antes del cierre formal necesitas definir una salida profesional: confirmar compromisos, ordenar mensajes finales y evitar que la tension reaparezca apenas termine la simulacion.',
            'El ultimo momento del caso exige una respuesta completa: sintetizar lo ocurrido, fijar seguimiento y proteger la continuidad del trabajo sin abrir un nuevo conflicto.',
        ]);
        $journeySummary = "Hasta ahora tu recorrido fue {$this->strategyLabel($stage1Strategy)} y luego {$this->strategyLabel($stage2Strategy)}.";

        return [
            'title' => 'Cierre de la simulacion',
            'resolution' => $resolution,
            'final_situation' => $finalSituation . ' ' . $journeySummary,
            'question' => '¿Como realizas el cierre final?',
            'focus_skills' => $focusNames,
            'options' => [
                $this->buildOption(
                    'Cierras con retroalimentacion concreta, confirmas responsables y dejas seguimiento acordado con el equipo.',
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
            return 'No fue posible consolidar retroalimentacion porque no se encontraron soft skills validas para la sesion.';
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
            $totalScore >= 18 => "En la simulacion de {$programTitle} lograste un cierre solido y consistente.",
            $totalScore >= 8 => "En la simulacion de {$programTitle} mostraste una base de respuesta funcional, aunque todavia hay margen claro de mejora.",
            default => "En la simulacion de {$programTitle} aparecieron alertas que conviene trabajar antes de una situacion real de mayor presion.",
        };

        $strongText = "Tu punto mas fuerte fue {$strongestSkill}, donde sostuviste decisiones con un impacto acumulado de {$strongestScore} puntos.";
        $weakText = "La principal oportunidad de mejora estuvo en {$weakestSkill}, que termino con {$weakestScore} puntos.";
        $recommendation = $this->recommendationForSkill($trackedSkills, $weakestSkill);

        return trim($opening . ' ' . $strongText . ' ' . $weakText . ' ' . $recommendation);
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
            throw new RuntimeException('No hay soft skills disponibles para generar el escenario dinamico.');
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
        $candidates = array_slice($options, 0, 3);

        foreach ($candidates as $index => $option) {
            if (!is_array($option)) {
                continue;
            }

            $text = $this->normalizeText($option['text'] ?? '', '');
            if ($text === '') {
                continue;
            }

            $normalized[] = [
                'text' => $text,
                'scores' => $this->sanitizeGeneratedScores($option['scores'] ?? [], $skillNames, (int) $index),
            ];
        }

        while (count($normalized) < 3) {
            $index = count($normalized);
            $fallbackText = match ($index) {
                0 => 'Alineas al equipo, clarificas responsables y ejecutas con seguimiento inmediato.',
                1 => 'Resuelves lo urgente con una salida parcial, aunque dejas riesgos abiertos.',
                default => 'Actuas de forma improvisada y dejas al equipo sin una direccion clara.',
            };
            $normalized[] = [
                'text' => $fallbackText,
                'scores' => $this->sanitizeGeneratedScores([], $skillNames, $index),
            ];
        }

        return $normalized;
    }

    private function sanitizeGeneratedScores(mixed $scores, array $skillNames, int $optionIndex): array
    {
        $rawScores = is_array($scores) ? $scores : [];
        $fallback = $this->fallbackGeneratedScores($skillNames, $optionIndex);
        $normalized = [];

        foreach ($skillNames as $skillName) {
            $value = $rawScores[$skillName] ?? $fallback[$skillName] ?? 0;
            $score = is_numeric($value) ? (int) round((float) $value) : 0;
            $normalized[$skillName] = max(-4, min(4, $score));
        }

        return $normalized;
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
        $text = trim((string) $value);
        if ($text === '') {
            return $fallback;
        }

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
            throw new RuntimeException('La opcion seleccionada no existe para la etapa actual.');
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
                    return 'Una accion concreta de mejora es reforzar: ' . $firstCriterion . '.';
                }
            }

            break;
        }

        return 'La recomendacion principal es revisar tu forma de anticipar riesgos, comunicar decisiones y cerrar compromisos medibles.';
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
        $title = trim((string) ($program['title'] ?? 'Programa sin titulo'));
        return $title !== '' ? $title : 'Programa sin titulo';
    }

    private function programSector(array $program): string
    {
        $sector = trim((string) ($program['sector'] ?? 'servicios'));
        return $sector !== '' ? $sector : 'servicios';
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
