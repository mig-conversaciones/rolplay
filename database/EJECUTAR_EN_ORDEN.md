# Instalación de Base de Datos

Guía mínima y actualizada para preparar la base de datos del proyecto.

## Orden recomendado

1. Crear la base de datos vacía.
2. Importar `database/schema.sql`.
3. Importar `database/migrations/create_system_settings.sql`.
4. Importar `database/seeders/seed_achievements.sql`.

## Variables de entorno

Configura el archivo `.env` con las credenciales reales del entorno:

```env
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=tu_base_de_datos
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_password
```

## Comandos de referencia

```bash
mysql -u TU_USUARIO -p TU_BASE_DE_DATOS < database/schema.sql
mysql -u TU_USUARIO -p TU_BASE_DE_DATOS < database/migrations/create_system_settings.sql
mysql -u TU_USUARIO -p TU_BASE_DE_DATOS < database/seeders/seed_achievements.sql
```

## Validación rápida

Después de importar:

- debe existir la tabla `users`
- debe existir la tabla `programs`
- debe existir la tabla `achievements`
- debe existir la tabla `system_settings`

## Importante

- Este documento no publica usuarios de prueba ni contraseñas.
- No incluye instrucciones para dumps privados o datos internos.
- Para producción en `https://roleplayedu.com/online`, usa las credenciales reales del hosting y no reutilices datos de desarrollo.
