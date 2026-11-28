<?php

namespace App\Http\Requests\Incentive;

use App\Enums\CatalogItemType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class IncentiveMonthRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'type' => ['nullable', Rule::enum(CatalogItemType::class)],
        ];
    }

    public function type(): CatalogItemType
    {
        return CatalogItemType::tryFrom((string) $this->validated('type')) ?? CatalogItemType::Service;
    }

    public function month(): Carbon
    {
        $month = $this->validated('month');

        if (! $month) {
            return Carbon::now()->startOfMonth();
        }

        return Carbon::createFromFormat('!Y-m', $month);
    }
}
