-- ============================================
-- RolPlay EDU - Database Schema Completo
-- Versión: 2.0
-- Fecha: 2026-03-09
-- Incluye todas las tablas y columnas reales del sistema
-- ============================================

CREATE DATABASE IF NOT EXISTS rolplay_edu
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE rolplay_edu;

-- ============================================
-- Tabla: users
-- ============================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('aprendiz', 'instructor', 'admin') DEFAULT 'aprendiz',
    profile_image VARCHAR(255) NULL,
    ficha VARCHAR(50) NULL COMMENT 'Número de ficha del aprendiz',
    programa VARCHAR(255) NULL COMMENT 'Programa de formación',
    active BOOLEAN DEFAULT TRUE,
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(100) NULL,
    reset_token VARCHAR(100) NULL,
    reset_token_expires TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_ficha (ficha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: programs
-- ============================================
CREATE TABLE programs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    instructor_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    codigo_programa VARCHAR(50) NULL,
    pdf_path VARCHAR(255) NULL,
    pdf_original_name VARCHAR(255) NULL,
    competencias_text LONGTEXT NULL,
    perfil_egreso_text LONGTEXT NULL,
    analysis_json TEXT NULL,
    status ENUM('pending', 'analyzing', 'completed', 'error') DEFAULT 'pending',
    estado_analisis ENUM('PENDIENTE', 'PROCESANDO', 'COMPLETADO', 'ERROR') DEFAULT 'PENDIENTE',
    resultado_gemini LONGTEXT NULL,
    sector VARCHAR(100) NULL COMMENT 'Sector laboral identificado por IA',
    soft_skills_generated BOOLEAN DEFAULT FALSE COMMENT 'Si ya se generaron las soft skills del programa',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_instructor (instructor_id),
    INDEX idx_status (status),
    INDEX idx_sector (sector),
    INDEX idx_soft_skills_generated (soft_skills_generated)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: program_soft_skills
-- ============================================
CREATE TABLE program_soft_skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id INT NOT NULL,
    soft_skill_name VARCHAR(100) NOT NULL,
    weight DECIMAL(5,2) NOT NULL DEFAULT 20.00,
    criteria_json TEXT NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE CASCADE,
    INDEX idx_program (program_id),
    INDEX idx_soft_skill_name (soft_skill_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: scenarios
-- ============================================
CREATE TABLE scenarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    program_id INT NULL COMMENT 'NULL si es escenario base',
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    area VARCHAR(100) NOT NULL,
    difficulty ENUM('basico', 'intermedio', 'avanzado') DEFAULT 'basico',
    steps_json TEXT NOT NULL,
    is_ai_generated BOOLEAN DEFAULT FALSE,
    image_url VARCHAR(255) NULL,
    estimated_duration INT DEFAULT 15,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL,
    INDEX idx_area (area),
    INDEX idx_program (program_id),
    INDEX idx_difficulty (difficulty),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: sessions
-- ============================================
CREATE TABLE sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    scenario_id INT NULL COMMENT 'NULL en sesiones dinámicas',
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    scores_json TEXT NOT NULL,
    final_score INT DEFAULT 0,
    decisions_count INT DEFAULT 0,
    completion_percentage DECIMAL(5,2) DEFAULT 0.00,
    status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    program_id INT NULL COMMENT 'Programa asociado (sesiones dinámicas)',
    context_json TEXT NULL,
    current_stage INT DEFAULT 0,
    stage1_json TEXT NULL,
    stage2_json TEXT NULL,
    stage3_json TEXT NULL,
    is_dynamic BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (scenario_id) REFERENCES scenarios(id) ON DELETE CASCADE,
    FOREIGN KEY (program_id) REFERENCES programs(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_scenario (scenario_id),
    INDEX idx_program (program_id),
    INDEX idx_completed (completed_at),
    INDEX idx_final_score (final_score),
    INDEX idx_current_stage (current_stage),
    INDEX idx_is_dynamic (is_dynamic)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: decisions
-- ============================================
CREATE TABLE decisions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    step_number INT NOT NULL,
    option_chosen INT NOT NULL,
    scores_impact TEXT NOT NULL,
    feedback_type ENUM('good', 'neutral', 'bad') NULL,
    stage INT NOT NULL DEFAULT 1,
    soft_skills_evaluated JSON NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
    INDEX idx_session (session_id),
    INDEX idx_step (step_number),
    INDEX idx_stage (stage)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: routes
-- ============================================
CREATE TABLE routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT NULL,
    instructor_id INT NOT NULL,
    scenarios_json TEXT NOT NULL,
    assigned_groups TEXT NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_instructor (instructor_id),
    INDEX idx_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: achievements
-- ============================================
CREATE TABLE achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    icon VARCHAR(50) NULL,
    category ENUM('progreso', 'excelencia', 'social', 'especial', 'general') DEFAULT 'general',
    points INT DEFAULT 0,
    requirement_type VARCHAR(50) NULL,
    requirement_value INT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: user_achievements
-- ============================================
CREATE TABLE user_achievements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    achievement_id INT NOT NULL,
    unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (achievement_id) REFERENCES achievements(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_achievement (user_id, achievement_id),
    INDEX idx_user (user_id),
    INDEX idx_achievement (achievement_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: user_stats
-- ============================================
CREATE TABLE user_stats (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    total_sessions INT DEFAULT 0,
    completed_sessions INT DEFAULT 0,
    total_points INT DEFAULT 0,
    average_score DECIMAL(5,2) DEFAULT 0.00,
    best_competence VARCHAR(50) NULL,
    achievements_unlocked INT DEFAULT 0,
    scenarios_completed_ids TEXT NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_total_points (total_points),
    INDEX idx_last_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: notifications
-- ============================================
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('achievement', 'route', 'instructor', 'system') DEFAULT 'system',
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    link VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_read (is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: system_settings
-- ============================================
CREATE TABLE system_settings (
    setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
    setting_value TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Vista: user_performance
-- ============================================
CREATE OR REPLACE VIEW user_performance AS
SELECT
    u.id AS user_id,
    u.name,
    u.email,
    u.ficha,
    COUNT(DISTINCT s.id) AS total_sessions,
    COUNT(DISTINCT CASE WHEN s.completed_at IS NOT NULL THEN s.id END) AS completed_sessions,
    ROUND(AVG(s.final_score), 2) AS average_score,
    MAX(s.final_score) AS best_score,
    COUNT(DISTINCT ua.achievement_id) AS achievements_count,
    COALESCE(us.total_points, 0) AS total_points
FROM users u
LEFT JOIN sessions s ON u.id = s.user_id
LEFT JOIN user_achievements ua ON u.id = ua.user_id
LEFT JOIN user_stats us ON u.id = us.user_id
WHERE u.role = 'aprendiz'
GROUP BY u.id, u.name, u.email, u.ficha, us.total_points;

-- ============================================
-- NOTA: Los datos se cargan desde los seeders:
--   database/seeders/seed_achievements.sql
--   database/seeders/seed_test_data.sql
-- ============================================
