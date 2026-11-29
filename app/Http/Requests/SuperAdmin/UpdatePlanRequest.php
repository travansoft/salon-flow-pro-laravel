<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Validation\Rule;

class UpdatePlanRequest extends StorePlanRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['slug'] = ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('plans', 'slug')->ignore($this->route('plan'))];

        return $rules;
    }
}
