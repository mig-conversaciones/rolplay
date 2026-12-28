# RolPlay EDU

Práctica de competencias transversales para aprendices del SENA. Tiene tres partes:

| Parte | Dirección | Carpeta |
|---|---|---|
| Portada | `/` | `landing/` |
| Plataforma con cuentas | `/online` | `app/`, `public/` |
| Simulador sin cuenta ni conexión | `/offline` y ZIP descargable | `offline/` |

## Requisitos

- PHP 8.5 con `pdo_mysql`, `mbstring` y `fileinfo`
- MySQL 8 o MariaDB
- Composer, y Node 24 solo para desarrollar

## Instalación local

```bash
composer install
npm ci
cp .env.example .env        # completa los datos de la base
```

Prepara la base como explica [database/EJECUTAR_EN_ORDEN.md](database/EJECUTAR_EN_ORDEN.md) y arranca:

```bash
php -S localhost:8085 -t public public/index.php
```

## Desarrollo

| Comando | Qué hace |
|---|---|
| `npm run build` | Compila estilos, iconos, portada y simulador offline, y crea su ZIP |
| `npm test` | Revisa los 24 casos offline: rutas, finales, opciones y archivos |
| `npm run secrets` | Busca claves y datos personales en lo versionado |
| `composer test` | Pruebas de PHP. Usa una base aparte, definida en `.env.testing` |
| `composer analyse` / `composer lint` | Análisis estático y estilo |

Los archivos compilados se versionan porque el servidor no tiene Node. Edita siempre las fuentes: `resources/css`, `resources/landing` y `offline/assets/js`.

Cada caso offline está en `offline/assets/js/casos/`. La compilación falla si un caso tiene un paso inexistente, un bucle o un final inalcanzable, o si el simulador necesitaría internet.

## Publicación

1. `npm run release` deja en `dist/public_html` exactamente lo que se sube.
2. Conserva en el servidor `online/.env`, `online/storage/` y `online/public/uploads/`.
3. Haz una copia de archivos y base antes de publicar, y aplica `php scripts/migrate.php --backfill`.
4. `php scripts/release_smoke_check.php https://dominio` comprueba el resultado.

## Seguridad

No subas `.env`, copias de bases reales ni datos de aprendices. La IA de Puter se ejecuta en el navegador, con la cuenta de cada persona; la plataforma funciona también sin ella.
