<?php

namespace Wexample\SymfonyRemoteWebhook\Tests\Unit\Helper;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use UnexpectedValueException;
use Wexample\SymfonyRemoteWebhook\Helper\WebhookHelper;
use Wexample\SymfonyRemoteWebhook\Tests\Fixtures\SignedListParser;

class WebhookHelperTest extends TestCase
{
    public function testHeadersAreLowerCasedAndSingleValued(): void
    {
        $request = $this->request('[]');
        $request->headers->set('X-Forwarded-For', ['10.0.0.1', '10.0.0.2']);

        $headers = WebhookHelper::getHeaders($request);

        $this->assertSame('valid', $headers['x-signature']);
        $this->assertSame('10.0.0.1', $headers['x-forwarded-for']);
    }

    public function testAProviderWithoutWebhookIsNotFound(): void
    {
        $response = WebhookHelper::receive(null, $this->request('[]'), $this->unexpected());

        $this->assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
    }

    public function testACallThatDoesNotVerifyIsRefusedAndNotHandled(): void
    {
        $response = WebhookHelper::receive(new SignedListParser(), $this->request('["a"]', 'forged'), $this->unexpected());

        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
    }

    public function testAVerifiedCallIsHandledThenAcknowledged(): void
    {
        $parser = new SignedListParser();
        $handled = null;

        $response = WebhookHelper::receive($parser, $this->request('["a","b"]'), static function (array $news) use (&$handled): void {
            $handled = $news;
        });

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(['a', 'b'], $handled);
        $this->assertSame('valid', $parser->headers['x-signature']);
    }

    public function testAVerifiedCallReportingNothingIsAcknowledged(): void
    {
        $handled = false;

        $response = WebhookHelper::receive(new SignedListParser(), $this->request('[]'), static function (array $news) use (&$handled): void {
            $handled = [] === $news;
        });

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertTrue($handled);
    }

    public function testWhatTheHandlerRaisesGoesThrough(): void
    {
        $this->expectException(UnexpectedValueException::class);

        WebhookHelper::receive(new SignedListParser(), $this->request('["a"]'), static function (): never {
            throw new UnexpectedValueException('Unknown item.');
        });
    }

    private function unexpected(): callable
    {
        return static fn (): never => self::fail('Nothing was to be handled.');
    }

    private function request(
        string $payload,
        string $signature = 'valid'
    ): Request {
        return Request::create('/_family/webhook/provider', 'POST', server: ['HTTP_X_SIGNATURE' => $signature], content: $payload);
    }
}
