<?php

namespace App\Services\Marketing;

/**
 * What the public website needs from the marketing settings. Only the public
 * layout receives this, so nothing here reaches the salon or platform panels.
 */
class PublicSite
{
    public const DefaultSupportPhone = '+91 96561 96174';

    public const DefaultSupportEmail = 'salon@trava.co.in';

    private const ConsentDefaults = [
        'text' => 'We use Google Analytics and Microsoft Clarity to understand how visitors use this site. Nothing is loaded unless you accept.',
        'accept_label' => 'Accept',
        'reject_label' => 'Reject',
    ];

    public function __construct(private MarketingSettings $settings) {}

    public static function isSandbox(string $host): bool
    {
        return str_contains($host, 'sandbox');
    }

    public function url(string $path): string
    {
        $path = trim($path, '/');

        return $this->settings->publicUrl().($path === '' ? '' : "/{$path}");
    }

    public function verificationCode(): ?string
    {
        return $this->settings->value('search_console', 'verification_code');
    }

    public function supportPhone(): string
    {
        return $this->settings->value('website', 'support_phone') ?? self::DefaultSupportPhone;
    }

    public function supportPhoneLink(): string
    {
        return 'tel:'.str_replace(' ', '', $this->supportPhone());
    }

    public function supportEmail(): string
    {
        return $this->settings->value('website', 'support_email') ?? self::DefaultSupportEmail;
    }

    public function whatsappUrl(): ?string
    {
        $number = $this->settings->value('website', 'whatsapp_number');

        if ($number === null) {
            return null;
        }

        $message = $this->settings->value('website', 'whatsapp_message');

        return "https://wa.me/{$number}".($message === null ? '' : '?text='.rawurlencode($message));
    }

    public function playStoreUrl(): ?string
    {
        return $this->settings->value('website', 'play_store_url');
    }

    /**
     * Null when there is nothing to load, or no banner to ask permission with.
     *
     * @return ?array{ga: ?string, clarity: ?string, text: string, accept_label: string, reject_label: string, policy_url: string}
     */
    public function analytics(): ?array
    {
        $ga = $this->settings->value('ga4', 'measurement_id');
        $clarity = $this->settings->value('clarity', 'project_id');

        if (! $this->settings->enabled('consent') || ($ga === null && $clarity === null)) {
            return null;
        }

        $banner = [];

        foreach (self::ConsentDefaults as $field => $default) {
            $banner[$field] = $this->settings->value('consent', $field) ?? $default;
        }

        return [
            'ga' => $ga,
            'clarity' => $clarity,
            ...$banner,
            'policy_url' => $this->settings->value('consent', 'policy_url') ?? route('privacy', [], false),
        ];
    }
}
