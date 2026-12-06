<?php

namespace App\Enums;

enum PlanFeature: string
{
    case Billing = 'billing';
    case Appointments = 'appointments';
    case Clients = 'clients';
    case Expenses = 'expenses';
    case Inventory = 'inventory';
    case Incentives = 'incentives';
    case Reports = 'reports';
    case Bridal = 'bridal';
    case ConsolidatedReports = 'consolidated_reports';

    public function label(): string
    {
        return match ($this) {
            self::ConsolidatedReports => 'Consolidated reports',
            default => ucfirst($this->value),
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $feature): string => $feature->value, self::cases());
    }
}
