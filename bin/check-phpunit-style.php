<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require __DIR__ . '/../vendor/autoload.php';

// DressCode has no PHPUnit rules. Use the installed PHPUnit API so instance
// matchers such as $this->once() stay distinct from static assertions and stubs.
$staticMethods = [];
foreach (new ReflectionClass(TestCase::class)->getMethods(ReflectionMethod::IS_STATIC) as $method) {
    $staticMethods[$method->name] = true;
}

$failed = false;
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../tests'));
foreach ($files as $file) {
    if (!$file instanceof SplFileInfo || !str_ends_with(haystack: $file->getFilename(), needle: 'Test.php')) {
        continue;
    }
    $source = file_get_contents($file->getPathname());
    if (false === $source) {
        throw new RuntimeException('Cannot read ' . $file->getPathname());
    }
    $tokens = PhpToken::tokenize($source);
    $tokens = array_values(array_filter($tokens, static fn(PhpToken $token): bool => !$token->isIgnorable()));
    foreach ($tokens as $index => $token) {
        if (T_STRING !== $token->id || '(' !== ($tokens[$index + 1]->text ?? '') || $index < 2) {
            continue;
        }
        $receiver = $tokens[$index - 2]->text . $tokens[$index - 1]->text;
        if (!in_array($receiver, ['self::', 'static::', '$this->'], true)) {
            continue;
        }
        $expected = match ($token->text) {
            'assertEquals' => 'assertSame',
            'assertNotEquals' => 'assertNotSame',
            default => $token->text,
        };
        if (isset($staticMethods[$expected]) && ('self::' !== $receiver || $expected !== $token->text)) {
            fprintf(STDERR, "%s:%d: Use self::%s().\n", $file->getPathname(), $token->line, $expected);
            $failed = true;
        }
    }
}
exit($failed ? 1 : 0);
