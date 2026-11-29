<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;
use PhpCsFixer\Runner\Parallel\ParallelConfigFactory;

$finder = Finder::create()
    ->in(array_filter(
        [__DIR__ . '/src', __DIR__ . '/config', __DIR__ . '/routes', __DIR__ . '/public', __DIR__ . '/tests'],
        'is_dir',
    ))
    ->append(glob(__DIR__ . '/*.php'));

return (new Config())
    ->setParallelConfig(ParallelConfigFactory::detect())
    ->setRiskyAllowed(true)
    ->setCacheFile(__DIR__ . '/.php-cs-fixer.cache')
    ->setFinder($finder)
    ->setRules([
        '@PER-CS2x0' => true,
        'declare_strict_types' => true,
        'final_class' => true,
        'no_unused_imports' => true,
        'single_line_empty_body' => false,
    ]);
