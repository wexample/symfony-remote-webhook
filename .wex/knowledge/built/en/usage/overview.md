A family of providers names what its webhooks are read into, by extending the parser:

```php
/**
 * @extends WebhookParserInterface<list<Delivery>>
 */
interface DeliveryWebhookParserInterface extends CarrierProviderInterface, WebhookParserInterface
{
    /**
     * @return list<Delivery>
     */
    public function parseWebhook(string $payload, array $headers): array;
}
```

A provider implements it: the signature first, `InvalidWebhookException` when it does not verify, then the reading. The headers come with lower-cased names, the first value of each.

```php
public function parseWebhook(string $payload, array $headers): array
{
    if (! hash_equals(hash_hmac('sha256', $payload, $this->secret), $headers['x-carrier-signature'] ?? '')) {
        throw new InvalidWebhookException('Bad signature.');
    }

    // …
}
```

The family's route hands the call over, and says what to do with what was read:

```php
#[Route(path: '/_delivery/webhook/{provider}', name: 'delivery_webhook', methods: ['POST'])]
public function webhook(string $provider, Request $request): Response
{
    return WebhookHelper::receive(
        $this->registry->findWebhookParser($provider),   // null: unknown provider, or one taking no webhook
        $request,
        fn (array $deliveries) => $this->deliveryService->update($deliveries)
    );
}
```

| Case | Answer |
|---|---|
| No parser under that name | 404 |
| `InvalidWebhookException` | 400, nothing handled |
| Verified, whatever it reports — an event unknown or already seen | 200: the provider stops posting it |
| The handler raises | 500, the exception going through: the provider posts again later |
