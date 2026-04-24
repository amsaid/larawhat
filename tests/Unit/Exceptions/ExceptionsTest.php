<?php

declare(strict_types=1);

namespace Larawhat\Tests\Unit\Exceptions;

use Exception;
use Larawhat\Exceptions\AuthenticationException;
use Larawhat\Exceptions\InvalidArgumentException;
use Larawhat\Exceptions\LarawhatException;
use Larawhat\Exceptions\RateLimitException;
use Larawhat\Exceptions\WebhookVerificationException;
use PHPUnit\Framework\TestCase;

class ExceptionsTest extends TestCase
{
    public function test_larawhat_exception_is_throwable(): void
    {
        $exception = new LarawhatException('Test error');
        $this->assertInstanceOf(Exception::class, $exception);
        $this->assertSame('Test error', $exception->getMessage());
        $this->assertSame(0, $exception->getCode());
    }

    public function test_larawhat_exception_with_code(): void
    {
        $exception = new LarawhatException('Error', 500);
        $this->assertSame(500, $exception->getCode());
    }

    public function test_authentication_exception_extends_larawhat_exception(): void
    {
        $exception = new AuthenticationException('Auth failed');
        $this->assertInstanceOf(LarawhatException::class, $exception);
        $this->assertSame('Auth failed', $exception->getMessage());
    }

    public function test_rate_limit_exception_extends_larawhat_exception(): void
    {
        $exception = new RateLimitException('Rate limit exceeded');
        $this->assertInstanceOf(LarawhatException::class, $exception);
        $this->assertSame('Rate limit exceeded', $exception->getMessage());
    }

    public function test_invalid_argument_exception_extends_larawhat_exception(): void
    {
        $exception = new InvalidArgumentException('Invalid type');
        $this->assertInstanceOf(LarawhatException::class, $exception);
        $this->assertSame('Invalid type', $exception->getMessage());
    }

    public function test_webhook_verification_exception_extends_larawhat_exception(): void
    {
        $exception = new WebhookVerificationException('Verification failed');
        $this->assertInstanceOf(LarawhatException::class, $exception);
        $this->assertSame('Verification failed', $exception->getMessage());
    }
}
