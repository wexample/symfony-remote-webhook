<?php

namespace Wexample\SymfonyRemoteWebhook\Interface;

use Wexample\SymfonyRemoteWebhook\Exception\InvalidWebhookException;

/**
 * A remote that posts its news rather than waiting to be asked. A family of
 * providers extends it to say what its news is read into.
 *
 * @template T
 */
interface WebhookParserInterface
{
    /**
     * Verifies the signature, then reduces the call to what it reports.
     *
     * @param array<string, string> $headers lower-cased names, the first value of each
     *
     * @return T
     *
     * @throws InvalidWebhookException when the signature does not verify
     */
    public function parseWebhook(
        string $payload,
        array $headers
    ): mixed;
}
