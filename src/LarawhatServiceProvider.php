<?php

declare(strict_types=1);

namespace Larawhat;

use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Larawhat\Webhook\WebhookHandler;

class LarawhatServiceProvider extends ServiceProvider
{
    /**
     * Register the package services.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/larawhat.php',
            'larawhat',
        );

        $this->app->singleton('larawhat', function ($app) {
            return new Larawhat(
                $app->make(HttpFactory::class),
                $app->make('config')->get('larawhat'),
            );
        });

        $this->app->alias('larawhat', Larawhat::class);
    }

    /**
     * Bootstrap the package services.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/larawhat.php' => config_path('larawhat.php'),
        ], 'larawhat-config');

        $this->registerWebhookRoute();
    }

    /**
     * Register the webhook route if configured.
     */
    protected function registerWebhookRoute(): void
    {
        $config = $this->app->make('config')->get('larawhat');
        $webhookPath = $config['webhook']['path'] ?? null;
        $webhookRouteName = $config['webhook']['name'] ?? 'larawhat.webhook';

        if ($webhookPath === null) {
            return;
        }

        /** @var Router $router */
        $router = $this->app->make(Router::class);

        $router->match(['GET', 'POST'], $webhookPath, function (\Illuminate\Http\Request $request) use ($config) {
            /** @var Larawhat $larawhat */
            $larawhat = app('larawhat');

            $handler = new WebhookHandler(
                $config['webhook']['verify_token'] ?? '',
            );

            if ($request->isMethod('GET')) {
                return $handler->verify($request);
            }

            $handler->handle($request);

            return response()->json(['status' => 'handled']);
        })->name($webhookRouteName);
    }
}
