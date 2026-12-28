# RolPlay EDU 3.0

Práctica de competencias transversales para aprendices del SENA. Cada persona enfrenta situaciones de trabajo, decide y ve las consecuencias.

**La versión 3.0 estrena el modo Expedición: las rutas ahora también se juegan como una aventura en pixel art.**

![Mapa de una expedición: cinco paradas y dos caminos para elegir](landing/assets/images/juego-mapa.webp)

[Ver el sitio](https://roleplayedu.com) · [Practicar sin cuenta](https://roleplayedu.com/offline/) · [Manual de uso](https://roleplayedu.com/manual_app.html)

## Novedades de la 3.0

### Para aprendices: modo Expedición

| Un caso | Árbol de habilidades |
|---|---|
| ![Un caso en un cultivo, con la situación y las opciones](landing/assets/images/juego-caso-640.webp) | ![Cuatro ramas de habilidades con tres niveles cada una](landing/assets/images/juego-arbol-640.webp) |

- **Un mapa distinto en cada intento.** Cinco paradas cada vez más difíciles, caminos para elegir y un caso final.
- **Confianza en juego.** Empieza en 100. Las decisiones acertadas la suben y las equivocadas la bajan. Se gana con al menos 50 sobre 100 en el caso final.
- **Perder no borra el avance.** La experiencia se conserva y se usa en un árbol de 12 habilidades: comunicación, liderazgo, trabajo en equipo y toma de decisiones.
- **Las habilidades ayudan a jugar, no a subir la nota.** El resultado sobre 100 se calcula igual con ellas o sin ellas.
- **Personaje propio**, con prendas que se ganan jugando, y **ocho logros nuevos**.
- **Arte, música y efectos propios**, generados en el navegador. La música y los efectos se silencian por separado.
- **Sin cronómetro.** Se puede salir y continuar otro día. Funciona con teclado y respeta la preferencia de movimiento reducido.

### Para instructores

- **Modo por ruta.** Al crear o editar una ruta se elige *Lista* o *Expedición*. Expedición necesita al menos 5 casos; se recomiendan 9 o más, de distinta dificultad.
- **Seguimiento de expediciones** por aprendiz y por grupo, con informe en PDF.
- **Revisión de casos.** Un caso se lee completo, con puntajes y consecuencias, sin tener que jugarlo. Se puede corregir, aprobar u ocultar. Los casos nuevos quedan como borrador hasta que alguien los aprueba.

### Para administración

- **Interruptor en Ajustes** para apagar el modo Expedición. Esas rutas pasan a verse como lista y no se pierde el avance.
- **Estado de cada caso** a la vista: aprobado, publicado sin revisar, oculto o borrador.

### Por dentro

- El juego usa `<canvas>` solo como decoración; los textos, botones y tarjetas son HTML. No depende de ningún motor externo.
- Los puntajes de cada opción nunca llegan al navegador antes de decidir.
- Las conexiones a la base se reintentan cuando el servidor está saturado.
- Cuatro migraciones nuevas, de la 007 a la 010. No borran datos.

## Partes del proyecto

| Parte | Dirección | Carpeta |
|---|---|---|
| Portada | `/` | `landing/` |
| Plataforma con cuentas | `/online` | `app/`, `public/` |
| Modo Expedición | `/online`, dentro de una ruta | `app/services/Expedition*.php`, `app/views/expeditions/`, `public/assets/js/game/` |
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

Los archivos compilados se versionan porque el servidor no tiene Node. Edita siempre las fuentes: `resources/css`, `resources/landing` y `offline/assets/js`. Los guiones de la portada (`landing/assets/js`) y del juego (`public/assets/js/game`) se editan ahí mismo.

Cada caso offline está en `offline/assets/js/casos/`. La compilación falla si un caso tiene un paso inexistente, un bucle o un final inalcanzable, o si el simulador necesitaría internet.

## Publicación

1. `npm run release` deja en `dist/public_html` exactamente lo que se sube.
2. Conserva en el servidor `online/.env`, `online/storage/` y `online/public/uploads/`.
3. Haz una copia de archivos y base antes de publicar, y aplica `php scripts/migrate.php --backfill`.
4. `php scripts/release_smoke_check.php https://dominio` comprueba el resultado.

## Seguridad

No subas `.env`, copias de bases reales ni datos de aprendices. La IA de Puter se ejecuta en el navegador, con la cuenta de cada persona; la plataforma funciona también sin ella.
