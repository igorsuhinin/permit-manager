<?php

declare(strict_types=1);

namespace Tests\Support;

final class PermitTestKey
{
    /**
     * Public test vector input shared by the independent signature and URL expectations.
     *
     * @psalm-taint-escape hardcoded_secret
     */
    public static function vector(): string
    {
        return str_repeat('h', 32);
    }
}
