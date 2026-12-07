<?php

namespace App\Enums;

enum TransportMode: string
{
    case Sea = 'sea';
    case Air = 'air';
    case Land = 'land';
    case Multimodal = 'multimodal';

    public function label(): string
    {
        return match ($this) {
            self::Sea => __('Sea Freight'),
            self::Air => __('Air Freight'),
            self::Land => __('Road Freight'),
            self::Multimodal => __('Multimodal'),
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Sea => __('Sea'),
            self::Air => __('Air'),
            self::Land => __('Road'),
            self::Multimodal => __('Multi'),
        };
    }

    public function vehicleLabel(): string
    {
        return match ($this) {
            self::Sea => __('Vessel'),
            self::Air => __('Aircraft'),
            self::Land => __('Truck / Fleet'),
            self::Multimodal => __('Carrier Unit'),
        };
    }

    public function referenceLabel(): string
    {
        return match ($this) {
            self::Sea => __('Voyage'),
            self::Air => __('Flight'),
            self::Land => __('Trip'),
            self::Multimodal => __('Ref'),
        };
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
