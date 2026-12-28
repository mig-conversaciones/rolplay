<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\UserMessageException;
use App\Models\Expedition;
use App\Models\ExpeditionReport;
use App\Models\GameSession;
use App\Models\InstructorReport;
use TCPDF;

/** Informes en PDF para instructores. Los resultados se expresan sobre 100. */
final class ReportService
{
    private const array GREEN = [0, 120, 50];
    private const array BLUE = [0, 48, 77];
    private const int MAX_ROWS = 1000;

    public function __construct(
        private readonly InstructorReport $reports = new InstructorReport(),
        private readonly GameSession $sessions = new GameSession(),
    ) {}

    public function individual(int $userId): string
    {
        $learner = $this->reports->learnerSummary($userId)
            ?? throw new UserMessageException('No encontramos a este aprendiz o su cuenta está inactiva.');
        $skills = $this->reports->learnerSkills($userId);

        $pdf = $this->document('Informe individual');
        $this->facts($pdf, [
            'Nombre' => (string) $learner['name'],
            'Correo' => (string) $learner['email'],
            'Ficha' => (string) ($learner['ficha'] ?? '') ?: 'Sin ficha',
            'Fecha del informe' => date('d/m/Y H:i'),
        ]);

        $this->heading($pdf, 'Resumen');
        $this->table($pdf, [70, 40], [], [
            ['Simulaciones iniciadas', (string) $learner['total_sessions']],
            ['Simulaciones completadas', (string) $learner['completed_sessions']],
            ['Promedio', self::score($learner['average_score'])],
            ['Mejor resultado', self::score($learner['best_score'])],
            ['Puntos acumulados', (string) $learner['total_points']],
            ['Logros', (string) $learner['achievements_count']],
        ]);

        $this->heading($pdf, 'Resultado por competencia');
        if ($skills === []) {
            $this->paragraph($pdf, 'Aún no hay simulaciones completadas con resultado por competencia.');
        }
        foreach ($skills as $skill => $value) {
            $this->bar($pdf, label($skill), $value);
        }

        if ($skills !== []) {
            $this->heading($pdf, 'Orientaciones');
            foreach ($skills as $skill => $value) {
                $this->paragraph($pdf, label($skill) . ': ' . match (true) {
                    $value < 50 => 'conviene reforzarla con más práctica acompañada. Revisen juntos las decisiones de sus últimas simulaciones.',
                    $value < 75 => 'avanza bien. Puede practicar con escenarios de mayor dificultad.',
                    default => 'la domina en los escenarios practicados. Puede apoyar a otras personas de la ficha.',
                });
            }
        }

        $history = $this->sessions->historyByUser($userId, 200);
        if ($history !== []) {
            $this->heading($pdf, 'Historial');
            $this->table($pdf, [90, 28, 30, 32], ['Escenario', 'Fecha', 'Estado', 'Resultado'], array_map(static fn(array $s): array => [
                (string) $s['scenario_title'], format_date($s['started_at']), label($s['status']), self::score($s['score_percent']),
            ], $history));
        }

        return $this->save($pdf, 'informe_individual_' . $userId);
    }

    public function group(string $ficha): string
    {
        $learners = $this->reports->learnerPerformance(1000, $ficha);
        if ($learners === []) {
            throw new UserMessageException('No hay aprendices activos en esa ficha.');
        }

        $pdf = $this->document('Informe de ficha');
        $averages = array_filter(array_column($learners, 'average_score'), static fn(mixed $v): bool => $v !== null);
        $this->facts($pdf, [
            'Ficha' => $ficha,
            'Aprendices activos' => (string) count($learners),
            'Simulaciones completadas' => (string) array_sum(array_column($learners, 'completed_sessions')),
            'Promedio de la ficha' => $averages === [] ? 'Sin datos' : self::score(array_sum($averages) / count($averages)),
            'Fecha del informe' => date('d/m/Y H:i'),
        ]);

        $this->heading($pdf, 'Resultado por aprendiz');
        $this->table($pdf, [76, 26, 30, 24, 24], ['Nombre', 'Iniciadas', 'Completadas', 'Promedio', 'Puntos'], array_map(static fn(array $l): array => [
            (string) $l['name'], (string) $l['total_sessions'], (string) $l['completed_sessions'], self::score($l['average_score']), (string) $l['total_points'],
        ], $learners));

        return $this->save($pdf, 'informe_ficha_' . (preg_replace('/[^A-Za-z0-9_-]+/', '_', $ficha) ?: 'grupo'));
    }

    /**
     * Expediciones de una ruta, con los mismos filtros de la pantalla de seguimiento.
     *
     * @param array<string, mixed> $route
     */
    public function expeditionRoute(array $route, string $ficha = '', string $played = ''): string
    {
        $report = new ExpeditionReport();
        $id = (int) $route['id'];
        $summary = $report->summary($route, $ficha);

        $pdf = $this->document('Informe de expediciones');
        $this->facts($pdf, [
            'Ruta' => (string) $route['name'],
            'Ficha' => $ficha === '' ? 'Todas' : $ficha,
            'Fecha del informe' => date('d/m/Y H:i'),
        ]);

        $this->heading($pdf, 'Resumen');
        $this->table($pdf, [70, 40], [], [
            ['Aprendices que jugaron', "{$summary['players']} de {$summary['learners']}"],
            ['Expediciones completadas', (string) $summary['won']],
            ['No superadas', (string) $summary['lost']],
            ['En curso', (string) $summary['active']],
        ]);

        $support = $report->needSupport($route, $ficha, self::MAX_ROWS);
        if ($support !== []) {
            $this->heading($pdf, 'Necesitan acompañamiento');
            $this->paragraph($pdf, 'Terminaron dos o más expediciones y aún no superan ninguna.');
            $this->table($pdf, [90, 34, 26, 30], ['Nombre', 'Ficha', 'No superadas', 'Llegó hasta'], array_map(static fn(array $l): array => [
                (string) $l['name'], (string) $l['ficha'] ?: '—', (string) $l['lost'], self::reached($l),
            ], $support));
        }

        $this->expeditionSkills($pdf, $report->skills($id, $ficha));

        $cases = $report->hardestCases($id, $ficha);
        if ($cases !== []) {
            $this->heading($pdf, 'Casos con el promedio más bajo');
            $this->table($pdf, [104, 26, 26, 24], ['Caso', 'Nivel', 'Veces jugado', 'Promedio'], array_map(static fn(array $c): array => [
                (string) $c['title'], label($c['difficulty']), (string) $c['plays'], self::score($c['average']),
            ], $cases));
        }

        $this->heading($pdf, 'Aprendices' . match ($played) {
            'si' => ' que ya jugaron', 'no' => ' que aún no juegan', default => ''
        });
        $learners = $report->learners($route, $ficha, $played, 1, self::MAX_ROWS);
        if ($learners === []) {
            $this->paragraph($pdf, 'No hay aprendices para mostrar.');
        } else {
            $this->table($pdf, [58, 26, 18, 24, 28, 26], ['Nombre', 'Ficha', 'Intentos', 'Completadas', 'Llegó hasta', 'Último intento'], array_map(static fn(array $l): array => [
                (string) $l['name'], (string) $l['ficha'] ?: '—', (string) $l['attempts'], (string) $l['won'], self::reached($l), format_date($l['last_started']),
            ], $learners));
        }
        $total = $report->countLearners($route, $ficha, $played);
        if ($total > count($learners)) {
            $this->paragraph($pdf, 'Se muestran ' . count($learners) . " de {$total}. Filtra por ficha para ver el resto.");
        }

        return $this->save($pdf, 'expediciones_ruta_' . $id);
    }

    /**
     * Expediciones de una persona en una ruta.
     *
     * @param array<string, mixed> $route
     * @param array<string, mixed> $learner Fila de ExpeditionReport::learner
     */
    public function expeditionLearner(array $route, array $learner): string
    {
        $userId = (int) $learner['user_id'];
        $attempts = (new Expedition())->listByRoute($userId, (int) $route['id'], 100);

        $pdf = $this->document('Informe de expedición');
        $this->facts($pdf, [
            'Nombre' => (string) $learner['name'],
            'Ficha' => (string) $learner['ficha'] ?: 'Sin ficha',
            'Ruta' => (string) $route['name'],
            'Fecha del informe' => date('d/m/Y H:i'),
        ]);

        $this->heading($pdf, 'Resumen');
        $this->table($pdf, [70, 40], [], [
            ['Intentos', (string) $learner['attempts']],
            ['Completadas', (string) $learner['won']],
            ['Llegó hasta', self::reached($learner)],
        ]);
        $this->expeditionSkills($pdf, (new ExpeditionReport())->skills((int) $route['id'], userId: $userId));

        $lessons = (new ExpeditionService())->latestLessons($attempts);
        if ($lessons !== []) {
            $this->heading($pdf, 'Para conversar');
            $this->paragraph($pdf, 'Decisiones por mejorar en su expedición terminada más reciente.');
            foreach ($lessons as $lesson) {
                $this->lesson($pdf, $lesson);
            }
        }

        if ($attempts !== []) {
            $this->heading($pdf, 'Intentos');
            $this->paragraph($pdf, ((int) $learner['attempts'] > count($attempts) ? 'Los ' . count($attempts) . ' más recientes. ' : '') . 'El resultado de cada caso es sobre 100.');
        }
        foreach ($attempts as $attempt) {
            $rows = [];
            foreach ($attempt['map']['stops'] as $index => $stop) {
                if ($stop['result'] !== null) {
                    $option = $stop['options'][$stop['chosen']];
                    $rows[] = $option['type'] === 'case'
                        ? [($index + 1) . '. ' . $option['title'], self::score($stop['result']['percent'])]
                        : [($index + 1) . '. Pausa de reflexión', '—'];
                }
            }
            self::keep($pdf, 17 + 7 * count($rows));
            $pdf->Ln(2);
            $pdf->setFont('roboto', 'B', 9);
            $pdf->Cell(0, 7, format_date($attempt['started_at'], true) . ' · ' . ($attempt['status'] === 'active' ? 'En curso' : label($attempt['status']))
                . ' · Parada ' . ($attempt['current_stop'] + 1) . ' de ' . count($attempt['map']['stops']) . ' · Confianza ' . $attempt['confidence'], 0, 1);
            $rows === [] ? $this->paragraph($pdf, 'Sin paradas terminadas.') : $this->table($pdf, [152, 28], ['Parada', 'Resultado'], $rows);
        }

        return $this->save($pdf, 'expediciones_aprendiz_' . $userId);
    }

    /** @param list<array{skill: string, average: float, cases: int}> $skills */
    private function expeditionSkills(TCPDF $pdf, array $skills): void
    {
        $this->heading($pdf, 'Resultados por competencia');
        $this->paragraph($pdf, $skills === [] ? 'Aún no hay casos terminados.' : 'Promedio sobre 100 en los casos terminados. Las primeras son las que más conviene reforzar.');
        foreach ($skills as $skill) {
            $this->bar($pdf, label($skill['skill']) . ' · ' . $skill['cases'] . ($skill['cases'] === 1 ? ' caso' : ' casos'), $skill['average']);
        }
    }

    /** @param array<string, mixed> $lesson */
    private function lesson(TCPDF $pdf, array $lesson): void
    {
        $parts = [
            ['B', (string) $lesson['case']],
            ['', (string) $lesson['text']],
            ['', 'Eligió: ' . $lesson['choice']],
            ['', 'Funcionaba mejor: ' . $lesson['better']],
        ];
        $height = 3.0;
        foreach ($parts as [$style, $text]) {
            $pdf->setFont('roboto', $style, 9);
            $height += $pdf->getStringHeight(0, $text);
        }
        self::keep($pdf, $height);
        $pdf->Ln(3);
        foreach ($parts as [$style, $text]) {
            $pdf->setFont('roboto', $style, 9);
            $pdf->MultiCell(0, 5, $text, 0, 'L');
        }
    }

    private function bar(TCPDF $pdf, string $name, float $value): void
    {
        $pdf->setFont('roboto', '', 9);
        $pdf->Cell(60, 7, self::fit($pdf, $name, 60), 0, 0);
        $pdf->setFillColor(226, 232, 228);
        $pdf->Rect($pdf->GetX(), $pdf->GetY() + 1.5, 95, 4, 'F');
        $pdf->setFillColor(...self::GREEN);
        $pdf->Rect($pdf->GetX(), $pdf->GetY() + 1.5, 95 * max(0, min(100, $value)) / 100, 4, 'F');
        $pdf->Cell(97, 7, '', 0, 0);
        $pdf->Cell(20, 7, self::score($value), 0, 1, 'R');
    }

    /** Pasa de página si lo siguiente no cabe entero. */
    private static function keep(TCPDF $pdf, float $height): void
    {
        if ($pdf->GetY() + $height > $pdf->getPageHeight() - 18) {
            $pdf->AddPage();
        }
    }

    /** @param array<string, mixed> $learner */
    private static function reached(array $learner): string
    {
        return match (true) {
            (int) $learner['attempts'] === 0 => 'Aún no juega',
            (int) $learner['won'] > 0 => 'El final',
            default => 'Parada ' . (int) $learner['furthest_stop'] . ' de ' . count(ExpeditionRules::LEVELS),
        };
    }

    private function document(string $title): TCPDF
    {
        // TCPDF busca las fuentes aquí; están generadas y versionadas porque el servidor no puede crearlas.
        defined('K_PATH_FONTS') || define('K_PATH_FONTS', str_replace('\\', '/', dirname(__DIR__, 2)) . '/resources/fonts/pdf/');
        defined('K_TCPDF_EXTERNAL_CONFIG') || define('K_TCPDF_EXTERNAL_CONFIG', true);
        defined('PDF_FONT_NAME_MAIN') || define('PDF_FONT_NAME_MAIN', 'roboto');
        // Sin esto, TCPDF solo admite la carpeta desde la que se sirve la web y termina la petición con su propio mensaje.
        defined('K_ALLOWED_PATHS') || define('K_ALLOWED_PATHS', [str_replace('\\', '/', dirname(__DIR__, 2)) . '/']);
        defined('K_TCPDF_THROW_EXCEPTION_ERROR') || define('K_TCPDF_THROW_EXCEPTION_ERROR', true);

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->setCreator('RolPlay EDU');
        $pdf->setTitle($title . ' - RolPlay EDU');
        $pdf->setMargins(15, 15, 15);
        $pdf->setAutoPageBreak(true, 18);
        $pdf->setPrintHeader(false);
        $pdf->setLanguageArray(['w_page' => 'Página']);
        $pdf->setFooterFont(['roboto', '', 8]);
        $pdf->AddPage();
        $pdf->setFont('roboto', 'B', 18);
        $pdf->setTextColor(...self::GREEN);
        $pdf->Cell(0, 10, $title, 0, 1);
        $pdf->setFont('roboto', '', 9);
        $pdf->setTextColor(80, 90, 85);
        $pdf->Cell(0, 6, 'RolPlay EDU · Competencias transversales', 0, 1);
        $pdf->setTextColor(20, 30, 25);

        return $pdf;
    }

    private function heading(TCPDF $pdf, string $text): void
    {
        self::keep($pdf, 30); // Un título no debe quedar solo al final de la página.
        $pdf->Ln(5);
        $pdf->setFont('roboto', 'B', 12);
        $pdf->setTextColor(...self::BLUE);
        $pdf->Cell(0, 9, $text, 0, 1);
        $pdf->setTextColor(20, 30, 25);
    }

    private function paragraph(TCPDF $pdf, string $text): void
    {
        $pdf->setFont('roboto', '', 9);
        $pdf->MultiCell(0, 6, $text, 0, 'L');
    }

    /** @param array<string, string> $facts */
    private function facts(TCPDF $pdf, array $facts): void
    {
        $pdf->Ln(4);
        foreach ($facts as $name => $value) {
            $pdf->setFont('roboto', 'B', 9);
            $pdf->Cell(55, 6, $name, 0, 0);
            $pdf->setFont('roboto', '', 9);
            $pdf->Cell(0, 6, self::fit($pdf, $value, 120), 0, 1);
        }
    }

    /**
     * @param list<int> $widths
     * @param list<string> $header
     * @param list<list<string>> $rows
     */
    private function table(TCPDF $pdf, array $widths, array $header, array $rows): void
    {
        $pdf->setDrawColor(200, 208, 203);
        $drawHeader = static function () use ($pdf, $widths, $header): void {
            if ($header === []) {
                return;
            }
            $pdf->setFont('roboto', 'B', 8);
            $pdf->setFillColor(232, 241, 235);
            foreach ($header as $i => $text) {
                $pdf->Cell($widths[$i], 7, $text, 1, 0, $i === 0 ? 'L' : 'C', true);
            }
            $pdf->Ln();
        };

        $drawHeader();
        foreach ($rows as $row) {
            if ($pdf->GetY() + 7 > $pdf->getPageHeight() - 18) {
                $pdf->AddPage();
                $drawHeader();
            }
            $pdf->setFont('roboto', '', 8);
            foreach ($row as $i => $text) {
                $pdf->Cell($widths[$i], 7, self::fit($pdf, $text, $widths[$i]), 1, 0, $i === 0 ? 'L' : 'C');
            }
            $pdf->Ln();
        }
    }

    /** Recorta el texto que no cabe en la celda. */
    private static function fit(TCPDF $pdf, string $text, int $width): string
    {
        if ($pdf->GetStringWidth($text) <= $width - 3) {
            return $text;
        }
        while ($text !== '' && $pdf->GetStringWidth($text . '…') > $width - 3) {
            $text = mb_substr($text, 0, -1);
        }

        return rtrim($text) . '…';
    }

    private static function score(mixed $value): string
    {
        return $value === null ? 'Sin datos' : number_format((float) $value, 1, ',', '.');
    }

    private function save(TCPDF $pdf, string $name): string
    {
        $directory = dirname(__DIR__, 2) . '/storage/reports';
        if (!is_dir($directory) && !mkdir($directory, 0775, true)) {
            throw new \RuntimeException('No se pudo crear la carpeta de informes.');
        }
        $path = $directory . '/' . $name . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.pdf';
        $pdf->Output($path, 'F');

        return $path;
    }
}
