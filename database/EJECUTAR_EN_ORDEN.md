# Base de datos

## Instalación nueva

1. Crea una base vacía con codificación `utf8mb4`.
2. Importa `database/schema.sql`. Ya incluye el efecto de todas las migraciones.
3. Importa `database/seeders/seed_achievements.sql` y, si quieres contenido inicial, `database/seeders/seed_scenarios.sql`.
4. Opcional, solo en local o staging: `php scripts/seed_demo.php` crea una cuenta ficticia por rol.

## Actualización de una instalación existente

1. Haz una copia de la base.
2. `php scripts/migrate.php --status` muestra lo pendiente.
3. `php scripts/migrate.php --backfill` aplica las migraciones y calcula el resultado sobre 100 de las partidas anteriores que conservan sus decisiones.
4. `php scripts/migrate.php --decode` informa de textos guardados con códigos HTML. Con `--decode --apply` los corrige.

Las migraciones solo añaden o corrigen datos; nunca borran tablas ni columnas. Para una nueva, crea el siguiente número en `database/migrations/` y añádelo a la lista final de `schema.sql`.
