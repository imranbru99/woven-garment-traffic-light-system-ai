<?php

namespace App\Providers;

use App\Contracts\AiProvider;
use App\Contracts\HardwareTransport;
use App\Contracts\SmsGateway;
use App\Services\Ai\AiManager;
use App\Services\Hardware\HttpHardwareTransport;
use App\Services\Hardware\MqttHardwareTransport;
use App\Services\Sms\GenericHttpSmsGateway;
use App\Services\Sms\LogSmsGateway;
use App\Services\Sms\TwilioSmsGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SmsGateway::class, function (): SmsGateway {
            return match (config('sms.driver', 'log')) {
                'http' => new GenericHttpSmsGateway,
                'twilio' => new TwilioSmsGateway,
                default => new LogSmsGateway,
            };
        });

        $this->app->bind(AiProvider::class, function ($app): AiProvider {
            return $app->make(AiManager::class)->driver();
        });

        $this->app->bind(HardwareTransport::class, function (): HardwareTransport {
            return match (config('hardware.driver', 'http')) {
                'mqtt' => new MqttHardwareTransport,
                default => new HttpHardwareTransport,
            };
        });
    }

    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(180)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('hardware', function (Request $request): Limit {
            return Limit::perMinute(120)->by((string) ($request->header('X-Device-Uid') ?: $request->ip()));
        });
    }
}
