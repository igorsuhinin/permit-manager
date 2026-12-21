<?php

declare(strict_types=1);

namespace Tests\Functional;

use App\Infrastructure\Configuration\DeploymentPath;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(DeploymentPath::class)]
final class DeploymentPathTest extends TestCase
{
    #[DataProvider('unsafePaths')]
    public function testUnsafeOverridesFailBeforeFileAccess(DeploymentPath $setting, string $path): void
    {
        $key = $setting->value;
        $previous = getenv($key);
        try {
            putenv($key . '=' . $path);
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessageIsOrContains($key);
            $setting->override();
        } finally {
            putenv(false === $previous ? $key : $key . '=' . $previous);
        }
    }

    /** @return iterable<string, array{DeploymentPath, string}> */
    public static function unsafePaths(): iterable
    {
        yield 'wrapper' => [DeploymentPath::InitialSettings, 'php://memory'];
        yield 'remote' => [DeploymentPath::HistoryLock, 'https://example.invalid/lock'];
        yield 'relative lock' => [DeploymentPath::HistoryLock, 'lock'];
        yield 'traversal' => [DeploymentPath::InitialBlacklist, 'private/../public/index.php'];
        yield 'network' => [DeploymentPath::PublicUi, '//server/ui.php'];
        yield 'backslash' => [DeploymentPath::PublicUi, '..\\ui.php'];
        yield 'control' => [DeploymentPath::PublicUi, "ui\n.php"];
    }
}
