<?php

declare(strict_types=1);

use Ibexa\CodeStyle\PhpCsFixer\Sets\Ibexa46RuleSet;

$config = (new Ibexa46RuleSet())->buildConfig();
$config->setRules(array_merge($config->getRules(), [
    // Ibexa's rule set enforces an Ibexa copyright header, this package is MIT-licensed.
    'header_comment' => false,
]));
$config->setFinder(
    PhpCsFixer\Finder::create()
        ->in(__DIR__ . '/src')
        ->in(__DIR__ . '/tests')
        ->files()->name('*.php')
);

return $config;
