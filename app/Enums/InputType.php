<?php

namespace App\Enums;

enum InputType: string
{
    case Numeric = 'numeric';
    case Text = 'text';
    case Select = 'select';

    public function label(): string
    {
        return match ($this) {
            self::Numeric => 'Numeric',
            self::Text => 'Text',
            self::Select => 'Select',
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
