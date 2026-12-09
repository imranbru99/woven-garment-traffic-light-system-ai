<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TrafficLightStatus: string implements HasColor, HasLabel
{
    case Green = 'green';
    case Yellow = 'yellow';
    case Red = 'red';
    case Idle = 'idle';

    public function getLabel(): string
    {
        return match ($this) {
            self::Green => __('tls.status.green'),
            self::Yellow => __('tls.status.yellow'),
            self::Red => __('tls.status.red'),
            self::Idle => __('tls.status.idle'),
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Green => 'success',
            self::Yellow => 'warning',
            self::Red => 'danger',
            self::Idle => 'gray',
        };
    }

    public function hexColor(): string
    {
        return match ($this) {
            self::Green => '#16a34a',
            self::Yellow => '#eab308',
            self::Red => '#dc2626',
            self::Idle => '#64748b',
        };
    }

    public function isAlertable(): bool
    {
        return $this === self::Red;
    }
}
