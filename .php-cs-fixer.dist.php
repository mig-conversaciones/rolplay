<?php

declare(strict_types=1);

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(true)
    ->setUnsupportedPhpVersionAllowed(true)
    ->setCacheFile(__DIR__ . '/storage/cache/php-cs-fixer.json')
    ->setRules([
        '@PER-CS' => true,
        'declare_strict_types' => true,
        'no_unused_imports' => true,
        'ordered_imports' => true,
        'single_quote' => true,
        'trailing_comma_in_multiline' => true,
        'void_return' => true,
    ])
    ->setFinder(PhpCsFixer\Finder::create()->in([__DIR__ . '/app', __DIR__ . '/public', __DIR__ . '/scripts', __DIR__ . '/tests'])->exclude('views'));
