<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class ProgramSoftSkill extends Model
{
    /** @return list<array<string, mixed>> */
    public function getByProgramId(int $programId): array
    {
        return array_map(static fn(array $row): array => [
            ...$row,
            'criteria_json' => self::decode($row['criteria_json']),
            'weight' => (float) $row['weight'],
        ], $this->fetchAll(
            'SELECT id, program_id, soft_skill_name, weight, criteria_json, description
             FROM program_soft_skills WHERE program_id = :id ORDER BY weight DESC, id',
            ['id' => $programId],
        ));
    }

    /**
     * Reemplaza las habilidades del programa.
     *
     * @param list<array{nombre: string, peso: float, criterios: list<string>, descripcion: string}> $skills
     */
    public function replaceForProgram(int $programId, array $skills): int
    {
        $this->query('DELETE FROM program_soft_skills WHERE program_id = :id', ['id' => $programId]);
        foreach ($skills as $skill) {
            $this->query(
                'INSERT INTO program_soft_skills (program_id, soft_skill_name, weight, criteria_json, description)
                 VALUES (:program_id, :name, :weight, :criteria, :description)',
                [
                    'program_id' => $programId,
                    'name' => mb_substr($skill['nombre'], 0, 100),
                    'weight' => (string) $skill['peso'],
                    'criteria' => json_encode($skill['criterios'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'description' => $skill['descripcion'],
                ],
            );
        }

        return count($skills);
    }

    /** @return list<string> */
    public function distinctNames(): array
    {
        return array_map(strval(...), array_column($this->fetchAll('SELECT DISTINCT soft_skill_name FROM program_soft_skills ORDER BY soft_skill_name'), 'soft_skill_name'));
    }
}
