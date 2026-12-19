<?php

namespace Wexample\SymfonyRemoteWebhook\Tests\Fixtures;

use Wexample\SymfonyRemoteWebhook\Exception\InvalidWebhookException;
use Wexample\SymfonyRemoteWebhook\Interface\WebhookParserInterface;

/**
 * Reads a JSON list, "signed" with the header `x-signature: valid`.
 *
 * @implements WebhookParserInterface<list<string>>
 */
final class SignedListParser implements WebhookParserInterface
{
    /** @var array<string, string> the headers of the last call */
    public array $headers = [];

    public function parseWebhook(
        string $payload,
        array $headers
    ): array {
        $this->headers = $headers;

        if ('valid' !== ($headers['x-signature'] ?? null)) {
            throw new InvalidWebhookException('Bad signature.');
        }

        return json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
    }
}
