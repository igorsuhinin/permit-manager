<?php

declare(strict_types=1);

namespace App\Infrastructure\Configuration;

enum DeploymentPath: string
{
    case InitialSettings = 'INITIAL_SETTINGS_CONFIG';
    case InitialBlacklist = 'INITIAL_BLACKLIST_CONFIG';
    case PublicUi = 'PUBLIC_UI_CONFIG';
    case HistoryLock = 'CHECK_HISTORY_LOCK_FILE';

    /**
     * Only the deployment operator can select these local files. Setup and maintenance
     * need to resolve paths before the files or their parent directories exist.
     *
     * @psalm-taint-escape file
     * @psalm-taint-escape include
     * @psalm-taint-escape ssrf
     * @psalm-taint-escape url_component
     * @psalm-taint-escape url_path
     */
    public function override(): ?string
    {
        $path = getenv($this->value);
        if (false === $path || '' === $path) {
            return null;
        }
        if (
            str_contains(haystack: $path, needle: '://') || str_starts_with(haystack: $path, needle: '//')
            || str_contains(haystack: $path, needle: '\\') || in_array('..', explode('/', $path), true)
            || 0 !== preg_match(pattern: '/[\x00-\x1f\x7f]/', subject: $path)
        ) {
            throw new \RuntimeException($this->value . ' must specify a local file without traversal.');
        }
        if (str_starts_with(haystack: $path, needle: '/')) {
            return $path;
        }
        if (self::HistoryLock === $this) {
            throw new \RuntimeException('CHECK_HISTORY_LOCK_FILE must be absolute.');
        }

        return dirname(__DIR__, 3) . '/' . $path;
    }
}
