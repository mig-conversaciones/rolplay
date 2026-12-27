<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\UserMessageException;
use App\Models\GameSession;
use App\Models\InstructorReport;
use TCPDF;

/** Informes en PDF para instructores. Los resultados se expresan sobre 100. */
final class ReportService
{
    private const array GREEN = [0, 120, 50];
    private const array BLUE = [0, 48, 77];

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
            $pdf->setFont('roboto', '', 9);
            $pdf->Cell(60, 7, self::fit($pdf, label($skill), 60), 0, 0);
            $pdf->setFillColor(226, 232, 228);
            $pdf->Rect($pdf->GetX(), $pdf->GetY() + 1.5, 95, 4, 'F');
            $pdf->setFillColor(...self::GREEN);
            $pdf->Rect($pdf->GetX(), $pdf->GetY() + 1.5, 95 * max(0, min(100, $value)) / 100, 4, 'F');
            $pdf->Cell(97, 7, '', 0, 0);
            $pdf->Cell(20, 7, self::score($value), 0, 1, 'R');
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
