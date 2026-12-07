<?php

declare(strict_types=1);

use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$sourceDirectories = glob(__DIR__.'/modules/*/*/src', GLOB_ONLYDIR) ?: [];
$finder = (new Finder())->in($sourceDirectories);

return (new Config())
    ->setUsingCache(false)
    ->setFinder($finder)
    ->setRules([
        '@Symfony' => true,
        'blank_line_before_statement' => [
            'statements' => ['break', 'continue', 'do', 'for', 'foreach', 'if', 'return', 'switch', 'throw', 'try', 'while'],
        ],
        'braces_position' => [
            'allow_single_line_anonymous_functions' => false,
            'allow_single_line_empty_anonymous_classes' => false,
        ],
        'phpdoc_line_span' => [
            'other' => 'multi',
            'trait_import' => 'multi',
        ],
    ]);
