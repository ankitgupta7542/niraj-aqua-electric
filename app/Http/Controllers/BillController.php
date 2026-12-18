<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelBillRequest;
use App\Http\Requests\StoreBillRequest;
use App\Http\Requests\UpdateBillOptionsRequest;
use App\Models\ActivityLog;
use App\Models\Bill;
use App\Models\Product;
use App\Models\StockHistory;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BillController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
        ]);

        $isAdmin = Auth::user()->isAdmin();
        $search = $request->query('search');
        $status = $request->query('status');
        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');

        $query = Bill::with('user')
            ->withCount('items')
            ->search($search)
            ->when(in_array($status, ['active', 'cancelled'], true), fn ($q) => $q->where('status', $status))
            ->when($fromDate, fn ($q) => $q->whereDate('bill_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('bill_date', '<=', $toDate));

        // Only the owner sees how much was sold in total.
        $salesTotal = $isAdmin ? (clone $query)->where('status', 'active')->sum('grand_total') : null;

        $bills = $query->latest('id')->paginate(20)->withQueryString();
        $currencySymbol = Bill::currentSellerDetails()['currency'];

        return view('bills.index', compact('bills', 'search', 'status', 'fromDate', 'toDate', 'salesTotal', 'currencySymbol', 'isAdmin'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $settings = Bill::settings();

        // Only what the bill form needs: never send the purchase price to the browser.
        $products = Product::active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'brand', 'hsn_code', 'gst_rate', 'selling_price', 'minimum_selling_price', 'current_stock'])
            ->map(fn (Product $product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'brand' => $product->brand,
                'hsn' => $product->hsn_code,
                'gst' => $product->gst_rate !== null ? (float) $product->gst_rate : (float) $settings['default_gst_rate'],
                'price' => (float) $product->selling_price,
                'min' => (float) $product->minimum_selling_price,
                'stock' => $product->current_stock,
            ])
            ->values();

        $seller = Bill::currentSellerDetails();

        return view('bills.create', [
            'settings' => $settings,
            'seller' => $seller,
            'formConfig' => [
                'products' => $products,
                'isAdmin' => $user->isAdmin(),
                'pricesIncludeGst' => $settings['prices_include_gst'],
                'defaultGst' => (float) $settings['default_gst_rate'],
                'gstRates' => Bill::GST_RATES,
                'currency' => $seller['currency'],
                'shopStateCode' => substr($settings['shop_gstin'], 0, 2),
                'oldItems' => array_values((array) old('items', [])),
            ],
        ]);
    }

    public function store(StoreBillRequest $request): RedirectResponse
    {
        $user = Auth::user();
        $validated = $request->validated();
        $settings = Bill::settings();

        try {
            $bill = DB::transaction(function () use ($validated, $user, $settings): Bill {
                $requestedQuantities = [];
                foreach ($validated['items'] as $item) {
                    if (! empty($item['product_id'])) {
                        $requestedQuantities[$item['product_id']] = ($requestedQuantities[$item['product_id']] ?? 0) + (int) $item['quantity'];
                    }
                }

                // Lock in a fixed order so two bills for the same products cannot deadlock or oversell.
                $products = Product::whereIn('id', array_keys($requestedQuantities))
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $errors = [];
                foreach ($requestedQuantities as $productId => $quantity) {
                    $product = $products->get($productId);

                    if (! $product || (! $user->isAdmin() && $product->status !== 'active')) {
                        $errors['items'][] = 'One of the products is no longer available. Please remove it and add it again.';

                        continue;
                    }

                    if ($quantity > $product->current_stock) {
                        $errors['items'][] = "Only {$product->current_stock} of '{$product->name}' in stock, but {$quantity} were added to the bill.";
                    }
                }

                $lines = [];
                foreach ($validated['items'] as $index => $item) {
                    $product = ! empty($item['product_id']) ? $products->get($item['product_id']) : null;

                    if (! empty($item['product_id']) && ! $product) {
                        continue;
                    }

                    if ($product && ! $user->isAdmin() && (float) $item['unit_price'] < (float) $product->minimum_selling_price) {
                        $errors["items.{$index}.unit_price"][] = "Price of '{$product->name}' cannot be below the minimum price of {$product->minimum_selling_price}.";
                    }

                    $lines[] = [
                        'product_id' => $product?->id,
                        'product_name' => $product ? $product->name : trim($item['name']),
                        'sku' => $product?->sku,
                        'hsn_code' => $product?->hsn_code,
                        'quantity' => (int) $item['quantity'],
                        'unit_price' => (float) $item['unit_price'],
                        'gst_rate' => (float) $item['gst_rate'],
                    ];
                }

                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }

                $totals = Bill::calculate($lines, $validated['is_gst_bill'], $settings['prices_include_gst'], $validated['is_inter_state']);

                $customFields = [];
                foreach ($settings['custom_fields'] as $slot => $label) {
                    $value = trim((string) ($validated['custom_fields'][$slot] ?? ''));
                    if ($label !== '' && $value !== '') {
                        $customFields[] = ['label' => $label, 'value' => $value];
                    }
                }

                $bill = Bill::create([
                    'bill_number' => 'PENDING-'.bin2hex(random_bytes(8)),
                    'user_id' => $user->id,
                    'bill_date' => $validated['bill_date'],
                    'customer_name' => $validated['customer_name'] ?? null,
                    'customer_phone' => $validated['customer_phone'] ?? null,
                    'customer_address' => $validated['customer_address'] ?? null,
                    'customer_gstin' => $validated['customer_gstin'] ?? null,
                    'is_gst_bill' => $validated['is_gst_bill'],
                    'is_inter_state' => $validated['is_gst_bill'] && $validated['is_inter_state'],
                    'prices_include_gst' => $settings['prices_include_gst'],
                    'taxable_amount' => $totals['taxable_amount'],
                    'cgst_amount' => $totals['cgst_amount'],
                    'sgst_amount' => $totals['sgst_amount'],
                    'igst_amount' => $totals['igst_amount'],
                    'round_off' => $totals['round_off'],
                    'grand_total' => $totals['grand_total'],
                    'notes' => $validated['notes'] ?? null,
                    'seller_details' => Bill::currentSellerDetails(),
                    'options' => array_values(array_unique($validated['options'] ?? [])),
                    'custom_fields' => $customFields,
                    'status' => 'active',
                ]);

                // The database id is unique and always increasing, so it gives a safe running number.
                $bill->update(['bill_number' => $settings['number_prefix'].str_pad((string) $bill->id, 4, '0', STR_PAD_LEFT)]);

                foreach ($lines as $index => $line) {
                    $bill->items()->create($line + $totals['lines'][$index]);
                }

                foreach ($requestedQuantities as $productId => $quantity) {
                    $product = $products->get($productId);
                    $previousQuantity = $product->current_stock;
                    $product->update(['current_stock' => $previousQuantity - $quantity]);

                    StockHistory::create([
                        'product_id' => $product->id,
                        'user_id' => $user->id,
                        'previous_quantity' => $previousQuantity,
                        'quantity_changed' => -$quantity,
                        'new_quantity' => $previousQuantity - $quantity,
                        'type' => 'Stock Removed',
                        'reason' => "Sold on bill {$bill->bill_number}",
                    ]);
                }

                ActivityLog::record(
                    action: 'bill_created',
                    entityType: 'Bill',
                    entityId: $bill->id,
                    description: "Bill {$bill->bill_number} for {$bill->grand_total} created by {$user->name}."
                );

                return $bill;
            });
        } catch (QueryException $e) {
            report($e);

            return back()->withInput()->withErrors(['error' => 'The bill could not be saved. Please try again.']);
        }

        return redirect()->route('bills.show', $bill)
            ->with('success', "Bill {$bill->bill_number} saved. You can print it or download the PDF now.");
    }

    public function show(Bill $bill): View
    {
        $bill->load(['items', 'user', 'canceller']);

        return view('bills.show', [
            'bill' => $bill,
            'isAdmin' => Auth::user()->isAdmin(),
            'currencySymbol' => $bill->seller_details['currency'] ?? '₹',
        ]);
    }

    /**
     * Printable page; the browser's print dialog can also save it as PDF.
     */
    public function print(Request $request, Bill $bill): View
    {
        $bill->load(['items', 'user']);

        return view('bills.document', [
            'bill' => $bill,
            'forPdf' => false,
            'autoPrint' => $request->boolean('autoprint'),
        ]);
    }

    public function pdf(Bill $bill): Response
    {
        $bill->load(['items', 'user']);

        $html = view('bills.document', ['bill' => $bill, 'forPdf' => true, 'autoPrint' => false])->render();

        $fontCache = storage_path('framework/cache/dompdf');
        if (! is_dir($fontCache)) {
            mkdir($fontCache, 0775, true);
        }

        $options = new Options;
        $options->setDefaultFont('DejaVu Sans');
        $options->setIsRemoteEnabled(false);
        $options->setDefaultMediaType('print');
        $options->setFontCache($fontCache);
        $options->setFontDir($fontCache);
        $options->setTempDir(sys_get_temp_dir());

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        $fileName = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $bill->bill_number).'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    public function updateOptions(UpdateBillOptionsRequest $request, Bill $bill): RedirectResponse
    {
        $bill->update(['options' => array_values(array_unique($request->validated('options') ?? []))]);

        return back()->with('success', 'Bill layout updated. Print or download again to get the new version.');
    }

    public function cancel(CancelBillRequest $request, Bill $bill): RedirectResponse
    {
        $admin = Auth::user();
        $reason = $request->validated('cancel_reason');

        $cancelled = DB::transaction(function () use ($bill, $admin, $reason): bool {
            $bill = Bill::lockForUpdate()->findOrFail($bill->id);

            if ($bill->isCancelled()) {
                return false;
            }

            $quantities = $bill->items()->whereNotNull('product_id')->get()
                ->groupBy('product_id')
                ->map(fn ($items) => $items->sum('quantity'));

            $products = Product::withTrashed()->whereIn('id', $quantities->keys())->orderBy('id')->lockForUpdate()->get();

            foreach ($products as $product) {
                $quantity = (int) $quantities[$product->id];
                $previousQuantity = $product->current_stock;
                $product->update(['current_stock' => $previousQuantity + $quantity]);

                StockHistory::create([
                    'product_id' => $product->id,
                    'user_id' => $admin->id,
                    'previous_quantity' => $previousQuantity,
                    'quantity_changed' => $quantity,
                    'new_quantity' => $previousQuantity + $quantity,
                    'type' => 'Stock Added',
                    'reason' => "Bill {$bill->bill_number} cancelled",
                ]);
            }

            $bill->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => $admin->id,
                'cancel_reason' => $reason,
            ]);

            ActivityLog::record(
                action: 'bill_cancelled',
                entityType: 'Bill',
                entityId: $bill->id,
                description: "Bill {$bill->bill_number} cancelled by {$admin->name}. Reason: {$reason}"
            );

            return true;
        });

        if (! $cancelled) {
            return back()->withErrors(['error' => 'This bill is already cancelled.']);
        }

        return back()->with('success', "Bill {$bill->bill_number} cancelled and its items were added back to stock.");
    }
}
