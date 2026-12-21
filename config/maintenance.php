<?php

declare(strict_types=1);

use App\Infrastructure\Configuration\DeploymentPath;

return [
    'retention_days' => 90,
    'batch_size' => 500,
    'max_batches' => 10,
    // Use the same absolute private path across releases and cron invocations.
    'lock_file' => DeploymentPath::HistoryLock->override()
        ?? dirname(__DIR__) . '/protected/maintenance/check-history.lock',
];
