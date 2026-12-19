`symfony-remote-webhook` holds what a remote posting its news has in common with the next one, whatever it posts: a payment that moved, a document delivered.

- `WebhookParserInterface` is the capability a provider offers: verify the signature, reduce the call to what it reports. A family extends it to name what that is — `symfony-remote-payment` reads a `PaymentNotification`, `symfony-remote-peppol` a list of transmissions and received documents.
- `InvalidWebhookException` is what a parser raises for a call that does not verify.
- `WebhookHelper::receive()` is the answer every webhook route gives: 404 for a provider taking no webhook, 400 for a call that does not verify, 200 once what was read is handled.

It declares no service and no route: the route belongs to the family, at `/_<family>/webhook/{provider}`.
