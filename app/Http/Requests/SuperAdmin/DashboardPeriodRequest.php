<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class DashboardPeriodRequest extends FormRequest
{
    public const Periods = [
        '7d' => ['label' => 'Last 7 days', 'days' => 7],
        '30d' => ['label' => 'Last 30 days', 'days' => 30],
        '90d' => ['label' => 'Last 90 days', 'days' => 90],
        '365d' => ['label' => 'Last 12 months', 'days' => 365],
    ];

    public const DefaultPeriod = '30d';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::in(array_keys(self::Periods))],
        ];
    }

    public function period(): string
    {
        return $this->validated('period') ?? self::DefaultPeriod;
    }

    public function days(): int
    {
        return self::Periods[$this->period()]['days'];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function range(): array
    {
        $to = now();

        return [$to->copy()->subDays($this->days() - 1)->startOfDay(), $to];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public function previousRange(): array
    {
        [$from] = $this->range();

        return [$from->copy()->subDays($this->days()), $from->copy()->subSecond()];
    }
}
