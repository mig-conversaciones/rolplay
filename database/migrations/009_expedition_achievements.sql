-- Logros del modo Expedición. En una instalación nueva los trae seeders/seed_achievements.sql.
INSERT INTO achievements (name, description, icon, category, points, requirement_type, requirement_value, is_active) VALUES
    ('Primera Expedición', 'Termina una expedición, la completes o no.', 'compass', 'progreso', 20, 'expeditions_finished', 1, 1),
    ('Cima Alcanzada', 'Completa una expedición.', 'flag', 'progreso', 50, 'expeditions_won', 1, 1),
    ('Espíritu Expedicionario', 'Completa 5 expediciones.', 'trophy', 'progreso', 150, 'expeditions_won', 5, 1),
    ('Paso Firme', 'Completa una expedición con 80 o más de confianza.', 'medal', 'excelencia', 75, 'expedition_confidence', 80, 1),
    ('Volver a Intentarlo', 'Completa una expedición en una ruta que antes no habías superado.', 'flame', 'especial', 60, 'expedition_comebacks', 1, 1),
    ('Primera Habilidad', 'Desbloquea una habilidad del árbol.', 'bulb', 'especial', 15, 'perks_unlocked', 1, 1),
    ('Rama Completa', 'Desbloquea las tres habilidades de una rama del árbol.', 'leaf', 'especial', 60, 'perk_branches', 1, 1),
    ('Árbol Completo', 'Desbloquea las doce habilidades del árbol.', 'award', 'especial', 150, 'perks_unlocked', 12, 1);
