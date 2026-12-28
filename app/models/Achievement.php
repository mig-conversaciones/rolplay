<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\ExpeditionRules;
use App\Services\ExpeditionService;
use App\Services\SkillName;

final class Achievement extends Model
{
    public const array CATEGORIES = ['progreso', 'excelencia', 'social', 'especial', 'general'];
    /** Iconos disponibles en el sprite propio. */
    public const array ICONS = ['trophy', 'star', 'medal', 'flag', 'flame', 'compass', 'clock', 'sun', 'moon', 'users', 'message', 'bulb', 'laptop', 'store', 'heart', 'factory', 'leaf', 'check', 'graduation', 'award'];
    /** Requisitos que el sistema sabe comprobar. */
    public const array REQUIREMENTS = [
        'sessions_completed' => 'Simulaciones completadas',
        'avg_score' => 'Promedio general sobre 100',
        'best_score' => 'Mejor resultado sobre 100',
        'streak' => 'Simulaciones seguidas con 80 o más',
        'competence_comunicacion' => 'Promedio en comunicación',
        'competence_liderazgo' => 'Promedio en liderazgo',
        'competence_trabajo_equipo' => 'Promedio en trabajo en equipo',
        'competence_toma_decisiones' => 'Promedio en toma de decisiones',
        'all_competences' => 'Promedio mínimo en las cuatro competencias',
        'areas_explored' => 'Áreas diferentes completadas',
        'area_tecnologia' => 'Escenarios de tecnología',
        'area_comercio' => 'Escenarios de comercio',
        'area_salud' => 'Escenarios de salud',
        'area_industrial' => 'Escenarios industriales',
        'area_agropecuario' => 'Escenarios agropecuarios',
        'difficulty_basico' => 'Escenarios de nivel básico',
        'difficulty_intermedio' => 'Escenarios de nivel intermedio',
        'difficulty_avanzado' => 'Escenarios de nivel avanzado',
        'completion_time' => 'Completar una simulación en máximo N minutos',
        'early_bird' => 'Simulaciones terminadas antes de las 8:00 a. m.',
        'night_owl' => 'Simulaciones terminadas después de las 10:00 p. m.',
        'achievements_unlocked' => 'Logros desbloqueados',
        'total_achievement_points' => 'Puntos obtenidos con logros',
        'first_login' => 'Primer ingreso',
        'profile_complete' => 'Perfil completo (con ficha)',
        ...self::EXPEDITION,
    ];
    /** Requisitos del modo Expedición. */
    private const array EXPEDITION = [
        'expeditions_finished' => 'Expediciones terminadas, completadas o no',
        'expeditions_won' => 'Expediciones completadas',
        'expedition_confidence' => 'Confianza al completar una expedición',
        'expedition_comebacks' => 'Expediciones completadas en rutas antes no superadas',
        'perks_unlocked' => 'Habilidades desbloqueadas',
        'perk_branches' => 'Ramas del árbol completas',
    ];

    private const string COLUMNS = 'a.id, a.name, a.description, a.icon, a.category, a.requirement_type, a.requirement_value, a.points, a.is_active';
    private const array SKILLS = ['comunicacion', 'liderazgo', 'trabajo_equipo', 'toma_decisiones'];
    private const int STREAK_MIN = 80;

    /** @return list<array<string, mixed>> */
    public function getAll(): array
    {
        return $this->fetchAll('SELECT ' . self::COLUMNS . ' FROM achievements a ORDER BY a.is_active DESC, a.category, a.points');
    }

    /** @return array<string, mixed>|null */
    public function findById(int $id): ?array
    {
        return $this->fetchOne('SELECT ' . self::COLUMNS . ' FROM achievements a WHERE a.id = :id', ['id' => $id]);
    }

    /** @return list<array<string, mixed>> Con el modo Expedición apagado no se ofrecen sus logros pendientes: no se podrían conseguir */
    public function getAllWithUserStatus(int $userId): array
    {
        $hidden = ExpeditionService::enabled() ? '' : ' AND a.requirement_type NOT IN ("' . implode('", "', array_keys(self::EXPEDITION)) . '")';

        return $this->fetchAll(
            'SELECT ' . self::COLUMNS . ', ua.unlocked_at, ua.id IS NOT NULL AS is_unlocked
             FROM achievements a LEFT JOIN user_achievements ua ON ua.achievement_id = a.id AND ua.user_id = :id
             WHERE (a.is_active = 1' . $hidden . ') OR ua.id IS NOT NULL
             ORDER BY is_unlocked DESC, a.category, a.points',
            ['id' => $userId],
        );
    }

    public function hasUnlocked(int $userId, int $achievementId): bool
    {
        return $this->fetchOne('SELECT id FROM user_achievements WHERE user_id = :user AND achievement_id = :achievement', ['user' => $userId, 'achievement' => $achievementId]) !== null;
    }

    /** @return list<array<string, mixed>> Logros obtenidos al cerrar una partida */
    public function unlockedSince(int $userId, string $moment): array
    {
        return $this->fetchAll(
            'SELECT ' . self::COLUMNS . ' FROM achievements a INNER JOIN user_achievements ua ON ua.achievement_id = a.id
             WHERE ua.user_id = :id AND ua.unlocked_at BETWEEN :from AND :until + INTERVAL 1 MINUTE ORDER BY a.points DESC',
            ['id' => $userId, 'from' => $moment, 'until' => $moment],
        );
    }

    /** @return list<array<string, mixed>> Logros nuevos */
    public function checkAndUnlockAchievements(int $userId): array
    {
        if (SystemSetting::get('gamification_achievements_enabled', '1') !== '1') {
            return [];
        }

        $pending = $this->fetchAll(
            'SELECT ' . self::COLUMNS . ' FROM achievements a LEFT JOIN user_achievements ua ON ua.achievement_id = a.id AND ua.user_id = :id
             WHERE a.is_active = 1 AND ua.id IS NULL ORDER BY a.id',
            ['id' => $userId],
        );
        $metrics = $this->metrics($userId);
        $unlocked = [];

        foreach ($pending as $achievement) {
            if (!self::meets($metrics, (string) $achievement['requirement_type'], (int) $achievement['requirement_value'])) {
                continue;
            }
            $inserted = $this->query(
                'INSERT IGNORE INTO user_achievements (user_id, achievement_id) VALUES (:user, :achievement)',
                ['user' => $userId, 'achievement' => (int) $achievement['id']],
            )->rowCount();
            if ($inserted === 1) {
                $unlocked[] = $achievement;
                // Un logro recién obtenido puede desbloquear los de colección.
                $metrics['achievements_unlocked']++;
                $metrics['total_achievement_points'] += (int) $achievement['points'];
            }
        }

        if ($unlocked !== []) {
            (new UserStats())->recalculateForUser($userId);
        }

        return $unlocked;
    }

    /** @return list<array<string, mixed>> */
    public function rankingByPoints(int $limit): array
    {
        return $this->fetchAll(
            'SELECT u.id, u.name, u.ficha, us.total_points AS value, us.completed_sessions, us.achievements_unlocked
             FROM users u INNER JOIN user_stats us ON us.user_id = u.id
             WHERE u.role = "aprendiz" AND u.active = 1 AND us.total_points > 0
             ORDER BY us.total_points DESC, us.achievements_unlocked DESC, u.id LIMIT :limit',
            ['limit' => $limit],
        );
    }

    /** @return list<array<string, mixed>> */
    public function rankingByDynamicSessions(int $limit): array
    {
        return $this->fetchAll(
            'SELECT u.id, u.name, u.ficha, ROUND(AVG(s.score_percent), 1) AS value, COUNT(s.id) AS completed_sessions, COALESCE(MAX(us.achievements_unlocked), 0) AS achievements_unlocked
             FROM users u INNER JOIN sessions s ON s.user_id = u.id AND s.is_dynamic = 1 AND s.status = "completed" AND s.score_percent IS NOT NULL
             LEFT JOIN user_stats us ON us.user_id = u.id
             WHERE u.role = "aprendiz" AND u.active = 1
             GROUP BY u.id, u.name, u.ficha ORDER BY value DESC, completed_sessions DESC, u.id LIMIT :limit',
            ['limit' => $limit],
        );
    }

    /** @return list<array<string, mixed>> */
    public function rankingBySkill(string $skill, int $limit): array
    {
        $path = '$.' . json_encode($skill, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return $this->fetchAll(
            'SELECT u.id, u.name, u.ficha, ROUND(AVG(CAST(JSON_EXTRACT(s.skills_percent_json, :path1) AS DECIMAL(6,2))), 1) AS value,
                    COUNT(s.id) AS completed_sessions, COALESCE(MAX(us.achievements_unlocked), 0) AS achievements_unlocked
             FROM users u INNER JOIN sessions s ON s.user_id = u.id AND s.skills_percent_json IS NOT NULL
             LEFT JOIN user_stats us ON us.user_id = u.id
             WHERE u.role = "aprendiz" AND u.active = 1 AND JSON_EXTRACT(s.skills_percent_json, :path2) IS NOT NULL
             GROUP BY u.id, u.name, u.ficha ORDER BY value DESC, completed_sessions DESC, u.id LIMIT :limit',
            ['path1' => $path, 'path2' => $path, 'limit' => $limit],
        );
    }

    /** @return list<string> */
    public function rankableSkills(): array
    {
        return array_values(array_unique([...self::SKILLS, ...array_map(SkillName::canonical(...), (new ProgramSoftSkill())->distinctNames())]));
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $this->query(
            'INSERT INTO achievements (name, description, icon, category, requirement_type, requirement_value, points, is_active)
             VALUES (:name, :description, :icon, :category, :requirement_type, :requirement_value, :points, :is_active)',
            $data,
        );

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $this->query(
            'UPDATE achievements SET name = :name, description = :description, icon = :icon, category = :category,
                    requirement_type = :requirement_type, requirement_value = :requirement_value, points = :points, is_active = :is_active
             WHERE id = :id',
            [...$data, 'id' => $id],
        );
    }

    public function deactivate(int $id): void
    {
        $this->query('UPDATE achievements SET is_active = 0 WHERE id = :id', ['id' => $id]);
    }

    /** @return array<string, mixed> */
    public function getStats(): array
    {
        return $this->fetchOne(
            'SELECT COUNT(*) AS total_achievements, COALESCE(SUM(points), 0) AS total_possible_points,
                    (SELECT COUNT(DISTINCT user_id) FROM user_achievements) AS users_with_achievements,
                    (SELECT COUNT(*) FROM user_achievements) AS total_unlocks
             FROM achievements WHERE is_active = 1',
        ) ?? [];
    }

    /** @param array<string, int|float> $metrics */
    private static function meets(array $metrics, string $type, int $value): bool
    {
        if (!array_key_exists($type, $metrics)) {
            return false;
        }

        return $type === 'completion_time' ? $metrics[$type] <= $value : $metrics[$type] >= $value;
    }

    /** @return array<string, int|float> */
    private function metrics(int $userId): array
    {
        $rows = $this->fetchAll(
            'SELECT s.score_percent, s.skills_percent_json, sc.area, sc.difficulty, HOUR(s.completed_at) AS hour,
                    TIMESTAMPDIFF(SECOND, s.started_at, s.completed_at) / 60 AS minutes
             FROM sessions s LEFT JOIN scenarios sc ON sc.id = s.scenario_id
             WHERE s.user_id = :id AND s.status = "completed" ORDER BY s.completed_at, s.id',
            ['id' => $userId],
        );
        $collected = $this->fetchOne(
            'SELECT COUNT(*) AS total, COALESCE(SUM(a.points), 0) AS points FROM user_achievements ua INNER JOIN achievements a ON a.id = ua.achievement_id WHERE ua.user_id = :id',
            ['id' => $userId],
        ) ?? [];
        $user = $this->fetchOne('SELECT ficha FROM users WHERE id = :id', ['id' => $userId]) ?? [];

        $metrics = array_fill_keys(array_keys(self::REQUIREMENTS), 0);
        $metrics['completion_time'] = PHP_INT_MAX;
        $percents = $skills = $areas = [];
        $streak = 0;
        foreach ($rows as $row) {
            if ($row['score_percent'] !== null) {
                $percents[] = (float) $row['score_percent'];
                $streak = $row['score_percent'] >= self::STREAK_MIN ? $streak + 1 : 0;
                $metrics['streak'] = max($metrics['streak'], $streak);
            }
            foreach (self::decode($row['skills_percent_json']) as $skill => $percent) {
                $skills[$skill][] = (float) $percent;
            }
            if ($row['area'] !== null) {
                $area = self::areaKey((string) $row['area']);
                $areas[$area] = ($areas[$area] ?? 0) + 1;
            }
            if ($row['difficulty'] !== null) {
                $metrics['difficulty_' . $row['difficulty']]++;
            }
            if ($row['minutes'] !== null) {
                $metrics['completion_time'] = min($metrics['completion_time'], (float) $row['minutes']);
            }
            $metrics['early_bird'] += $row['hour'] !== null && $row['hour'] < 8 ? 1 : 0;
            $metrics['night_owl'] += $row['hour'] !== null && $row['hour'] >= 22 ? 1 : 0;
        }

        foreach ($areas as $area => $count) {
            if (isset($metrics['area_' . $area])) {
                $metrics['area_' . $area] = $count;
            }
        }
        foreach (self::SKILLS as $skill) {
            $metrics['competence_' . $skill] = isset($skills[$skill]) ? array_sum($skills[$skill]) / count($skills[$skill]) : 0;
        }

        return [
            ...$metrics,
            ...$this->expeditionMetrics($userId),
            'sessions_completed' => count($rows),
            'avg_score' => $percents === [] ? 0 : array_sum($percents) / count($percents),
            'best_score' => $percents === [] ? 0 : max($percents),
            'areas_explored' => count($areas),
            'all_competences' => min(array_map(static fn(string $s): int|float => $metrics['competence_' . $s], self::SKILLS)),
            'achievements_unlocked' => (int) $collected['total'],
            'total_achievement_points' => (int) $collected['points'],
            'first_login' => 1,
            'profile_complete' => ($user['ficha'] ?? '') !== '' ? 1 : 0,
        ];
    }

    /** @return array<string, int> */
    private function expeditionMetrics(int $userId): array
    {
        $metrics = array_fill_keys(array_keys(self::EXPEDITION), 0);
        $lost = [];
        foreach ($this->fetchAll('SELECT route_id, status, confidence FROM expeditions WHERE user_id = :id AND status IN ("won", "lost") ORDER BY id', ['id' => $userId]) as $row) {
            $route = (int) $row['route_id'];
            $metrics['expeditions_finished']++;
            if ($row['status'] === 'lost') {
                $lost[$route] = $route > 0; // Sin ruta (eliminada) no se sabe si es la misma.
                continue;
            }
            $metrics['expeditions_won']++;
            $metrics['expedition_confidence'] = max($metrics['expedition_confidence'], (int) $row['confidence']);
            $metrics['expedition_comebacks'] += ($lost[$route] ?? false) ? 1 : 0;
            unset($lost[$route]);
        }
        $owned = (new UserPerk())->owned($userId);
        $metrics['perks_unlocked'] = count($owned);
        $metrics['perk_branches'] = ExpeditionRules::completedBranches($owned);

        return $metrics;
    }

    /** Área conocida a la que corresponde un texto libre; si no se reconoce, el mismo texto. */
    public static function areaKey(string $area): string
    {
        $plain = strtr(mb_strtolower($area), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);

        return match (true) {
            preg_match('/software|tecnolog|informatic|sistemas|\bti\b/', $plain) === 1 => 'tecnologia',
            preg_match('/comerci|venta|servicio/', $plain) === 1 => 'comercio',
            preg_match('/salud|enfermer|clinic/', $plain) === 1 => 'salud',
            preg_match('/industri|produccion|manufactur/', $plain) === 1 => 'industrial',
            preg_match('/agro|ambiental|pecuari|rural/', $plain) === 1 => 'agropecuario',
            default => $plain,
        };
    }
}
