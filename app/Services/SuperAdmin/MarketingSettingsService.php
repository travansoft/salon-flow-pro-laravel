<?php

namespace App\Services\SuperAdmin;

use App\Services\Marketing\MarketingFields;
use App\Services\Marketing\MarketingSettings;
use App\Services\PlatformSettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;

class MarketingSettingsService
{
    public function __construct(
        private MarketingSettings $settings,
        private PlatformSettingsService $platformSettings,
        private SuperAdminActivityLogger $activityLogger,
    ) {}

    /** @param array<string, mixed> $input validated input for one group */
    public function save(string $group, bool $enabled, array $input): void
    {
        $values = [MarketingSettings::key($group, 'enabled') => $enabled ? '1' : '0'];
        $changes = [];

        if ($this->settings->enabled($group) !== $enabled) {
            $changes[] = 'switched '.($enabled ? 'on' : 'off');
        }

        foreach (MarketingFields::groups()[$group]['fields'] as $field => $definition) {
            $key = MarketingSettings::key($group, $field);
            $value = $input[$field] ?? null;

            if (in_array($definition['type'], [MarketingFields::Secret, MarketingFields::KeyFile], true)) {
                if (blank($value)) {
                    continue;
                }

                if ($value instanceof UploadedFile) {
                    $value = (string) $value->get();
                    $values[MarketingSettings::key($group, 'account_email')] = json_decode($value, true)['client_email'];
                }

                $values[$key] = Crypt::encryptString($value);
                $changes[] = "{$definition['label']} replaced";

                continue;
            }

            if ($definition['type'] === MarketingFields::Salons) {
                $value = json_encode(array_map('intval', array_values($value ?? [])));
            }

            $value = filled($value) ? (string) $value : null;
            $before = $this->settings->saved($group, $field);
            $values[$key] = $value;

            if ($before !== $value) {
                $changes[] = "{$definition['label']}: ".($before ?? 'empty').' -> '.($value ?? 'empty');
            }
        }

        $this->platformSettings->setMany($values);
        $this->settings->forget();

        $this->log($group, $changes);
    }

    public function removeSecret(string $group, string $field): void
    {
        $values = [MarketingSettings::key($group, $field) => null];

        if (MarketingFields::groups()[$group]['fields'][$field]['type'] === MarketingFields::KeyFile) {
            $values[MarketingSettings::key($group, 'account_email')] = null;
        }

        $this->platformSettings->setMany($values);
        $this->settings->forget();

        $this->log($group, [MarketingFields::groups()[$group]['fields'][$field]['label'].' removed']);
    }

    /** @param array<int, string> $changes one log entry each, so long values are not cut off together */
    private function log(string $group, array $changes): void
    {
        $title = MarketingFields::groups()[$group]['title'];

        foreach ($changes as $change) {
            $this->activityLogger->log('marketing_settings.updated', "{$title}: {$change}");
        }
    }
}
