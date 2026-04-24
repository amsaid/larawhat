<?php

declare(strict_types=1);

namespace Larawhat\Tests;

use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            \Larawhat\LarawhatServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('larawhat', [
            'api_version' => 'v22.0',
            'access_token' => 'test-token',
            'phone_number_id' => '123456789',
            'business_account_id' => '987654321',
            'webhook' => [
                'verify_token' => 'webhook-secret',
                'path' => '/api/whatsapp/webhook',
                'name' => 'larawhat.webhook',
            ],
            'http' => [
                'timeout' => 30,
                'retry_times' => 3,
                'retry_sleep' => 100,
            ],
        ]);
    }
}
