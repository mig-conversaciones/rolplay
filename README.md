# RolPlay EDU

Plataforma educativa gamificada para el desarrollo de competencias transversales en aprendices del SENA, con simulaciones interactivas y generación de escenarios asistida por IA.

## Estado del repositorio

- El repositorio no incluye `.env`.
- El repositorio no incluye `vendor/`.
- Después de clonar o descargar el proyecto, cada entorno debe ejecutar `composer install`.
- `composer.lock` sí se versiona para mantener versiones consistentes de dependencias.

## Requisitos

- PHP 8.1 o superior
- MySQL 5.7 o superior
- Apache con `mod_rewrite`
- Composer
- Extensiones PHP: `pdo`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `json`

## Estructura principal

```text
online/
|-- app/
|-- config/
|-- database/
|-- docs/
|-- public/
|-- scripts/
|-- storage/
|-- tests/
|-- .env.example
|-- .htaccess
|-- composer.json
|-- composer.lock
|-- index.php
```

## Instalación local

1. Clona el repositorio.
2. Instala dependencias:

```bash
composer install
```

3. Crea el archivo `.env` a partir de `.env.example`.
4. Configura credenciales de base de datos y claves de Gemini.
5. Importa la base de datos desde `database/schema.sql`.

## Variables de entorno mínimas

```env
APP_NAME="RolPlay EDU"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://roleplayedu.com/online

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=tu_base_de_datos
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_password

GEMINI_API_KEY=
GEMINI_API_KEY_ANALYSIS=
GEMINI_API_KEY_SCENARIO=
APP_TIMEZONE=America/Bogota
APP_LOCALE=es_CO
```

## Base de datos

Importa primero:

```text
database/schema.sql
```

Datos públicos opcionales según el entorno:

- `database/seeders/seed_achievements.sql`

Migración disponible:

- `database/migrations/create_system_settings.sql`

## Despliegue en Hostinger compartido

Este proyecto está preparado para publicarse en:

```text
https://roleplayedu.com/online/
```

La idea es subir el proyecto completo dentro de `public_html/online/`, no solo la carpeta `public/`.

Estructura esperada:

```text
public_html/online/
|-- app/
|-- config/
|-- database/
|-- public/
|-- storage/
|-- vendor/
|-- .env
|-- .htaccess
|-- index.php
```

Notas importantes:

- La URL pública debe ser `https://roleplayedu.com/online`.
- No uses `https://roleplayedu.com/online/public` como URL base.
- El archivo raíz `.htaccess` redirige internamente hacia `public/index.php`.
- `APP_URL` debe quedar en `https://roleplayedu.com/online`.

## Dependencias

Las dependencias PHP se instalan con:

```bash
composer install --no-dev --optimize-autoloader
```

Si el servidor no tiene Composer disponible, instala dependencias en otro entorno compatible y sube también la carpeta `vendor/` al hosting. Eso aplica al despliegue, no al repositorio.

## Permisos y carpetas

Asegúrate de que existan y sean escribibles:

- `storage/`
- `public/uploads/`
- `public/reports/`

## Acceso inicial

El repositorio público no incluye credenciales ni usuarios de prueba reutilizables.

Si el entorno necesita un administrador inicial, créalo directamente en la base de datos o mediante una rutina privada del equipo y usa una contraseña segura desde el primer despliegue.

## Comandos útiles

Instalar dependencias:

```bash
composer install
```

Instalar solo dependencias de producción:

```bash
composer install --no-dev --optimize-autoloader
```

Chequeo básico de release:

```bash
composer smoke:release
```

## Notas

- `vendor/` no se sube al repositorio.
- `.env` no se sube al repositorio.
- `composer.lock` sí se sube al repositorio.
- La documentación histórica o de apoyo está en `docs/`.
