<?php

namespace Wexample\SymfonyRemoteWebhook\Helper;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Wexample\SymfonyRemoteWebhook\Exception\InvalidWebhookException;
use Wexample\SymfonyRemoteWebhook\Interface\WebhookParserInterface;

/**
 * What every webhook route does around its parser, so that a provider posting
 * to one family is answered as it is by the next.
 */
final class WebhookHelper
{
    /**
     * The headers as a parser reads them.
     *
     * @return array<string, string>
     */
    public static function getHeaders(Request $request): array
    {
        // The bag keeps its names lowercase already: the first value of each.
        return array_map(static fn (array $values): string => (string) ($values[0] ?? ''), $request->headers->all());
    }

    /**
     * Answers the call: 404 when the provider named in the address takes no
     * webhook, 400 when the call does not verify, else 200 once $handle took
     * what was read.
     *
     * A verified call is acknowledged whatever it reports — an event unknown
     * or already seen —, so that the provider stops posting it. What $handle
     * raises goes through and answers 500: the provider posts again later.
     *
     * @template T
     *
     * @param WebhookParserInterface<T>|null $parser null when the provider is unknown or has no webhook
     * @param callable(T): void              $handle
     */
    public static function receive(
        ?WebhookParserInterface $parser,
        Request $request,
        callable $handle
    ): Response {
        if (null === $parser) {
            return new Response('', Response::HTTP_NOT_FOUND);
        }

        try {
            $news = $parser->parseWebhook($request->getContent(), self::getHeaders($request));
        } catch (InvalidWebhookException) {
            return new Response('', Response::HTTP_BAD_REQUEST);
        }

        $handle($news);

        return new Response('', Response::HTTP_OK);
    }
}
