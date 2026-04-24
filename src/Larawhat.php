<?php

declare(strict_types=1);

namespace Larawhat;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Larawhat\Exceptions\AuthenticationException;
use Larawhat\Exceptions\LarawhatException;
use Larawhat\Exceptions\RateLimitException;
use Larawhat\Messages\Contracts\MessageInterface;
use Larawhat\Webhook\WebhookHandler;

class Larawhat
{
    const BASE_URL = 'https://graph.facebook.com';

    protected string $apiVersion;
    protected string $accessToken;
    protected string $phoneNumberId;
    protected ?string $businessAccountId = null;

    /** @var array<string, mixed> */
    protected array $httpConfig;

    /** @var array<string, mixed> */
    protected array $webhookConfig;

    public function __construct(
        protected HttpFactory $http,
        array $config,
    ) {
        $this->apiVersion = $config['api_version'] ?? 'v22.0';
        $this->accessToken = $config['access_token'] ?? '';
        $this->phoneNumberId = $config['phone_number_id'] ?? '';
        $this->businessAccountId = $config['business_account_id'] ?? null;
        $this->httpConfig = $config['http'] ?? [];
        $this->webhookConfig = $config['webhook'] ?? [];
    }

    public function getApiVersion(): string
    {
        return $this->apiVersion;
    }

    public function getPhoneNumberId(): string
    {
        return $this->phoneNumberId;
    }

    public function getBusinessAccountId(): ?string
    {
        return $this->businessAccountId;
    }

    /**
     * Get the underlying HTTP client with authentication configured.
     */
    public function client(): PendingRequest
    {
        $client = $this->http->baseUrl(self::BASE_URL.'/'.$this->apiVersion)
            ->withToken($this->accessToken)
            ->acceptJson()
            ->asJson()
            ->timeout($this->httpConfig['timeout'] ?? 30);

        if (isset($this->httpConfig['retry_times'])) {
            $client->retry(
                $this->httpConfig['retry_times'],
                $this->httpConfig['retry_sleep'] ?? 100,
                throw: false,
            );
        }

        return $client;
    }

    /**
     * Send a text message.
     *
     * @throws LarawhatException
     */
    public function sendText(string $to, string $text, bool $previewUrl = false): Response
    {
        return $this->sendMessage(new Messages\TextMessage($text, $previewUrl), $to);
    }

    /**
     * Send a message using a MessageInterface object.
     *
     * @throws LarawhatException
     */
    public function sendMessage(MessageInterface $message, string $to): Response
    {
        $payload = $message->toPayload($to);

        $response = $this->client()->post(
            "/{$this->phoneNumberId}/messages",
            $payload,
        );

        return $this->handleResponse($response);
    }

    /**
     * Mark a message as read.
     *
     * @throws LarawhatException
     */
    public function markAsRead(string $messageId): Response
    {
        $response = $this->client()->post(
            "/{$this->phoneNumberId}/messages",
            [
                'messaging_product' => 'whatsapp',
                'status' => 'read',
                'message_id' => $messageId,
            ],
        );

        return $this->handleResponse($response);
    }

    /**
     * Upload media to WhatsApp servers.
     *
     * @param  string  $filePath  Absolute path to the file
     * @param  string  $type  MIME type (e.g. 'image/jpeg', 'audio/mpeg')
     * @return \Illuminate\Http\Client\Response
     *
     * @throws LarawhatException
     */
    public function uploadMedia(string $filePath, string $type): Response
    {
        $response = $this->http->baseUrl(self::BASE_URL.'/'.$this->apiVersion)
            ->withToken($this->accessToken)
            ->timeout($this->httpConfig['timeout'] ?? 30)
            ->attach('file', file_get_contents($filePath), basename($filePath))
            ->post("/{$this->phoneNumberId}/media", [
                'messaging_product' => 'whatsapp',
                'type' => $type,
            ]);

        return $this->handleResponse($response);
    }

    /**
     * Get media metadata by media ID.
     */
    public function getMedia(string $mediaId): Response
    {
        $response = $this->client()->get("/{$mediaId}");

        return $this->handleResponse($response);
    }

    /**
     * Download media content by media ID. Returns the raw HTTP response.
     */
    public function downloadMedia(string $mediaId): Response
    {
        $media = $this->getMedia($mediaId);

        if ($media->failed()) {
            return $media;
        }

        $url = $media->json('url');

        if ($url === null) {
            throw new LarawhatException('Media URL not found in response.');
        }

        $response = $this->http->baseUrl(self::BASE_URL.'/'.$this->apiVersion)
            ->withToken($this->accessToken)
            ->timeout($this->httpConfig['timeout'] ?? 30)
            ->get($url);

        return $response;
    }

    /**
     * Delete media by media ID.
     */
    public function deleteMedia(string $mediaId): Response
    {
        $response = $this->client()->delete("/{$mediaId}");

        return $this->handleResponse($response);
    }

    // ─── Phone Numbers ───────────────────────────────────────────

    /**
     * Get all phone numbers associated with the business account.
     */
    public function phoneNumbers(): Response
    {
        $this->requireBusinessAccountId();

        $response = $this->client()->get("/{$this->businessAccountId}/phone_numbers");

        return $this->handleResponse($response);
    }

    /**
     * Get a specific phone number's details.
     */
    public function phoneNumber(string $phoneNumberId): Response
    {
        $response = $this->client()->get("/{$phoneNumberId}");

        return $this->handleResponse($response);
    }

    // ─── Business Profile ────────────────────────────────────────

    /**
     * Get the business profile information.
     */
    public function businessProfile(): Response
    {
        $response = $this->client()->get(
            "/{$this->phoneNumberId}/whatsapp_business_profile",
            ['fields' => 'about,address,description,email,websites,profile_picture_url']
        );

        return $this->handleResponse($response);
    }

    /**
     * Update the business profile.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateBusinessProfile(array $data): Response
    {
        $response = $this->client()->post(
            "/{$this->phoneNumberId}/whatsapp_business_profile",
            [
                'messaging_product' => 'whatsapp',
                ...$data,
            ],
        );

        return $this->handleResponse($response);
    }

    // ─── Message Templates ───────────────────────────────────────

    /**
     * Get all message templates for the business account.
     */
    public function templates(): Response
    {
        $this->requireBusinessAccountId();

        $response = $this->client()->get("/{$this->businessAccountId}/message_templates");

        return $this->handleResponse($response);
    }

    /**
     * Create a new message template.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTemplate(array $data): Response
    {
        $this->requireBusinessAccountId();

        $response = $this->client()->post(
            "/{$this->businessAccountId}/message_templates",
            $data,
        );

        return $this->handleResponse($response);
    }

    /**
     * Delete a message template.
     */
    public function deleteTemplate(string $templateName): Response
    {
        $this->requireBusinessAccountId();

        $response = $this->client()->delete(
            "/{$this->businessAccountId}/message_templates",
            ['name' => $templateName, 'hsm_id' => $templateName],
        );

        return $this->handleResponse($response);
    }

    // ─── Webhook ─────────────────────────────────────────────────

    /**
     * Create a WebhookHandler instance for processing incoming webhooks.
     */
    public function webhook(): WebhookHandler
    {
        $verifyToken = $this->webhookConfig['verify_token'] ?? '';

        return new WebhookHandler($verifyToken);
    }

    // ─── Internal ────────────────────────────────────────────────

    /**
     * Handle the HTTP response, throwing on errors.
     *
     * @throws AuthenticationException
     * @throws RateLimitException
     * @throws LarawhatException
     */
    protected function handleResponse(Response $response): Response
    {
        if ($response->successful()) {
            return $response;
        }

        $status = $response->status();
        $body = $response->json();

        $error = $body['error'] ?? [];
        $message = $error['message'] ?? $response->body();

        return match (true) {
            $status === 401 || $status === 403 => throw new AuthenticationException(
                "WhatsApp API authentication failed: {$message}"
            ),
            $status === 429 => throw new RateLimitException(
                "WhatsApp API rate limit exceeded: {$message}"
            ),
            default => throw new LarawhatException(
                "WhatsApp API error (HTTP {$status}): {$message}",
                $status,
            ),
        };
    }

    /**
     * Ensure a business account ID is configured.
     *
     * @throws LarawhatException
     */
    protected function requireBusinessAccountId(): void
    {
        if ($this->businessAccountId === null) {
            throw new LarawhatException(
                'Business Account ID (WHATSAPP_BUSINESS_ACCOUNT_ID) is required for this operation.'
            );
        }
    }
}
