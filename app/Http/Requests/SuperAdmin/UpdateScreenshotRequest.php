<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\ScreenshotSlot;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class UpdateScreenshotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $computer = ScreenshotSlot::from($this->route('slot'))->isComputer();
        $plain = 'not_regex:/[<>]/';

        return [
            'caption' => ['nullable', 'string', 'max:200', $plain],
            'label' => ['nullable', 'string', 'max:60', $plain],
            'order' => $computer ? ['prohibited'] : ['required', 'integer', 'between:1,'.count(ScreenshotSlot::phones())],
            // The size limits keep resizing within PHP's memory limit.
            'image' => [
                'nullable',
                'file',
                'mimes:png',
                'max:1024',
                $computer
                    ? 'dimensions:min_width=1600,max_width=4000,max_height=2600'
                    : 'dimensions:min_width=800,max_width=2000,max_height=4000',
                $this->orientationRule($computer),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $size = ScreenshotSlot::from($this->route('slot'))->isComputer()
            ? 'Use a landscape PNG between 1600 and 4000 pixels wide, up to 2600 tall.'
            : 'Use a portrait PNG between 800 and 2000 pixels wide, up to 4000 tall.';

        return [
            'image.dimensions' => $size,
            'not_regex' => 'The :attribute cannot contain < or >.',
        ];
    }

    private function orientationRule(bool $landscape): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($landscape): void {
            $size = $value instanceof UploadedFile ? @getimagesize($value->getPathname()) : false;

            if ($size && ($size[0] > $size[1]) !== $landscape) {
                $fail($landscape ? 'Use a landscape image for the computer screen.' : 'Use a portrait image for a phone screen.');
            }
        };
    }
}
