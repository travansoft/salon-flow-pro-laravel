<?php

namespace App\Services;

class RecoverySettingsService
{
    public const LinkMinutes = 'recovery_link_minutes';

    public const EmailLimit = 'recovery_email_limit';

    public const IpLimit = 'recovery_ip_limit';

    public const LoginLimit = 'login_attempt_limit';

    public const RecoverySubject = 'recovery_mail_subject';

    public const RecoveryIntro = 'recovery_mail_intro';

    public const ChangedSubject = 'password_changed_mail_subject';

    public const ChangedIntro = 'password_changed_mail_intro';

    public const ConfirmSubject = 'confirm_email_mail_subject';

    public const ConfirmIntro = 'confirm_email_mail_intro';

    public const OwnerChangedSubject = 'owner_email_changed_mail_subject';

    public const OwnerChangedIntro = 'owner_email_changed_mail_intro';

    public const Defaults = [
        self::LinkMinutes => '60',
        self::EmailLimit => '3',
        self::IpLimit => '10',
        self::LoginLimit => '5',
        self::RecoverySubject => 'Get back into your Trava Salon account',
        self::RecoveryIntro => 'Someone asked for the login details of this email address. Your accounts are below. You can log in with your current password, or set a new one.',
        self::ChangedSubject => 'Your Trava Salon password was changed',
        self::ChangedIntro => 'The password of your account was changed and you have been signed out on other devices. If this was not you, ask your salon owner or contact Trava Salon support.',
        self::ConfirmSubject => 'Confirm your email address for Trava Salon',
        self::ConfirmIntro => 'Confirm this email address so you can use it to get back into your account.',
        self::OwnerChangedSubject => 'The owner email of your Trava Salon account was changed',
        self::OwnerChangedIntro => 'Trava Salon support changed the owner email of your salon. If you did not ask for this, contact us at once.',
    ];

    public function __construct(private PlatformSettingsService $settings) {}

    public function text(string $key): string
    {
        $value = $this->settings->get($key);

        return filled($value) ? $value : self::Defaults[$key];
    }

    public function linkMinutes(): int
    {
        return (int) $this->text(self::LinkMinutes);
    }

    public function emailLimit(): int
    {
        return (int) $this->text(self::EmailLimit);
    }

    public function ipLimit(): int
    {
        return (int) $this->text(self::IpLimit);
    }

    public function loginLimit(): int
    {
        return (int) $this->text(self::LoginLimit);
    }

    /** @return array<string, string> */
    public function values(): array
    {
        $values = [];

        foreach (array_keys(self::Defaults) as $key) {
            $values[$key] = $this->text($key);
        }

        return $values;
    }

    /** @param array<string, mixed> $values */
    public function save(array $values): void
    {
        $this->settings->setMany(array_intersect_key($values, self::Defaults));
    }
}
