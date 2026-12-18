<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateBillSettingsRequest;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BillSettingController extends Controller
{
    public function edit(): View
    {
        $settings = Bill::settings();
        $nextNumber = $settings['number_prefix'].str_pad((string) ((int) DB::table('bills')->max('id') + 1), 4, '0', STR_PAD_LEFT);

        return view('bill_settings.edit', [
            'settings' => $settings,
            'seller' => Bill::currentSellerDetails(),
            'nextNumber' => $nextNumber,
        ]);
    }

    public function update(UpdateBillSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $customFields = [];
        for ($slot = 0; $slot < Bill::CUSTOM_FIELD_SLOTS; $slot++) {
            $customFields[] = trim((string) ($validated['custom_fields'][$slot] ?? ''));
        }

        $values = [
            'bill_shop_gstin' => $validated['shop_gstin'] ?? '',
            'bill_shop_state' => $validated['shop_state'] ?? '',
            'bill_shop_email' => $validated['shop_email'] ?? '',
            'bill_number_prefix' => $validated['number_prefix'],
            'bill_default_gst_rate' => $validated['default_gst_rate'],
            'bill_prices_include_gst' => $validated['prices_include_gst'],
            'bill_gst_by_default' => $validated['gst_bill_by_default'],
            'bill_gst_title' => $validated['gst_bill_title'],
            'bill_plain_title' => $validated['plain_bill_title'],
            'bill_terms' => $validated['terms'] ?? '',
            'bill_footer_note' => $validated['footer_note'] ?? '',
            'bill_default_options' => json_encode(array_values(array_unique($validated['default_options'] ?? []))),
            'bill_custom_fields' => json_encode($customFields),
        ];

        foreach ($values as $key => $value) {
            Setting::set($key, (string) $value);
        }

        ActivityLog::record(
            action: 'bill_settings_updated',
            entityType: 'Setting',
            entityId: null,
            description: 'Bill settings updated by '.Auth::user()->name.'.'
        );

        return back()->with('success', 'Bill settings saved. New bills will use them.');
    }

    /**
     * A sample bill built from the current settings, so the owner can see the result before billing.
     */
    public function preview(): View
    {
        $settings = Bill::settings();

        $lines = [
            ['product_name' => 'Polycab 1.5 Sqmm Copper Wire 90m', 'sku' => 'WIR-PLY-15R', 'hsn_code' => '8544', 'quantity' => 2, 'unit_price' => 1650, 'gst_rate' => (float) $settings['default_gst_rate']],
            ['product_name' => 'Philips LED Bulb 9W', 'sku' => 'LED-PHI-09W', 'hsn_code' => '8539', 'quantity' => 10, 'unit_price' => 120, 'gst_rate' => (float) $settings['default_gst_rate']],
            ['product_name' => 'Fitting charges', 'sku' => null, 'hsn_code' => null, 'quantity' => 1, 'unit_price' => 200, 'gst_rate' => (float) $settings['default_gst_rate']],
        ];
        $isGstBill = $settings['gst_bill_by_default'];
        $totals = Bill::calculate($lines, $isGstBill, $settings['prices_include_gst'], false);

        $bill = new Bill([
            'bill_number' => $settings['number_prefix'].'0001',
            'bill_date' => now(),
            'customer_name' => 'Sample Customer',
            'customer_phone' => '98765 00000',
            'customer_address' => 'Near Bus Stand, Main Road',
            'customer_gstin' => '09ABCDE1234F1Z5',
            'is_gst_bill' => $isGstBill,
            'is_inter_state' => false,
            'prices_include_gst' => $settings['prices_include_gst'],
            'taxable_amount' => $totals['taxable_amount'],
            'cgst_amount' => $totals['cgst_amount'],
            'sgst_amount' => $totals['sgst_amount'],
            'igst_amount' => $totals['igst_amount'],
            'round_off' => $totals['round_off'],
            'grand_total' => $totals['grand_total'],
            'notes' => 'This is a sample note.',
            'seller_details' => Bill::currentSellerDetails(),
            'options' => $settings['default_options'],
            'custom_fields' => collect($settings['custom_fields'])
                ->filter()
                ->map(fn (string $label) => ['label' => $label, 'value' => 'Sample value'])
                ->values()
                ->all(),
            'status' => 'active',
        ]);

        $bill->setRelation('items', collect($lines)->map(fn (array $line, int $index) => new BillItem($line + $totals['lines'][$index])));
        $bill->setRelation('user', Auth::user());

        return view('bills.document', ['bill' => $bill, 'forPdf' => false, 'autoPrint' => false, 'isPreview' => true]);
    }
}
