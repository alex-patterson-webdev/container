<?php

declare(strict_types=1);

$finder = PhpCsFixer\Finder::create()
    ->files()
    ->name('*.php')
    ->in([
        __DIR__ . '/src',
        __DIR__ . '/test',
    ])
    ->exclude([
        'coverage',
        'vendor',
    ]);

return new PhpCsFixer\Config()
    ->setRiskyAllowed(false)
    ->setCacheFile('/tmp/container-php-cs-fixer.cache')
    ->setRules([
        '@PSR12' => true,
        'array_syntax' => ['syntax' => 'short'],
        'no_unused_imports' => true,
        'single_quote' => true,
        'trailing_comma_in_multiline' => [
            'after_heredoc' => true,
            'elements' => ['arrays'],
        ],
    ])
    ->setFinder($finder);
