# Seeders de Base de Datos

Este directorio contiene utilidades SQL de apoyo para entornos controlados.

## Archivos públicos conservados

- `seed_achievements.sql`: carga los logros base del sistema.
- `clean_database.sql`: limpia datos de trabajo sin redefinir el esquema.

## Política del repositorio

- Este repositorio público no incluye usuarios de prueba ni contraseñas.
- No se versionan dumps con datos reales ni cuentas reutilizables.
- Si un entorno necesita cuentas QA, deben generarse fuera del repositorio o en un canal privado del equipo.

## Uso recomendado

### Cargar logros base

```bash
mysql -u TU_USUARIO -p TU_BASE_DE_DATOS < database/seeders/seed_achievements.sql
```

### Limpiar datos de trabajo

```bash
mysql -u TU_USUARIO -p TU_BASE_DE_DATOS < database/seeders/clean_database.sql
```

## Producción

En producción normalmente basta con:

1. Importar `database/schema.sql`
2. Importar `database/migrations/create_system_settings.sql`
3. Importar `database/seeders/seed_achievements.sql`

No uses seeders de prueba en producción.
