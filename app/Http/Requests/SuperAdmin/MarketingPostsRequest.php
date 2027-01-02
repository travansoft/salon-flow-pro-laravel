<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\Marketing\MarketingSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MarketingPostsRequest extends FormRequest
{
    private const DefaultDays = 30;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $today = now(MarketingSettings::Timezone);

        $this->merge([
            'from' => $this->input('from') ?: $today->copy()->subDays(self::DefaultDays - 1)->toDateString(),
            'to' => $this->input('to') ?: $today->toDateString(),
        ]);
    }
}
