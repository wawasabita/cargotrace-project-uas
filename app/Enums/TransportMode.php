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
            self::Sea => 'Sea Freight',
            self::Air => 'Air Freight',
            self::Land => 'Road Freight',
            self::Multimodal => 'Multimodal',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Sea => 'Sea',
            self::Air => 'Air',
            self::Land => 'Road',
            self::Multimodal => 'Multi',
        };
    }

    public function vehicleLabel(): string
    {
        return match ($this) {
            self::Sea => 'Vessel',
            self::Air => 'Aircraft',
            self::Land => 'Truck / Fleet',
            self::Multimodal => 'Carrier Unit',
        };
    }

    public function referenceLabel(): string
    {
        return match ($this) {
            self::Sea => 'Voyage',
            self::Air => 'Flight',
            self::Land => 'Trip',
            self::Multimodal => 'Ref',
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
