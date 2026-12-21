<?php

declare(strict_types=1);

namespace App\Infrastructure\Logging;

use Monolog\Logger;
use Sentry\ClientBuilder;
use Sentry\Dsn;
use Sentry\SentrySdk;

final readonly class SentryIntegration
{
    public function __construct(private SentryPrivacy $privacy) {}

    /** @param array<string, mixed> $options */
    public function configure(Logger $logger, array $options): Logger
    {
        if (null === ($options['dsn'] ?? null) || '' === $options['dsn']) {
            return $logger;
        }
        try {
            if (!is_string($options['dsn'])) {
                throw new \InvalidArgumentException('Sentry DSN must be a string.');
            }
            Dsn::createFromString($options['dsn']);
            $client = ClientBuilder::create(array_replace($options, [
                'default_integrations' => false,
                'data_collection' => [
                    'user_info' => false,
                    'cookies' => ['mode' => 'off'],
                    'http_headers' => ['mode' => 'off'],
                    'http_bodies' => [],
                    'url_query_params' => ['mode' => 'off'],
                    'gen_ai' => ['inputs' => false, 'outputs' => false],
                    'database_query_data' => false,
                    'queues' => false,
                    'stack_frame_variables' => false,
                    'frame_context_lines' => 0,
                ],
                'attach_stacktrace' => false,
                'max_request_body_size' => 'never',
                'max_value_length' => 1024,
                'send_client_reports' => false,
                'before_send_metric' => static fn(): null => null,
                'max_breadcrumbs' => 0,
                'server_name' => '',
                'traces_sample_rate' => 0.0,
                'profiles_sample_rate' => 0.0,
                'profile_session_sample_rate' => 0.0,
                'http_connect_timeout' => 1,
                'http_timeout' => 2,
                'before_send' => $this->privacy->event(...),
                'before_send_log' => $this->privacy->log(...),
            ]))->getClient();
            SentrySdk::init($client);
            $logger->pushHandler(new SentryHandler());
        } catch (\Throwable $exception) {
            error_log('Sentry could not be configured; error_type=' . $exception::class);
        }

        return $logger;
    }

    public static function flush(): void
    {
        if (!class_exists(SentrySdk::class, false)) {
            return;
        }
        try {
            SentrySdk::flush(2);
        } catch (\Throwable $exception) {
            error_log('Sentry flush failed; error_type=' . $exception::class);
        }
    }
}
