-- Las partidas de escenarios guardados llegaban al 100 % sin quedar marcadas como completadas.
UPDATE sessions SET status = 'completed', completed_at = COALESCE(completed_at, started_at)
WHERE completion_percentage >= 100 AND status <> 'completed';
