<?php

declare(strict_types=1);

use App\Core\Router;

$session = $session ?? null;
$decisions = $decisions ?? [];
?>
<?php if (!$session): ?>
    <section class="card">
        <h2 style="margin-top:0;">Sesion no disponible</h2>
        <a class="btn btn-primary" href="<?= Router::url('/profile') ?>">Volver al perfil</a>
    </section>
    <?php return; ?>
<?php endif; ?>

<section class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:start;">
        <div>
            <h2 style="margin:0 0 6px 0;">Detalle de sesion #
                <?= (int) $session['id'] ?>
            </h2>
            <p class="muted" style="margin:0;">
                <?= htmlspecialchars((string) ($session['scenario_title'] ?? 'Escenario')) ?>
            </p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a class="btn" style="border:1px solid #e5e7eb;" href="<?= Router::url('/profile') ?>">Perfil</a>
            <a class="btn btn-primary"
                href="<?= Router::url('/scenarios/' . (int) ($session['scenario_id'] ?? 0)) ?>">Jugar de nuevo</a>
        </div>
    </div>
</section>

<section class="neu-flat p-6 rounded-2xl mb-6 mt-4">
    <h3 class="text-2xl font-bold text-neu-text-main mb-6 mt-0">Resumen</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6">
        <div class="neu-inset p-5 rounded-xl text-center flex flex-col justify-center bg-white">
            <div class="text-sm font-medium text-neu-text-light mb-1">Puntaje final</div>
            <div class="text-3xl font-black text-neu-primary"><?= (int) ($session['final_score'] ?? 0) ?></div>
        </div>
        <div class="neu-inset p-5 rounded-xl text-center flex flex-col justify-center bg-white">
            <div class="text-sm font-medium text-neu-text-light mb-1">Progreso</div>
            <div class="text-3xl font-black text-neu-primary">
                <?= (int) round((float) ($session['completion_percentage'] ?? 0)) ?>%</div>
        </div>
        <div class="neu-inset p-5 rounded-xl text-center flex flex-col justify-center bg-white">
            <div class="text-sm font-medium text-neu-text-light mb-1">Decisiones</div>
            <div class="text-3xl font-black text-neu-primary"><?= (int) ($session['decisions_count'] ?? 0) ?></div>
        </div>
        <div class="neu-inset p-5 rounded-xl text-center flex flex-col justify-center bg-white">
            <div class="text-sm font-medium text-neu-text-light mb-1">Inicio</div>
            <div class="text-lg font-bold text-neu-primary mt-1">
                <?= htmlspecialchars((string) ($session['started_at'] ?? '')) ?></div>
        </div>
    </div>

    <?php $scores = $session['scores'] ?? []; ?>
    <?php if (!empty($scores)): ?>
        <div class="mt-6 pt-6 border-t border-neu-shadow-dark flex flex-wrap gap-3">
            <span class="text-sm font-semibold text-neu-text-light w-full">Impacto por competencia:</span>
            <?php foreach ($scores as $k => $v): ?>
                <span class="px-3 py-1.5 bg-neu-background rounded-lg text-sm font-medium text-neu-text-main shadow-sm border border-neu-border">
                    <?= htmlspecialchars((string) $k) ?>: <span class="font-bold <?= $v >= 0 ? 'text-green-600' : 'text-red-600' ?>"><?= (int) $v ?></span>
                </span>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="mt-4 text-sm text-neu-text-light italic">Sin impactos acumulados aun.</div>
    <?php endif; ?>
</section>

<section class="neu-flat p-6 rounded-2xl mb-8">
    <h3 class="text-2xl font-bold text-neu-text-main mb-6 mt-0">Decisiones tomadas</h3>
    <?php if (empty($decisions)): ?>
        <div class="neu-inset p-8 rounded-xl text-center text-neu-text-light italic">
            Aun no hay decisiones registradas para esta sesion.
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 gap-4">
            <?php foreach ($decisions as $d): ?>
                <?php
                $ft = strtolower((string) ($d['feedback_type'] ?? 'neutral'));
                $ftLabels = ['good' => 'Bueno', 'bad' => 'Malo', 'neutral' => 'Neutral', 'god' => 'Bueno'];
                $ftLabel = $ftLabels[$ft] ?? ucfirst($ft);
                $badgeClasses = $ft === 'good' ? 'bg-green-50 text-green-700 border-green-200' : ($ft === 'bad' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-blue-50 text-blue-700 border-blue-200');
                ?>
                <article class="neu-inset p-5 rounded-xl bg-white border border-neu-border">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-3">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg bg-neu-background flex items-center justify-center font-bold text-neu-primary">
                                <?= (int) ($d['step_number'] ?? 0) + 1 ?>
                            </div>
                            <span class="font-bold text-neu-text-main text-lg italic">
                                Opción <?= chr(65 + (int) ($d['option_chosen'] ?? 0)) ?>
                            </span>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border <?= $badgeClasses ?>">
                            <?= htmlspecialchars($ftLabel) ?>
                        </span>
                    </div>

                    <?php $impact = $d['scores_impact'] ?? []; ?>
                    <?php if (!empty($impact)): ?>
                        <div class="flex flex-wrap gap-2 mb-3">
                            <?php foreach ($impact as $k => $v): ?>
                                <span class="text-xs px-2 py-1 bg-black/5 rounded text-neu-text-main">
                                    <?= htmlspecialchars((string) $k) ?>: <span class="font-bold <?= $v >= 0 ? 'text-green-600' : 'text-red-600' ?>"><?= (int) $v ?></span>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="text-xs text-neu-text-light flex items-center gap-1">
                        <i class="far fa-clock"></i>
                        <?= htmlspecialchars((string) ($d['timestamp'] ?? '')) ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>