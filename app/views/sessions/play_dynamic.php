<?php

declare(strict_types=1);

use App\Core\Router;
use App\Models\SystemSetting;

$session = $session ?? [];
$currentStage = $currentStage ?? 1;
$stageContent = $stageContent ?? [];
$user = $user ?? [];
$previousDecisions = $previousDecisions ?? [];
$program = $program ?? [];
$softSkills = $softSkills ?? [];

$sessionId = (int) ($session['id'] ?? 0);
$puterEnabled = (SystemSetting::get('puter_enabled', '1') ?? '1') === '1';
$puterAutoLogin = (SystemSetting::get('puter_auto_login', '0') ?? '0') === '1';
$puterLoginHint = (string) (SystemSetting::get('puter_login_hint', '') ?? '');
$puterPromptMode = (string) (SystemSetting::get('puter_prompt_mode', 'login') ?? 'login');
?>

<div id="session-play-dynamic-page">
    <div id="loading-overlay" class="app-overlay app-overlay--dense">
        <div class="app-overlay-card">
            <div class="app-overlay-spinner"></div>
            <p class="app-overlay-message text-white">Generando siguiente etapa...</p>
        </div>
    </div>

    <div class="session-stage-indicator">
        <div class="session-stage <?= $currentStage >= 1 ? ($currentStage === 1 ? 'is-active' : 'is-completed') : '' ?>"><?= $currentStage > 1 ? 'OK' : '1' ?></div>
        <div class="session-stage <?= $currentStage >= 2 ? ($currentStage === 2 ? 'is-active' : 'is-completed') : '' ?>"><?= $currentStage > 2 ? 'OK' : '2' ?></div>
        <div class="session-stage <?= $currentStage >= 3 ? 'is-active' : '' ?>">3</div>
    </div>

    <section class="card">
        <h1 style="margin:0 0 12px 0; color:#1f2937; font-size:2rem;"><?= htmlspecialchars((string) ($stageContent['title'] ?? 'Escenario dinamico')) ?></h1>
        <div style="color:#6b7280; font-size:0.95rem;">Etapa <?= $currentStage ?> de 3 | Sesion #<?= $sessionId ?></div>
    </section>

    <?php if (!empty($previousDecisions) && $currentStage > 1): ?>
        <section class="session-previous-decisions">
            <h3 style="margin:0 0 12px 0; color:#4b5563; font-size:1.1rem;">Tus decisiones anteriores</h3>
            <?php foreach ($previousDecisions as $decision): ?>
                <div style="padding:8px 0; color:#6b7280;">
                    <strong>Etapa <?= (int) $decision['stage'] ?>:</strong> elegiste la opcion <?= chr(65 + (int) $decision['option_chosen']) ?>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($currentStage === 1): ?>
        <section class="session-context-box">
            <h2 style="margin:0 0 16px 0; color:#065f46; font-size:1.3rem;">Contexto del escenario</h2>
            <div style="color:#065f46; line-height:1.7; margin-bottom:16px;"><?= nl2br(htmlspecialchars((string) ($stageContent['context'] ?? ''))) ?></div>
            <h3 style="margin:16px 0 12px 0; color:#065f46; font-size:1.1rem;">Situacion</h3>
            <div style="color:#065f46; line-height:1.7;"><?= nl2br(htmlspecialchars((string) ($stageContent['situation'] ?? ''))) ?></div>
        </section>
    <?php elseif ($currentStage === 2): ?>
        <section class="session-context-box">
            <h2 style="margin:0 0 16px 0; color:#065f46; font-size:1.3rem;">Consecuencias de tu decision</h2>
            <div style="color:#065f46; line-height:1.7; margin-bottom:16px;"><?= nl2br(htmlspecialchars((string) ($stageContent['consequence'] ?? ''))) ?></div>
            <h3 style="margin:16px 0 12px 0; color:#065f46; font-size:1.1rem;">Nueva situacion</h3>
            <div style="color:#065f46; line-height:1.7;"><?= nl2br(htmlspecialchars((string) ($stageContent['new_situation'] ?? ''))) ?></div>
        </section>
    <?php else: ?>
        <section class="session-context-box">
            <h2 style="margin:0 0 16px 0; color:#065f46; font-size:1.3rem;">Desenlace final</h2>
            <div style="color:#065f46; line-height:1.7; margin-bottom:16px;"><?= nl2br(htmlspecialchars((string) ($stageContent['resolution'] ?? ''))) ?></div>
            <h3 style="margin:16px 0 12px 0; color:#065f46; font-size:1.1rem;">Situacion final</h3>
            <div style="color:#065f46; line-height:1.7;"><?= nl2br(htmlspecialchars((string) ($stageContent['final_situation'] ?? ''))) ?></div>
        </section>
    <?php endif; ?>

    <section class="card mt-6">
        <h2 style="margin:0 0 24px 0; color:#1f2937; font-size:1.5rem;"><?= htmlspecialchars((string) ($stageContent['question'] ?? 'Que decides hacer?')) ?></h2>

        <form id="decision-form" class="session-options">
            <?php foreach (($stageContent['options'] ?? []) as $index => $option): ?>
                <label class="session-option-card" data-index="<?= $index ?>">
                    <input type="radio" name="option" value="<?= $index ?>" required>
                    <div class="session-option-label">
                        <div class="session-option-number"><?= chr(65 + $index) ?></div>
                        <div style="flex:1;">
                            <div style="color:#1f2937; line-height:1.6; font-size:1.05rem;"><?= htmlspecialchars((string) ($option['text'] ?? '')) ?></div>
                        </div>
                    </div>
                </label>
            <?php endforeach; ?>
        </form>

        <div style="margin-top:32px; text-align:center;">
            <button type="button" id="submit-btn" class="session-submit-btn" disabled>
                <span>Confirmar decision</span>
                <svg style="width:20px; height:20px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                </svg>
            </button>
        </div>
    </section>

    <script type="application/json" id="session-play-dynamic-data"><?= json_encode([
        'currentStage' => (int) $currentStage,
        'sessionId' => $sessionId,
        'program' => $program,
        'softSkills' => $softSkills,
        'stageContent' => $stageContent,
        'previousDecisions' => $previousDecisions,
        'puterSettings' => [
            'enabled' => $puterEnabled,
            'autoLogin' => $puterAutoLogin,
            'loginHint' => $puterLoginHint,
            'promptMode' => $puterPromptMode,
        ],
        'csrfToken' => \App\Core\Controller::csrfToken(),
        'routes' => [
            'submitDecision' => Router::url('/sessions/' . $sessionId . '/submit-decision'),
            'results' => Router::url('/sessions/' . $sessionId . '/results'),
            'play' => Router::url('/sessions/' . $sessionId . '/play'),
        ],
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
</div>

<script src="<?= Router::url('/assets/js/pages/session-play-dynamic.js') ?>"></script>
