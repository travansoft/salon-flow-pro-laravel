<?php

namespace App\Services\SuperAdmin;

use App\Models\PaymentGateway;
use App\Repositories\Contracts\PaymentGatewayRepositoryInterface;
use App\Services\Payments\Contracts\PaymentGatewayDriver;
use App\Services\Payments\PaymentGatewayManager;
use DomainException;

class PaymentGatewaySettingsService
{
    public const Modes = ['test', 'live'];

    public function __construct(
        private PaymentGatewayManager $drivers,
        private PaymentGatewayRepositoryInterface $gateways,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    /**
     * @return array<int, array{driver: PaymentGatewayDriver, gateway: PaymentGateway, configured: bool, webhook_url: string}>
     */
    public function overview(): array
    {
        return array_map(function (PaymentGatewayDriver $driver): array {
            $gateway = $this->gateways->ensureExists($driver->code(), $driver->label());

            return [
                'driver' => $driver,
                'gateway' => $gateway,
                'configured' => $driver->hasRequiredCredentials($gateway->credentials ?? []),
                'webhook_url' => route('payments.webhook', ['gateway' => $driver->code()]),
            ];
        }, $this->drivers->all());
    }

    /** @return array{driver: PaymentGatewayDriver, gateway: PaymentGateway, webhook_url: string} */
    public function find(string $code): array
    {
        $driver = $this->drivers->driver($code);

        return [
            'driver' => $driver,
            'gateway' => $this->gateways->ensureExists($code, $driver->label()),
            'webhook_url' => route('payments.webhook', ['gateway' => $code]),
        ];
    }

    /**
     * Blank secret fields keep the stored value, so admins never have to
     * re-enter a key just to change another field.
     *
     * @param  array<string, mixed>  $values
     */
    public function save(string $code, string $mode, array $values): PaymentGateway
    {
        ['driver' => $driver, 'gateway' => $gateway] = $this->find($code);

        $stored = $gateway->credentials ?? [];
        $credentials = [];

        foreach ($driver->credentialFields() as $field) {
            $submitted = $values[$field['key']] ?? null;

            $credentials[$field['key']] = $field['secret'] && ! filled($submitted)
                ? ($stored[$field['key']] ?? null)
                : (filled($submitted) ? trim((string) $submitted) : null);
        }

        $wasEnabled = $gateway->is_enabled;
        $stillComplete = $driver->hasRequiredCredentials($credentials);

        $updated = $this->gateways->update($gateway, [
            'mode' => $mode,
            'credentials' => $credentials,
            'is_enabled' => $wasEnabled && $stillComplete,
        ]);

        $this->activityLogger->log('payment_gateway.updated', "Updated {$driver->label()} gateway settings ({$mode} mode)");

        return $updated;
    }

    /** @throws DomainException when enabling a gateway that has no credentials */
    public function setEnabled(string $code, bool $enabled): PaymentGateway
    {
        ['driver' => $driver, 'gateway' => $gateway] = $this->find($code);

        if ($enabled && ! $driver->hasRequiredCredentials($gateway->credentials ?? [])) {
            throw new DomainException("Add the {$driver->label()} credentials before turning it on.");
        }

        $updated = $this->gateways->update($gateway, ['is_enabled' => $enabled]);

        $state = $enabled ? 'on' : 'off';
        $this->activityLogger->log('payment_gateway.toggled', "Turned {$driver->label()} payments {$state}");

        return $updated;
    }
}
