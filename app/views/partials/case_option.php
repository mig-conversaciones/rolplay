<?php
/**
 * @var int|string $i
 * @var int|string $j
 * @var array<string, mixed> $option
 * @var list<string> $skills
 * @var array<string, list<string>> $errors
 */
$name = "decisions[{$i}][options][{$j}]";
?>
<fieldset class="well form rounded-2xl p-4" data-option-index="<?= $j ?>">
    <legend class="float-left">Opción <span data-letter><?= is_int($j) ? chr(65 + $j) : '' ?></span></legend>
    <?= field("{$name}[text]", 'Qué puede hacer', ['id' => "d{$i}-o{$j}-texto", 'type' => 'textarea', 'value' => $option['text'], 'errors' => $errors, 'attrs' => ['class' => 'input min-h-20', 'required' => true, 'maxlength' => 1000, 'rows' => 2]]) ?>
    <?= field("{$name}[feedbackText]", 'Qué ocurre y por qué', ['id' => "d{$i}-o{$j}-explicacion", 'type' => 'textarea', 'value' => $option['feedbackText'], 'errors' => $errors, 'attrs' => ['class' => 'input min-h-20', 'maxlength' => 1000, 'rows' => 2]]) ?>
    <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,7.5rem),1fr))] items-end gap-4" data-scores>
<?php foreach ($skills as $k => $skill): ?>
        <?= \App\Core\View::partial('partials/case_score', ['i' => $i, 'j' => $j, 'k' => $k, 'skill' => $skill, 'value' => $option['scores'][$k] ?? '', 'errors' => $errors]) ?>
<?php endforeach ?>
    </div>
    <div data-needs-js hidden><button type="button" class="btn btn-quiet btn-danger" data-remove-option><?= icon('trash') ?>Quitar opción</button></div>
</fieldset>
