<?php

declare(strict_types=1);

use Phplrt\Compiler\Compiler;
use Phplrt\Source\FileSource;

if (\PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/../../vendor/autoload.php';

try {
    $isError = false;
    new Compiler()
        ->load(FileSource::createFromPathname(__DIR__ . '/../../grammar/srt.pp3'))
        ->generate()
        ->withNamespaceName('Korobochkin\SrtReader')
        ->withClassName('SrtGrammar')
        ->save(__DIR__ . '/../../grammar/SrtParser.php');
} catch (\Exception $exception) {
    $isError = true;
    echo 'Error: ' . $exception->getMessage() . \PHP_EOL;
}

exit($isError ? 1 : 0);
