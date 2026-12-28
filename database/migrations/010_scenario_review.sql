-- Revisión de casos: quién aprobó cada uno y cuándo. Los que ya estaban publicados siguen visibles, sin aprobación registrada.
ALTER TABLE scenarios
    MODIFY COLUMN steps_json MEDIUMTEXT NOT NULL,
    ADD COLUMN approved_at TIMESTAMP NULL COMMENT 'NULL si nadie lo ha aprobado' AFTER is_active,
    ADD COLUMN approved_by INT NULL AFTER approved_at,
    ADD CONSTRAINT fk_scenarios_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL;
