<?php

namespace App\Enums;

enum SampleType: string
{
    case Blood = 'blood';
    case Serum = 'serum';
    case Plasma = 'plasma';
    case Urine = 'urine';
    case Stool = 'stool';
    case Swab = 'swab';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Blood => 'Blood',
            self::Serum => 'Serum',
            self::Plasma => 'Plasma',
            self::Urine => 'Urine',
            self::Stool => 'Stool',
            self::Swab => 'Swab',
            self::Other => 'Other',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
