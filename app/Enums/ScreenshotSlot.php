<?php

namespace App\Enums;

/** The public site screenshots, in their standard order. */
enum ScreenshotSlot: string
{
    case Appointments = 'appointments';
    case Clients = 'clients';
    case Services = 'services';
    case BridalEvents = 'bridal-events';
    case Inventory = 'inventory';
    case Computer = 'computer';

    private const GrowthLabel = 'Growth plan and above';

    /** @return array<int, self> */
    public static function phones(): array
    {
        return array_values(array_filter(self::cases(), fn (self $slot): bool => ! $slot->isComputer()));
    }

    public function isComputer(): bool
    {
        return $this === self::Computer;
    }

    public function title(): string
    {
        return match ($this) {
            self::Appointments => 'Appointments',
            self::Clients => 'Clients',
            self::Services => 'Services',
            self::BridalEvents => 'Bridal events',
            self::Inventory => 'Inventory',
            self::Computer => 'Computer screen',
        };
    }

    public function defaultCaption(): string
    {
        return match ($this) {
            self::Appointments => "See the whole day's bookings, staff and services on one screen.",
            self::Clients => 'Find any client by name or phone number.',
            self::Services => 'Keep your service menu and prices in one place.',
            self::BridalEvents => "See each event's date, total and advance.",
            self::Inventory => 'See what is running low before it runs out.',
            self::Computer => 'The same bookings on a computer, in the web admin.',
        };
    }

    public function defaultLabel(): string
    {
        return match ($this) {
            self::BridalEvents, self::Inventory => self::GrowthLabel,
            default => '',
        };
    }

    public function alt(): string
    {
        return match ($this) {
            self::Appointments => "Phone screen listing a day's appointments with time, client, service, staff member and status.",
            self::Clients => 'Phone screen with a search box for name or phone above the client list.',
            self::Services => 'Phone screen listing services with category, duration and price.',
            self::BridalEvents => 'Phone screen listing upcoming bridal events with date, client, total and advance.',
            self::Inventory => 'Phone screen listing products with stock on hand and reorder level, low stock marked.',
            self::Computer => "Web admin on a computer showing a day's appointments in a table with time, client, staff, service and status.",
        };
    }

    /** Path of the built-in image under public/, without extension. */
    public function path(): string
    {
        return $this->isComputer() ? 'images/screenshots/web/appointments' : "images/screenshots/mobile/{$this->value}";
    }

    /** @return array{0: int, 1: int} width and height of the built-in PNG */
    public function builtInSize(): array
    {
        return $this->isComputer() ? [2880, 1800] : [1236, 2676];
    }

    /** @return array{small: int, large: int} */
    public function webpWidths(): array
    {
        return $this->isComputer() ? ['small' => 800, 'large' => 1600] : ['small' => 400, 'large' => 800];
    }
}
