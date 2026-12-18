<?php

namespace App\Http\Requests;

use App\Models\Bill;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBillRequest extends FormRequest
{
    public const GSTIN_PATTERN = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/';

    public function authorize(): bool
    {
        return $this->user() && $this->user()->isActive();
    }

    /**
     * Drop empty rows left in the form and tidy the GSTIN before validating.
     */
    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->filter(fn ($item) => is_array($item) && (filled($item['product_id'] ?? null) || filled($item['name'] ?? null)))
            ->values()
            ->all();

        $this->merge([
            'items' => $items,
            'customer_gstin' => $this->filled('customer_gstin') ? strtoupper(trim((string) $this->input('customer_gstin'))) : null,
            'is_gst_bill' => $this->boolean('is_gst_bill'),
            'is_inter_state' => $this->boolean('is_inter_state'),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'bill_date' => ['required', 'date', 'before_or_equal:today'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'customer_gstin' => ['nullable', 'string', 'size:15', 'regex:'.self::GSTIN_PATTERN],
            'is_gst_bill' => ['boolean'],
            'is_inter_state' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],

            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.name' => ['required_without:items.*.product_id', 'nullable', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'items.*.gst_rate' => ['required', 'numeric', 'min:0', 'max:100'],

            'options' => ['nullable', 'array'],
            'options.*' => [Rule::in(array_keys(Bill::DISPLAY_OPTIONS))],
            'custom_fields' => ['nullable', 'array', 'max:'.Bill::CUSTOM_FIELD_SLOTS],
            'custom_fields.*' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one item to the bill.',
            'items.min' => 'Add at least one item to the bill.',
            'items.*.name.required_without' => 'Every extra item needs a name.',
            'items.*.quantity.min' => 'Quantity must be at least 1.',
            'customer_gstin.regex' => 'Customer GSTIN is not valid. It has 15 characters, e.g. 09ABCDE1234F1Z5.',
            'customer_gstin.size' => 'Customer GSTIN is not valid. It has 15 characters, e.g. 09ABCDE1234F1Z5.',
            'bill_date.before_or_equal' => 'Bill date cannot be in the future.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items.*.quantity' => 'quantity',
            'items.*.unit_price' => 'price',
            'items.*.gst_rate' => 'GST rate',
            'items.*.product_id' => 'product',
        ];
    }
}
