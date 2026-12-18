<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    /**
     * Sections that can be shown or hidden on a printed bill, with the label shown next to each checkbox.
     *
     * @var array<string, string>
     */
    public const DISPLAY_OPTIONS = [
        'show_shop_gstin' => 'Shop GSTIN number',
        'show_shop_address' => 'Shop address',
        'show_shop_phone' => 'Shop phone number',
        'show_customer_details' => 'Customer name, phone & address',
        'show_customer_gstin' => 'Customer GSTIN',
        'show_sku' => 'Product code (SKU)',
        'show_hsn' => 'HSN code',
        'show_tax_breakdown' => 'GST breakdown (CGST / SGST / IGST)',
        'show_amount_in_words' => 'Total amount in words',
        'show_custom_fields' => 'Extra fields',
        'show_notes' => 'Note written on the bill',
        'show_terms' => 'Terms & conditions',
        'show_staff_name' => 'Name of the person who made the bill',
        'show_signature' => 'Signature line',
    ];

    /**
     * Sections ticked by default until the admin changes them in Bill Settings.
     *
     * @var list<string>
     */
    public const DEFAULT_TICKED_OPTIONS = [
        'show_shop_gstin',
        'show_shop_address',
        'show_shop_phone',
        'show_customer_details',
        'show_customer_gstin',
        'show_hsn',
        'show_tax_breakdown',
        'show_amount_in_words',
        'show_custom_fields',
        'show_notes',
        'show_terms',
        'show_signature',
    ];

    /**
     * GST rates offered in drop-downs.
     *
     * @var list<int|float>
     */
    public const GST_RATES = [0, 5, 12, 18, 28, 40];

    /**
     * How many extra fields the admin can define in Bill Settings.
     */
    public const CUSTOM_FIELD_SLOTS = 5;

    protected $fillable = [
        'bill_number',
        'user_id',
        'bill_date',
        'customer_name',
        'customer_phone',
        'customer_address',
        'customer_gstin',
        'is_gst_bill',
        'is_inter_state',
        'prices_include_gst',
        'taxable_amount',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'round_off',
        'grand_total',
        'notes',
        'seller_details',
        'options',
        'custom_fields',
        'status',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'bill_date' => 'date',
            'is_gst_bill' => 'boolean',
            'is_inter_state' => 'boolean',
            'prices_include_gst' => 'boolean',
            'taxable_amount' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'round_off' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'seller_details' => 'array',
            'options' => 'array',
            'custom_fields' => 'array',
            'cancelled_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(BillItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('bill_number', 'like', "%{$term}%")
                ->orWhere('customer_name', 'like', "%{$term}%")
                ->orWhere('customer_phone', 'like', "%{$term}%");
        });
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Whether a section of the bill should be printed.
     */
    public function shows(string $option): bool
    {
        return in_array($option, $this->options ?? [], true);
    }

    public function taxTotal(): float
    {
        return (float) $this->cgst_amount + (float) $this->sgst_amount + (float) $this->igst_amount;
    }

    /**
     * GST totals grouped by rate, for the tax summary table.
     *
     * @return array<string, array{rate: float, taxable: float, tax: float}>
     */
    public function taxSummaryByRate(): array
    {
        $summary = [];

        foreach ($this->items as $item) {
            $key = (string) (float) $item->gst_rate;
            $summary[$key] ??= ['rate' => (float) $item->gst_rate, 'taxable' => 0.0, 'tax' => 0.0];
            $summary[$key]['taxable'] += (float) $item->taxable_amount;
            $summary[$key]['tax'] += (float) $item->tax_amount;
        }

        ksort($summary, SORT_NUMERIC);

        return $summary;
    }

    /**
     * Work out every line and the bill totals. Money is handled in paise to avoid rounding drift.
     *
     * @param  list<array{quantity: int, unit_price: float|string, gst_rate: float|string}>  $lines
     * @return array{lines: list<array{taxable_amount: float, tax_amount: float, line_total: float, gst_rate: float}>, taxable_amount: float, cgst_amount: float, sgst_amount: float, igst_amount: float, round_off: float, grand_total: float}
     */
    public static function calculate(array $lines, bool $isGstBill, bool $pricesIncludeGst, bool $isInterState): array
    {
        $calculated = [];
        $taxablePaise = 0;
        $taxPaise = 0;

        foreach ($lines as $line) {
            $rate = $isGstBill ? (float) $line['gst_rate'] : 0.0;
            $grossPaise = (int) round((float) $line['unit_price'] * 100) * (int) $line['quantity'];

            if ($rate <= 0) {
                $lineTaxable = $grossPaise;
                $lineTax = 0;
            } elseif ($pricesIncludeGst) {
                $lineTaxable = (int) round($grossPaise * 100 / (100 + $rate));
                $lineTax = $grossPaise - $lineTaxable;
            } else {
                $lineTaxable = $grossPaise;
                $lineTax = (int) round($grossPaise * $rate / 100);
            }

            $calculated[] = [
                'gst_rate' => $rate,
                'taxable_amount' => $lineTaxable / 100,
                'tax_amount' => $lineTax / 100,
                'line_total' => ($lineTaxable + $lineTax) / 100,
            ];

            $taxablePaise += $lineTaxable;
            $taxPaise += $lineTax;
        }

        $cgstPaise = $isInterState ? 0 : intdiv($taxPaise, 2);
        $sgstPaise = $isInterState ? 0 : $taxPaise - $cgstPaise;
        $igstPaise = $isInterState ? $taxPaise : 0;

        $exactTotalPaise = $taxablePaise + $taxPaise;
        $roundedTotalPaise = (int) (round($exactTotalPaise / 100) * 100);

        return [
            'lines' => $calculated,
            'taxable_amount' => $taxablePaise / 100,
            'cgst_amount' => $cgstPaise / 100,
            'sgst_amount' => $sgstPaise / 100,
            'igst_amount' => $igstPaise / 100,
            'round_off' => ($roundedTotalPaise - $exactTotalPaise) / 100,
            'grand_total' => $roundedTotalPaise / 100,
        ];
    }

    /**
     * Rupee amount in words using the Indian system (lakh, crore), e.g. "Rupees One Thousand Two Hundred Only".
     */
    public static function amountInWords(float $amount): string
    {
        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);

        $words = 'Rupees '.($rupees === 0 ? 'Zero' : self::integerInWords($rupees));

        if ($paise > 0) {
            $words .= ' and '.self::integerInWords($paise).' Paise';
        }

        return $words.' Only';
    }

    private static function integerInWords(int $number): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $belowHundred = fn (int $n): string => $n < 20 ? $ones[$n] : trim($tens[intdiv($n, 10)].' '.$ones[$n % 10]);

        $parts = [];
        foreach ([[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred']] as [$unit, $name]) {
            if ($number >= $unit) {
                $count = intdiv($number, $unit);
                $parts[] = ($count >= 100 ? self::integerInWords($count) : $belowHundred($count)).' '.$name;
                $number %= $unit;
            }
        }

        if ($number > 0) {
            $parts[] = $belowHundred($number);
        }

        return implode(' ', $parts);
    }

    /**
     * Everything the admin sets on the Bill Settings page, with sensible defaults.
     *
     * @return array{shop_gstin: string, shop_state: string, shop_email: string, number_prefix: string, default_gst_rate: string, prices_include_gst: bool, gst_bill_by_default: bool, gst_bill_title: string, plain_bill_title: string, terms: string, footer_note: string, default_options: list<string>, custom_fields: list<string>}
     */
    public static function settings(): array
    {
        $decodeList = function (string $key, array $default): array {
            $decoded = json_decode((string) Setting::get($key), true);

            return is_array($decoded) ? array_values($decoded) : $default;
        };

        return [
            'shop_gstin' => (string) Setting::get('bill_shop_gstin', ''),
            'shop_state' => (string) Setting::get('bill_shop_state', ''),
            'shop_email' => (string) Setting::get('bill_shop_email', ''),
            'number_prefix' => (string) Setting::get('bill_number_prefix', 'INV-'),
            'default_gst_rate' => (string) Setting::get('bill_default_gst_rate', '18'),
            'prices_include_gst' => Setting::get('bill_prices_include_gst', '1') === '1',
            'gst_bill_by_default' => Setting::get('bill_gst_by_default', '1') === '1',
            'gst_bill_title' => (string) Setting::get('bill_gst_title', 'Tax Invoice'),
            'plain_bill_title' => (string) Setting::get('bill_plain_title', 'Bill'),
            'terms' => (string) Setting::get('bill_terms', "Goods once sold will not be taken back.\nWarranty as per manufacturer terms."),
            'footer_note' => (string) Setting::get('bill_footer_note', 'Thank you for shopping with us!'),
            'default_options' => $decodeList('bill_default_options', self::DEFAULT_TICKED_OPTIONS),
            'custom_fields' => $decodeList('bill_custom_fields', []),
        ];
    }

    /**
     * Snapshot of the shop details printed on a bill.
     *
     * @return array<string, string>
     */
    public static function currentSellerDetails(): array
    {
        $settings = self::settings();

        return [
            'name' => (string) Setting::get('store_name', 'Niraj Aqua Electric'),
            'tagline' => (string) Setting::get('store_tagline', ''),
            'address' => (string) Setting::get('store_address', ''),
            'phone' => (string) Setting::get('store_phone', ''),
            'email' => $settings['shop_email'],
            'gstin' => $settings['shop_gstin'],
            'state' => $settings['shop_state'],
            'currency' => (string) Setting::get('currency_symbol', '₹'),
            'gst_bill_title' => $settings['gst_bill_title'],
            'plain_bill_title' => $settings['plain_bill_title'],
            'terms' => $settings['terms'],
            'footer_note' => $settings['footer_note'],
        ];
    }

    public function title(): string
    {
        $seller = $this->seller_details ?? [];

        return $this->is_gst_bill
            ? ($seller['gst_bill_title'] ?? 'Tax Invoice')
            : ($seller['plain_bill_title'] ?? 'Bill');
    }
}
