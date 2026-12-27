-- El escenario base 1 tenía comillas sin escapar: su JSON no se podía leer y no se podía jugar.
UPDATE scenarios
SET steps_json = REPLACE(REPLACE(REPLACE(REPLACE(steps_json,
    ': "Mi computador está muy lento y aparecen ventanas extrañas".', ': «Mi computador está muy lento y aparecen ventanas extrañas».'),
    ': "Aún no lo sé, pero haré todo lo posible por recuperarla""', ': «Aún no lo sé, pero haré todo lo posible por recuperarla»"'),
    ': "No te preocupes, todo estará bien""', ': «No te preocupes, todo estará bien»"'),
    ': "Necesito realizar un análisis forense primero""', ': «Necesito realizar un análisis forense primero»"')
WHERE JSON_VALID(steps_json) = 0 AND title LIKE 'Gestión de Incidente de Seguridad%';
