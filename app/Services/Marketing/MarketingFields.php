<?php

namespace App\Services\Marketing;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/**
 * Every setting the marketing panel offers. Validation, the view and edit
 * pages and the change log are all built from this list.
 */
class MarketingFields
{
    public const Text = 'text';

    public const Textarea = 'textarea';

    public const Time = 'time';

    public const Secret = 'secret';

    public const KeyFile = 'key_file';

    public const Salons = 'salons';

    public const GoogleTokenUri = 'https://oauth2.googleapis.com/token';

    /**
     * @return array<string, array{title: string, help: string, fields: array<string, array{label: string, type: string, help: string, rules: array<int, mixed>}>}>
     */
    public static function groups(): array
    {
        $plain = 'not_regex:/[<>]/';

        return [
            'website' => [
                'title' => 'Website',
                'help' => 'Address used in search tags, the support contacts, the WhatsApp button and the app download link.',
                'fields' => [
                    'public_url' => self::field('Public site URL', self::Text, 'The live address, for example https://salon.trava.co.in. Used for canonical tags and the sitemap.', ['max:100', 'regex:#^https://[a-z0-9.-]+\.[a-z]{2,}/?$#']),
                    'support_phone' => self::field('Support phone', self::Text, 'Shown on the website, for example +91 96561 96174. Empty uses that number.', ['max:20', 'regex:/^\+?[0-9][0-9 ]{8,17}[0-9]$/']),
                    'support_email' => self::field('Support email', self::Text, 'Shown on the website. Empty uses salon@trava.co.in.', ['max:100', 'email']),
                    'whatsapp_number' => self::field('WhatsApp number', self::Text, 'Digits only, starting with the country code, for example 919876543210.', ['regex:/^[1-9][0-9]{10,14}$/']),
                    'whatsapp_message' => self::field('WhatsApp message', self::Text, 'The message already typed for the visitor when WhatsApp opens.', ['max:300', $plain]),
                    'play_store_url' => self::field('Play Store link', self::Text, 'Open the app in Google Play, choose Share and copy the link.', ['max:200', 'regex:#^https://play\.google\.com/store/apps/details\?id=[A-Za-z0-9._]+([&A-Za-z0-9=_-]*)$#']),
                ],
            ],
            'ga4' => [
                'title' => 'Google Analytics',
                'help' => 'Loads on public pages after the visitor accepts the consent banner.',
                'fields' => [
                    'measurement_id' => self::field('Measurement ID', self::Text, 'Google Analytics > Admin > Data streams > your web stream. Starts with G-.', ['regex:/^G-[A-Z0-9]{4,20}$/']),
                    'property_id' => self::field('Property ID', self::Text, 'Google Analytics > Admin > Property details. Numbers only.', ['regex:/^[0-9]{5,15}$/']),
                ],
            ],
            'clarity' => [
                'title' => 'Microsoft Clarity',
                'help' => 'Free heatmaps and recordings. Loads after consent; the registration form is masked.',
                'fields' => [
                    'project_id' => self::field('Project ID', self::Text, 'Clarity > your project > Settings > Overview.', ['regex:/^[a-z0-9]{6,20}$/']),
                    'token' => self::field('Data Export API token', self::Secret, 'Clarity > Settings > Data Export > Generate new API token.', ['max:4000', 'regex:/^[A-Za-z0-9._-]{20,}$/']),
                ],
            ],
            'search_console' => [
                'title' => 'Search Console',
                'help' => 'Google search results for the site.',
                'fields' => [
                    'verification_code' => self::field('Verification code', self::Text, 'Search Console > Add property > HTML tag. Paste only the value inside content="...".', ['regex:/^[A-Za-z0-9_-]{20,100}$/']),
                    'property' => self::field('Property name', self::Text, 'Exactly as Search Console shows it: https://salon.trava.co.in/ or sc-domain:trava.co.in.', ['max:150', 'regex:#^(sc-domain:[a-z0-9.-]+|https://[a-z0-9.-]+/)$#']),
                ],
            ],
            'consent' => [
                'title' => 'Consent banner',
                'help' => 'Analytics and Clarity load only after Accept. If this is off, neither loads. Empty fields use the standard wording.',
                'fields' => [
                    'text' => self::field('Banner text', self::Textarea, 'What the visitor reads before choosing.', ['max:500', $plain]),
                    'accept_label' => self::field('Accept button label', self::Text, 'For example: Accept.', ['max:30', $plain]),
                    'reject_label' => self::field('Reject button label', self::Text, 'For example: Reject.', ['max:30', $plain]),
                    'policy_url' => self::field('Privacy policy link', self::Text, 'A page on this site such as /privacy-policy, or a full https address.', ['max:200', 'regex:#^(/(?!/)[A-Za-z0-9/_-]*|https://[^\s<>"\']+)$#']),
                ],
            ],
            'visit_count' => [
                'title' => 'Link visit count',
                'help' => 'Counts on our own server how often each campaign link is opened. Only daily totals are kept: no cookie and nothing about the visitor.',
                'fields' => [],
            ],
            'sheet' => [
                'title' => 'Results sheet',
                'help' => 'Writes daily totals to a Google Sheet.',
                'fields' => [
                    'sheet_id' => self::field('Google Sheet ID', self::Text, 'The long part of the sheet address between /d/ and /edit.', ['regex:/^[A-Za-z0-9_-]{20,100}$/']),
                    'service_account' => self::field('Service account JSON key', self::KeyFile, 'Google Cloud console > IAM & Admin > Service Accounts > your account > Keys > Add key > JSON. Upload the downloaded file.', ['file', 'max:20', self::serviceAccountRule()]),
                    'sync_time' => self::field('Daily sync time', self::Time, 'India time (Asia/Kolkata). Default 06:00.', ['date_format:H:i']),
                ],
            ],
            'test_salons' => [
                'title' => 'Test salons',
                'help' => 'Salons left out of the results sheet. Ticked salons never count towards the launch offer, even when this is switched off.',
                'fields' => [
                    'salon_ids' => self::field('Salons to exclude', self::Salons, 'Tick every salon created for testing.', [Rule::exists(Tenant::class, 'id')]),
                ],
            ],
        ];
    }

    /**
     * @param  array<int, mixed>  $rules
     * @return array{label: string, type: string, help: string, rules: array<int, mixed>}
     */
    private static function field(string $label, string $type, string $help, array $rules): array
    {
        return ['label' => $label, 'type' => $type, 'help' => $help, 'rules' => $rules];
    }

    private static function serviceAccountRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $key = $value instanceof UploadedFile ? json_decode((string) $value->get(), true) : null;

            $valid = is_array($key)
                && ($key['type'] ?? null) === 'service_account'
                && filter_var($key['client_email'] ?? null, FILTER_VALIDATE_EMAIL) !== false
                && str_contains((string) ($key['private_key'] ?? ''), 'PRIVATE KEY')
                // The signed request is sent to this address, so only Google's is accepted.
                && ($key['token_uri'] ?? null) === self::GoogleTokenUri;

            if (! $valid) {
                $fail('Upload the JSON key file of a Google service account.');
            }
        };
    }
}
