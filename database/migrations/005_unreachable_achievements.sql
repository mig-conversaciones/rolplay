-- La plataforma no registra con cuántas personas se interactúa: estos logros eran imposibles de obtener.
UPDATE achievements SET is_active = 0 WHERE requirement_type = 'interactions_count';
