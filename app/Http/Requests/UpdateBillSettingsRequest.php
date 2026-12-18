<?php

namespace App\Http\Requests;

use App\Models\Bill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBillSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'shop_gstin' => $this->filled('shop_gstin') ? strtoupper(trim((string) $this->input('shop_gstin'))) : null,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'shop_gstin' => ['nullable', 'string', 'size:15', 'regex:'.StoreBillRequest::GSTIN_PATTERN],
            'shop_state' => ['nullable', 'string', 'max:100'],
            'shop_email' => ['nullable', 'email', 'max:255'],
            'number_prefix' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\/\-]+$/'],
            'default_gst_rate' => ['required', Rule::in(array_map('strval', Bill::GST_RATES))],
            'prices_include_gst' => ['required', 'in:0,1'],
            'gst_bill_by_default' => ['required', 'in:0,1'],
            'gst_bill_title' => ['required', 'string', 'max:60'],
            'plain_bill_title' => ['required', 'string', 'max:60'],
            'terms' => ['nullable', 'string', 'max:2000'],
            'footer_note' => ['nullable', 'string', 'max:255'],
            'default_options' => ['nullable', 'array'],
            'default_options.*' => [Rule::in(array_keys(Bill::DISPLAY_OPTIONS))],
            'custom_fields' => ['nullable', 'array', 'max:'.Bill::CUSTOM_FIELD_SLOTS],
            'custom_fields.*' => ['nullable', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'shop_gstin.regex' => 'Shop GSTIN is not valid. It has 15 characters, e.g. 09ABCDE1234F1Z5.',
            'shop_gstin.size' => 'Shop GSTIN is not valid. It has 15 characters, e.g. 09ABCDE1234F1Z5.',
            'number_prefix.regex' => 'Bill number prefix can only use letters, numbers, "-" and "/".',
        ];
    }
}
