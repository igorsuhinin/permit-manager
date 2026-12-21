<?php

declare(strict_types=1);

use App\Infrastructure\Configuration\DeploymentPath;

return DeploymentPath::InitialSettings->override() ?? dirname(__DIR__) . '/protected/initial-settings.php';
