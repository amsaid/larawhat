<?php

declare(strict_types=1);

namespace Larawhat\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Illuminate\Http\Client\Response sendText(string $to, string $text, bool $previewUrl = false)
 * @method static \Illuminate\Http\Client\Response sendMessage(\Larawhat\Messages\Contracts\MessageInterface $message, string $to)
 * @method static \Illuminate\Http\Client\Response markAsRead(string $messageId)
 * @method static \Illuminate\Http\Client\Response uploadMedia(string $filePath, string $type)
 * @method static \Illuminate\Http\Client\Response getMedia(string $mediaId)
 * @method static \Illuminate\Http\Client\Response downloadMedia(string $mediaId)
 * @method static \Illuminate\Http\Client\Response deleteMedia(string $mediaId)
 * @method static \Illuminate\Http\Client\Response phoneNumbers()
 * @method static \Illuminate\Http\Client\Response phoneNumber(string $phoneNumberId)
 * @method static \Illuminate\Http\Client\Response businessProfile()
 * @method static \Illuminate\Http\Client\Response updateBusinessProfile(array $data)
 * @method static \Illuminate\Http\Client\Response templates()
 * @method static \Illuminate\Http\Client\Response createTemplate(array $data)
 * @method static \Illuminate\Http\Client\Response deleteTemplate(string $templateName)
 * @method static \Larawhat\Webhook\WebhookHandler webhook()
 * @method static \Illuminate\Http\Client\PendingRequest client()
 * @method static string getApiVersion()
 * @method static string getPhoneNumberId()
 * @method static string|null getBusinessAccountId()
 *
 * @see \Larawhat\Larawhat
 */
class Larawhat extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'larawhat';
    }
}
