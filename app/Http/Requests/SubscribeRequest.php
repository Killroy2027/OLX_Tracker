<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubscribeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => [
                'required',
                'url',
                'regex:/' . config('olx.url_pattern') . '/',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $host = parse_url($value, PHP_URL_HOST);
                    if (!in_array($host, ['olx.ua', 'www.olx.ua'], true)) {
                        $fail(__('messages.validation.olx_url'));
                    }
                },
            ],
            'email' => ['required', 'email'],
        ];
    }

    public function messages(): array
    {
        return [
            'url.regex' => __('messages.validation.olx_url'),
        ];
    }
}
