-- Modo Expedición: una ruta puede jugarse como lista o como recorrido con mapa, confianza y habilidades.
ALTER TABLE routes
    ADD COLUMN mode ENUM('lista', 'expedicion') NOT NULL DEFAULT 'lista' AFTER instructor_id;
CREATE TABLE expeditions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    route_id INT NULL,
    status ENUM('active', 'won', 'lost', 'abandoned') NOT NULL DEFAULT 'active',
    confidence TINYINT UNSIGNED NOT NULL DEFAULT 100,
    current_stop TINYINT UNSIGNED NOT NULL DEFAULT 0,
    map_json MEDIUMTEXT NOT NULL,
    perks_json TEXT NOT NULL,
    xp_json TEXT NOT NULL,
    started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ended_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE SET NULL,
    INDEX idx_user_status (user_id, status),
    INDEX idx_route (route_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE user_perks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    perk_key VARCHAR(50) NOT NULL,
    cost INT NOT NULL,
    unlocked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_perk (user_id, perk_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE sessions
    ADD COLUMN expedition_id INT NULL COMMENT 'Expedición a la que pertenece la partida',
    ADD CONSTRAINT fk_sessions_expedition FOREIGN KEY (expedition_id) REFERENCES expeditions(id) ON DELETE SET NULL;
