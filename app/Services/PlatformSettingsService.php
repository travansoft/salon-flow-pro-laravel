<?php

namespace App\Services;

use App\Repositories\Contracts\PlatformSettingRepositoryInterface;

class PlatformSettingsService
{
    public const TrialDays = 'trial_days';

    public const DefaultTrialDays = 14;

    public const TrialPlanSlug = 'trial_plan_slug';

    public const UpiId = 'payment_upi_id';

    public const UpiQrPath = 'payment_upi_qr_path';

    public const UpiEnabled = 'payment_upi_enabled';

    public const BankEnabled = 'payment_bank_enabled';

    public const BankHolder = 'payment_bank_holder';

    public const BankAccountNumber = 'payment_bank_account_number';

    public const BankIfsc = 'payment_bank_ifsc';

    public const BankName = 'payment_bank_name';

    public const BankBranch = 'payment_bank_branch';

    public const BankAccountType = 'payment_bank_account_type';

    public const PaymentNote = 'payment_note';

    public const MailMailer = 'mail_mailer';

    public const MailHost = 'mail_host';

    public const MailPort = 'mail_port';

    public const MailEncryption = 'mail_encryption';

    public const MailUsername = 'mail_username';

    public const MailPassword = 'mail_password';

    public const MailFromAddress = 'mail_from_address';

    public const MailFromName = 'mail_from_name';

    public const MailGraphTenantId = 'mail_graph_tenant_id';

    public const MailGraphClientId = 'mail_graph_client_id';

    public const MailGraphClientSecret = 'mail_graph_client_secret';

    public function __construct(private PlatformSettingRepositoryInterface $settings) {}

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->settings->get($key) ?? $default;
    }

    /** @return array<string, ?string> */
    public function all(): array
    {
        return $this->settings->all();
    }

    /** @param array<string, mixed> $values */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->settings->set($key, $value === null ? null : (string) $value);
        }
    }

    public function trialDays(): int
    {
        return (int) $this->get(self::TrialDays, (string) self::DefaultTrialDays);
    }

    public function trialPlanSlug(): string
    {
        return $this->get(self::TrialPlanSlug, 'growth');
    }

    /**
     * @return array{
     *     upi: array{enabled: bool, id: ?string, qr_path: ?string},
     *     bank: array{enabled: bool, holder: ?string, account_number: ?string, ifsc: ?string, bank_name: ?string, branch: ?string, account_type: ?string},
     *     note: ?string,
     * }
     */
    public function paymentInstructions(): array
    {
        $all = $this->settings->all();

        return [
            'upi' => [
                'enabled' => ($all[self::UpiEnabled] ?? '0') === '1',
                'id' => $all[self::UpiId] ?? null,
                'qr_path' => $all[self::UpiQrPath] ?? null,
            ],
            'bank' => [
                'enabled' => ($all[self::BankEnabled] ?? '0') === '1',
                'holder' => $all[self::BankHolder] ?? null,
                'account_number' => $all[self::BankAccountNumber] ?? null,
                'ifsc' => $all[self::BankIfsc] ?? null,
                'bank_name' => $all[self::BankName] ?? null,
                'branch' => $all[self::BankBranch] ?? null,
                'account_type' => $all[self::BankAccountType] ?? null,
            ],
            'note' => $all[self::PaymentNote] ?? null,
        ];
    }
}
