<?php
/**
 * @var list<array{skill: string, average: float, cases: int}> $skills De la más baja a la más alta
 * @var string $empty
 */
?>
<section class="card" aria-labelledby="competencias">
    <h2 id="competencias">Resultados por competencia</h2>
<?php if ($skills === []): ?>
    <p class="mt-3 text-muted"><?= e($empty) ?></p>
<?php else: ?>
    <p class="hint">Promedio sobre 100 en los casos terminados. Las primeras son las que más conviene reforzar.</p>
    <div class="mt-4 grid gap-4 md:grid-cols-2">
<?php foreach ($skills as $skill): ?>
        <div class="skill"><span><?= e(label($skill['skill'])) ?> <span class="hint">· <?= $skill['cases'] ?> <?= $skill['cases'] === 1 ? 'caso' : 'casos' ?></span></span><span class="tabular-nums"><?= percent($skill['average']) ?></span><?= meter($skill['average'], label($skill['skill'])) ?></div>
<?php endforeach ?>
    </div>
<?php endif ?>
</section>
