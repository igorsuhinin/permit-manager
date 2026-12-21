<?php

declare(strict_types=1);

namespace App\Infrastructure\Logging;

use Monolog\Handler\WhatFailureGroupHandler;
use Monolog\Level;
use Sentry\Monolog\ExceptionToSentryIssueHandler;
use Sentry\Monolog\LogsHandler;

final class SentryHandler extends WhatFailureGroupHandler
{
    public function __construct()
    {
        parent::__construct([
            new ExceptionToSentryIssueHandler(Level::Error),
            new LogsHandler(Level::Info),
        ]);
    }
}
