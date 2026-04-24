<?php

declare(strict_types=1);

namespace Larawhat\Webhook;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Larawhat\Exceptions\WebhookVerificationException;

class WebhookHandler
{
    /** @var callable|null */
    protected $onMessageCallback = null;

    /** @var callable|null */
    protected $onStatusCallback = null;

    /** @var callable|null */
    protected $onAnyCallback = null;

    public function __construct(
        protected string $verifyToken,
    ) {}

    /**
     * Register a callback for incoming messages.
     *
     * @param  callable(WebhookRequest): mixed  $callback
     */
    public function onMessage(callable $callback): static
    {
        $this->onMessageCallback = $callback;

        return $this;
    }

    /**
     * Register a callback for status updates.
     *
     * @param  callable(WebhookRequest): mixed  $callback
     */
    public function onStatus(callable $callback): static
    {
        $this->onStatusCallback = $callback;

        return $this;
    }

    /**
     * Register a callback for all incoming webhook events.
     *
     * @param  callable(WebhookRequest): mixed  $callback
     */
    public function onAny(callable $callback): static
    {
        $this->onAnyCallback = $callback;

        return $this;
    }

    /**
     * Handle the webhook verification challenge (GET request from Meta).
     */
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && $token === $this->verifyToken && $challenge !== null) {
            return new Response((string) $challenge, 200, ['Content-Type' => 'text/plain']);
        }

        throw new WebhookVerificationException('Webhook verification failed: token mismatch or missing challenge.');
    }

    /**
     * Process an incoming webhook payload (POST request).
     *
     * @return array<string, mixed>
     */
    public function handle(Request $request): array
    {
        $payload = $request->all();

        $webhook = new WebhookRequest($payload);

        if (! $webhook->isValid()) {
            return ['status' => 'ignored', 'reason' => 'invalid payload'];
        }

        // Fire the global callback first
        if ($this->onAnyCallback !== null) {
            call_user_func($this->onAnyCallback, $webhook);
        }

        // Fire message callbacks
        if ($webhook->messages() !== [] && $this->onMessageCallback !== null) {
            call_user_func($this->onMessageCallback, $webhook);
        }

        // Fire status callbacks
        if ($webhook->statuses() !== [] && $this->onStatusCallback !== null) {
            call_user_func($this->onStatusCallback, $webhook);
        }

        return ['status' => 'handled'];
    }
}
