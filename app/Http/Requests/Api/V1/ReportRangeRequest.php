<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class ReportRangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'period' => ['nullable', 'in:today,week,month'],
        ];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function range(string $defaultPeriod = 'month'): array
    {
        $validated = $this->validated();

        if (isset($validated['from'])) {
            $from = Carbon::parse($validated['from'])->startOfDay();

            return [$from, Carbon::parse($validated['to'] ?? $from)->startOfDay()];
        }

        $today = Carbon::today();

        return match ($validated['period'] ?? $defaultPeriod) {
            'today' => [$today->copy(), $today->copy()],
            'week' => [$today->copy()->startOfWeek(), $today->copy()],
            default => [$today->copy()->startOfMonth(), $today->copy()],
        };
    }
}
