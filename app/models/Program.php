<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Program extends Model
{
    public function listAll(): array
    {
        return $this->fetchAll(
            'SELECT p.id, p.instructor_id, p.title, p.codigo_programa, p.status, p.estado_analisis, p.created_at, p.updated_at,
                    u.name AS instructor_name
             FROM programs p
             LEFT JOIN users u ON u.id = p.instructor_id
             ORDER BY p.created_at DESC'
        );
    }

    public function listByInstructor(int $instructorId): array
    {
        return $this->fetchAll(
            'SELECT p.id, p.instructor_id, p.title, p.codigo_programa, p.status, p.estado_analisis, p.created_at, p.updated_at,
                    u.name AS instructor_name
             FROM programs p
             LEFT JOIN users u ON u.id = p.instructor_id
             WHERE p.instructor_id = :instructor_id
             ORDER BY p.created_at DESC',
            ['instructor_id' => $instructorId]
        );
    }

    public function findByCodigoPrograma(string $codigoPrograma): ?array
    {
        $codigoPrograma = trim($codigoPrograma);
        if ($codigoPrograma === '') {
            return null;
        }

        return $this->fetchOne(
            'SELECT id, instructor_id, title, codigo_programa, status, estado_analisis, created_at, updated_at
             FROM programs
             WHERE codigo_programa = :codigo_programa
             LIMIT 1',
            ['codigo_programa' => $codigoPrograma]
        );
    }

    public function findByTitle(string $title): ?array
    {
        $title = trim($title);
        if ($title === '') {
            return null;
        }

        return $this->fetchOne(
            'SELECT id, instructor_id, title, codigo_programa, status, estado_analisis, created_at, updated_at
             FROM programs
             WHERE LOWER(title) = LOWER(:title)
             LIMIT 1',
            ['title' => $title]
        );
    }

    public function listCompletedForLearners(): array
    {
        return $this->fetchAll(
            'SELECT p.id, p.title, p.sector, p.status, p.soft_skills_generated,
                    COUNT(pss.id) AS soft_skills_count
             FROM programs p
             LEFT JOIN program_soft_skills pss ON pss.program_id = p.id
             WHERE p.status = :status
             GROUP BY p.id, p.title, p.sector, p.status, p.soft_skills_generated
             ORDER BY p.created_at DESC',
            ['status' => 'completed']
        );
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO programs (instructor_id, title, codigo_programa, competencias_text, perfil_egreso_text, analysis_json, status, pdf_path, pdf_original_name, created_at, updated_at)
                VALUES (:instructor_id, :title, :codigo_programa, :competencias_text, :perfil_egreso_text, :analysis_json, :status, :pdf_path, :pdf_original_name, NOW(), NOW())';

        $this->query($sql, [
            'instructor_id' => $data['instructor_id'],
            'title' => $data['title'],
            'codigo_programa' => $data['codigo_programa'] ?: null,
            'competencias_text' => $data['competencias_text'] ?? null,
            'perfil_egreso_text' => $data['perfil_egreso_text'] ?? null,
            'analysis_json' => $data['analysis_json'] ?? null,
            'status' => $data['status'] ?? 'pending',
            'pdf_path' => $data['pdf_path'] ?? null,
            'pdf_original_name' => $data['pdf_original_name'] ?? null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        $row = $this->fetchOne(
            'SELECT p.id, p.instructor_id, p.title, p.codigo_programa, p.competencias_text, p.perfil_egreso_text, p.analysis_json,
                    p.status, p.estado_analisis, p.resultado_gemini, p.pdf_path, p.pdf_original_name, p.created_at, p.updated_at,
                    u.name AS instructor_name
             FROM programs p
             LEFT JOIN users u ON u.id = p.instructor_id
             WHERE p.id = :id
             LIMIT 1',
            ['id' => $id]
        );

        if (!$row) {
            return null;
        }

        $analysis = json_decode((string) ($row['analysis_json'] ?? ''), true);
        $row['analysis'] = is_array($analysis) ? $analysis : null;

        return $row;
    }

    public function findByIdForInstructor(int $id, int $instructorId): ?array
    {
        $row = $this->fetchOne(
            'SELECT p.id, p.instructor_id, p.title, p.codigo_programa, p.competencias_text, p.perfil_egreso_text, p.analysis_json,
                    p.status, p.estado_analisis, p.resultado_gemini, p.pdf_path, p.pdf_original_name, p.created_at, p.updated_at,
                    u.name AS instructor_name
             FROM programs p
             LEFT JOIN users u ON u.id = p.instructor_id
             WHERE p.id = :id AND p.instructor_id = :instructor_id
             LIMIT 1',
            [
                'id' => $id,
                'instructor_id' => $instructorId,
            ]
        );

        if (!$row) {
            return null;
        }

        $analysis = json_decode((string) ($row['analysis_json'] ?? ''), true);
        $row['analysis'] = is_array($analysis) ? $analysis : null;

        return $row;
    }

    public function updateAnalysis(int $id, array $analysis, string $status = 'completed'): void
    {
        $this->query(
            'UPDATE programs
             SET analysis_json = :analysis_json,
                 status = :status,
                 updated_at = NOW()
             WHERE id = :id',
            [
                'analysis_json' => json_encode($analysis, JSON_UNESCAPED_UNICODE),
                'status' => $status,
                'id' => $id,
            ]
        );
    }

    public function updateAnalysisAsyncFields(int $id, string $estadoAnalisis, ?array $resultadoGemini = null): void
    {
        $this->query(
            'UPDATE programs
             SET estado_analisis = :estado_analisis,
                 resultado_gemini = :resultado_gemini,
                 updated_at = NOW()
             WHERE id = :id',
            [
                'estado_analisis' => $estadoAnalisis,
                'resultado_gemini' => $resultadoGemini !== null
                    ? json_encode($resultadoGemini, JSON_UNESCAPED_UNICODE)
                    : null,
                'id' => $id,
            ]
        );
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->query(
            'UPDATE programs
             SET status = :status,
                 updated_at = NOW()
             WHERE id = :id',
            [
                'status' => $status,
                'id' => $id,
            ]
        );
    }

    public function updateSoftSkillsInfo(int $id, string $sector, bool $generated): void
    {
        $this->query(
            'UPDATE programs
             SET sector = :sector,
                 soft_skills_generated = :generated,
                 updated_at = NOW()
             WHERE id = :id',
            [
                'sector' => $sector,
                'id' => $id,
                'generated' => $generated ? 1 : 0,
            ]
        );
    }

    public function delete(int $id): void
    {
        $this->query('DELETE FROM programs WHERE id = :id', ['id' => $id]);
    }
}
