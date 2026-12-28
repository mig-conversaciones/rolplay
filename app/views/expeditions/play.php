<?php
/**
 * @var int $expeditionId
 * @var array<string, mixed> $scenario
 * @var array<string, mixed> $puter
 * @var bool $usesPuter
 * @var int $stop
 * @var int $stops
 * @var int $seed
 */
use App\Services\ExpeditionRules;

$final = $stop === $stops - 1;
?>
<div class="screen" data-screen="case">
    <header class="bar">
        <a class="tool" href="<?= e(url("/expeditions/{$expeditionId}")) ?>"><?= icon('back') ?><span class="bar-text">Mapa</span></a>
        <h1 class="bar-title"><?= e($scenario['title']) ?></h1>
    </header>
    <div class="hud" id="estado" hidden></div>
    <div class="scene scene-case"><canvas aria-hidden="true"></canvas></div>
    <section class="talk" id="intro" aria-labelledby="intro-nombre">
        <p class="talk-name" id="intro-nombre"><?= $final ? 'Caso final' : 'Parada ' . ($stop + 1) ?></p>
        <div class="talk-body">
            <p class="kicker"><?= e(label($scenario['area'])) ?> · <?= e(label($scenario['difficulty'])) ?></p>
            <p class="situation"><?= e($scenario['description']) ?></p>
            <div class="row"><button type="button" class="btn" id="empezar"><?= icon('play') ?>Entrar al caso</button></div>
            <noscript><p class="note">Activa JavaScript en tu navegador para jugar este caso.</p></noscript>
        </div>
    </section>
    <section id="juego" aria-label="Caso" hidden></section>
<?= $usesPuter ? \App\Core\View::partial('partials/puter_notice') : '' ?>
<script type="application/json" id="datos"><?= json_for_script([
    'startUrl' => url("/api/expeditions/{$expeditionId}/case"),
    'hintUrl' => url("/api/expeditions/{$expeditionId}/hint"),
    'sessionUrl' => url('/api/sessions/'),
    'mapUrl' => url("/expeditions/{$expeditionId}"),
    'puter' => $usesPuter ? $puter : null,
    'place' => ExpeditionRules::place((string) $scenario['area']),
    'final' => $final,
    'seed' => $seed,
    'scenario' => ['title' => $scenario['title'], 'description' => $scenario['description'], 'area' => label($scenario['area'])],
]) ?></script>
</div>
