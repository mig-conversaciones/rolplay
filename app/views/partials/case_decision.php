<?php
/**
 * @var int|string $i
 * @var array<string, mixed> $decision
 * @var list<string> $skills
 * @var array<string, list<string>> $errors
 */
$number = is_int($i) ? $i + 1 : '';
?>
<section class="card stack" data-decision="<?= $i ?>">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 tabindex="-1">Decisión <span data-number><?= $number ?></span></h2>
        <button type="button" class="btn btn-quiet btn-danger" data-remove-decision data-needs-js hidden><?= icon('trash') ?>Quitar decisión</button>
    </div>
    <?= field("decisions[{$i}][text]", 'Situación', ['id' => "d{$i}-texto", 'type' => 'textarea', 'value' => $decision['text'], 'errors' => $errors, 'attrs' => ['required' => true, 'maxlength' => 3000, 'rows' => 3]]) ?>
    <div class="stack" data-options>
<?php foreach ($decision['options'] as $j => $option): ?>
        <?= \App\Core\View::partial('partials/case_option', ['i' => $i, 'j' => $j, 'option' => $option, 'skills' => $skills, 'errors' => $errors]) ?>
<?php endforeach ?>
    </div>
    <div data-needs-js hidden><button type="button" class="btn btn-quiet" data-add-option><?= icon('plus') ?>Agregar opción</button></div>
</section>
