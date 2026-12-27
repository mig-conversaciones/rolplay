<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Program extends Model
{
    private const string LIST = 'SELECT p.id, p.instructor_id, p.title, p.codigo_programa, p.sector, p.status, p.created_at, u.name AS instructor_name
        FROM programs p LEFT JOIN users u ON u.id = p.instructor_id';

    /** @return list<array<string, mixed>> */
    public function listAll(): array
    {
        return $this->fetchAll(self::LIST . ' ORDER BY p.created_at DESC, p.id DESC');
    }

    /** @return array<string, mixed>|null */
    public function findByCode(string $code): ?array
    {
        return $code === '' ? null : $this->fetchOne(self::LIST . ' WHERE p.codigo_programa = :code LIMIT 1', ['code' => $code]);
    }

    /** @return array<string, mixed>|null */
    public function findByTitle(string $title): ?array
    {
        return $title === '' ? null : $this->fetchOne(self::LIST . ' WHERE LOWER(p.title) = LOWER(:title) LIMIT 1', ['title' => $title]);
    }

    /** @return list<array<string, mixed>> */
    public function listCompletedForLearners(): array
    {
        return $this->fetchAll(
            'SELECT p.id, p.title, p.sector, COUNT(k.id) AS soft_skills_count
             FROM programs p
             INNER JOIN program_soft_skills k ON k.program_id = p.id
             WHERE p.status = "completed"
             GROUP BY p.id, p.title, p.sector, p.created_at
             ORDER BY p.created_at DESC, p.id DESC',
        );
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        $row = $this->fetchOne(
            'SELECT p.id, p.instructor_id, p.title, p.codigo_programa, p.competencias_text, p.perfil_egreso_text, p.analysis_json,
                    p.sector, p.status, p.pdf_path, p.pdf_original_name, p.created_at, p.updated_at, u.name AS instructor_name
             FROM programs p LEFT JOIN users u ON u.id = p.instructor_id
             WHERE p.id = :id',
            ['id' => $id],
        );
        if ($row === null) {
            return null;
        }
        $row['analysis'] = self::decode($row['analysis_json']);
        unset($row['analysis_json']);

        return $row;
    }

    /** @return array<string, mixed>|null */
    public function findByIdForInstructor(int $id, int $instructorId): ?array
    {
        $program = $this->findById($id);

        return $program !== null && (int) $program['instructor_id'] === $instructorId ? $program : null;
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $this->query(
            'INSERT INTO programs (instructor_id, title, codigo_programa, competencias_text, perfil_egreso_text, status, pdf_path, pdf_original_name)
             VALUES (:instructor_id, :title, :codigo_programa, :competencias, :perfil_egreso, "pending", :pdf_path, :pdf_original_name)',
            $data,
        );

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $analysis */
    public function saveAnalysis(int $id, array $analysis): void
    {
        $this->query(
            'UPDATE programs
             SET analysis_json = :analysis, sector = :sector, soft_skills_generated = :generated, status = "completed", estado_analisis = "COMPLETADO"
             WHERE id = :id',
            [
                'analysis' => json_encode($analysis, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'sector' => mb_substr((string) $analysis['sector'], 0, 100),
                'generated' => $analysis['soft_skills'] !== [],
                'id' => $id,
            ],
        );
    }

    public function delete(int $id): void
    {
        $this->query('DELETE FROM programs WHERE id = :id', ['id' => $id]);
    }
}
