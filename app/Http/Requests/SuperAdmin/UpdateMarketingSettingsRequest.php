<?php

namespace App\Http\Requests\SuperAdmin;

use App\Services\Marketing\MarketingFields;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMarketingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $rules = ['enabled' => ['nullable', 'boolean']];

        foreach ($this->fields() as $name => $field) {
            if ($field['type'] === MarketingFields::Salons) {
                $rules[$name] = ['nullable', 'array'];
                $rules["{$name}.*"] = $field['rules'];

                continue;
            }

            $rules[$name] = ['nullable', ...$field['rules']];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return array_map(fn (array $field): string => $field['label'], $this->fields());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'regex' => 'The :attribute is not in the expected format. See the help text below the field.',
            'not_regex' => 'The :attribute cannot contain < or >.',
        ];
    }

    /** @return array<string, array{label: string, type: string, help: string, rules: array<int, mixed>}> */
    private function fields(): array
    {
        return MarketingFields::groups()[$this->route('group')]['fields'];
    }
}
