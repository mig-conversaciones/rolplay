<?php
/**
 * @var int|string $i
 * @var int|string $j
 * @var int|string $k
 * @var string $skill
 * @var string $value
 * @var array<string, list<string>> $errors
 */
use App\Services\ScenarioReviewService as Review;

$name = "decisions[{$i}][options][{$j}][scores][{$k}]";
$id = "d{$i}-o{$j}-p{$k}";
$messages = $errors[$name] ?? [];
?>
<div class="field" data-score="<?= $k ?>">
    <label for="<?= $id ?>" class="hint"><?= e(label($skill)) ?></label>
    <input<?= attrs(['class' => 'input', 'type' => 'number', 'id' => $id, 'name' => $name, 'value' => $value, 'min' => -Review::MAX_POINTS, 'max' => Review::MAX_POINTS, 'step' => 1, 'aria-invalid' => $messages === [] ? null : 'true', 'aria-describedby' => $messages === [] ? null : "{$id}-error"]) ?>>
<?php if ($messages !== []): ?>
    <p class="error" id="<?= $id ?>-error"><?= e(implode(' ', $messages)) ?></p>
<?php endif ?>
</div>
