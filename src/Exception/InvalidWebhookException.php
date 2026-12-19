<?php

namespace Wexample\SymfonyRemoteWebhook\Exception;

use RuntimeException;

/**
 * The call is not what it claims to be: its signature is missing or does not
 * verify, or the secret to verify it with is not set. Nothing of it is read.
 */
class InvalidWebhookException extends RuntimeException
{
}
