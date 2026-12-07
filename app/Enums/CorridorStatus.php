<?php

namespace App\Enums;

enum CorridorStatus: string
{
    case Active = 'ACTIVE';
    case Restricted = 'RESTRICTED';
    case Blocked = 'BLOCKED';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('Active'),
            self::Restricted => __('Restricted'),
            self::Blocked => __('Blocked'),
        };
    }

    public function isBlocked(): bool
    {
        return $this === self::Blocked;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
