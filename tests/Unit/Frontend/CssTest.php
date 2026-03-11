<?php

declare(strict_types=1);

namespace Tests\Unit\Frontend;

use PHPUnit\Framework\TestCase;

/**
 * Tests para FRONT-01: correccion de color CSS invalido en neumorphism.css
 * y FRONT-02: eliminacion de componentes JS inexistentes en app.js
 */
class CssTest extends TestCase
{
    private string $neumorphismCss;
    private string $appJs;
    private string $scenarioShowJs;

    protected function setUp(): void
    {
        $base = dirname(__DIR__, 3) . '/public/assets';
        $this->neumorphismCss = file_get_contents($base . '/css/neumorphism.css');
        $this->appJs          = file_get_contents($base . '/js/core/app.js');
        $this->scenarioShowJs = file_get_contents($base . '/js/pages/scenario-show.js');
    }

    // -------------------------------------------------------------------------
    // FRONT-01: color hex invalido corregido
    // -------------------------------------------------------------------------

    public function test_color_cacfdo_typo_no_existe(): void
    {
        $this->assertStringNotContainsString(
            '#cacfdo',
            $this->neumorphismCss,
            'El typo #cacfdo (letra o en vez de 0) debe estar corregido'
        );
    }

    public function test_color_cacfd0_correcto_existe(): void
    {
        $this->assertStringContainsString(
            '#cacfd0',
            $this->neumorphismCss,
            'El color correcto #cacfd0 debe estar presente'
        );
    }

    public function test_neu_convex_tiene_gradiente_valido(): void
    {
        // Extraer el bloque .neu-convex
        preg_match('/\.neu-convex\s*\{([^}]+)\}/s', $this->neumorphismCss, $matches);
        $block = $matches[1] ?? '';

        $this->assertStringContainsString('linear-gradient', $block);
        $this->assertMatchesRegularExpression('/#[0-9a-fA-F]{6}/', $block);
    }

    // -------------------------------------------------------------------------
    // FRONT-02: componentes inexistentes eliminados de app.js
    // -------------------------------------------------------------------------

    public function test_dropdown_no_registrado_en_app_js(): void
    {
        $this->assertStringNotContainsString(
            "registerComponent('dropdown'",
            $this->appJs,
            'Dropdown no existe como archivo - no debe registrarse'
        );
    }

    public function test_tabs_no_registrado_en_app_js(): void
    {
        $this->assertStringNotContainsString(
            "registerComponent('tabs'",
            $this->appJs
        );
    }

    public function test_tooltip_no_registrado_en_app_js(): void
    {
        $this->assertStringNotContainsString(
            "registerComponent('tooltip'",
            $this->appJs
        );
    }

    public function test_modal_y_accordion_siguen_registrados(): void
    {
        // Estos si tienen su archivo JS correspondiente
        $this->assertStringContainsString("registerComponent('modal'", $this->appJs);
        $this->assertStringContainsString("registerComponent('accordion'", $this->appJs);
    }

    // -------------------------------------------------------------------------
    // FRONT-03: catch silenciosos corregidos en scenario-show.js
    // -------------------------------------------------------------------------

    public function test_catch_record_decision_tiene_console_warn(): void
    {
        $this->assertStringContainsString(
            'console.warn',
            $this->scenarioShowJs,
            'Los catch de scenario-show.js deben tener console.warn'
        );
    }

    public function test_catch_start_session_tiene_show_toast(): void
    {
        $this->assertStringContainsString(
            'showToast',
            $this->scenarioShowJs,
            'El catch de startSession debe mostrar un toast al usuario'
        );
    }

    public function test_fetch_estatico_envia_token_csrf(): void
    {
        $this->assertStringContainsString(
            'meta[name="csrf-token"]',
            $this->scenarioShowJs,
            'El jugador de escenarios debe leer el token CSRF desde el layout'
        );

        $this->assertStringContainsString(
            "'X-CSRF-Token'",
            $this->scenarioShowJs,
            'Los fetch del jugador de escenarios deben enviar el header CSRF'
        );
    }
}
