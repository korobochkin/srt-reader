<?php

declare(strict_types=1);

if (\PHP_SAPI !== 'cli') {
    exit(1);
}

require_once __DIR__ . '/../../vendor/autoload.php';

use Korobochkin\SrtReader\SrtParser;
use Phplrt\Source\FileSource;

try {
    $isError = false;

    $content = FileSource::createFromPathname(__DIR__ . '/../../tmp/test.srt');
    $parser = new SrtParser();
    $ast = $parser->parse($content);

    foreach ($ast as $block) {
        echo 'The block #' . $block->getIndex() . '. With the text: ' . $block->getText() . \PHP_EOL;
    }
} catch (\Exception $exception) {
    $isError = true;
    echo "Parse error: " . $exception->getMessage() . \PHP_EOL;
}

exit($isError ? 1 : 0);
