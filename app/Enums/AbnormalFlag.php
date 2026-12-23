<?php

namespace App\Enums;

enum AbnormalFlag: string
{
    case Normal = 'normal';
    case Low = 'low';
    case High = 'high';
    case CriticalLow = 'critical_low';
    case CriticalHigh = 'critical_high';
    case Abnormal = 'abnormal';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Low => 'Low',
            self::High => 'High',
            self::CriticalLow => 'Critical Low',
            self::CriticalHigh => 'Critical High',
            self::Abnormal => 'Abnormal',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $flag): string => $flag->value, self::cases());
    }
}
