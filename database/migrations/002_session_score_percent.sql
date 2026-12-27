-- Resultado sobre 100, global y por competencia, calculado en el servidor.
ALTER TABLE sessions
    ADD COLUMN score_percent DECIMAL(5,2) NULL AFTER final_score,
    ADD COLUMN skills_percent_json TEXT NULL AFTER score_percent,
    MODIFY COLUMN context_json MEDIUMTEXT NULL;
