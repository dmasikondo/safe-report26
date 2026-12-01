<?php

namespace App\Notifications\Concerns;

/**
 * For queued notifications that are also shown in the app: the in-app copy
 * is stored straight away, while the email waits for the queue worker. Staff
 * then see the notification even when the worker or the mail server is down,
 * and a slow mail server never holds up the request.
 */
trait DeliversInAppImmediately
{
    /**
     * Queue connection per channel. Channels not listed use the default connection.
     *
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return [
            'database' => 'sync',
        ];
    }
}
