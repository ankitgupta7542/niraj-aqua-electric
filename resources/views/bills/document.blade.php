{{-- One bill layout used for printing in the browser and for the PDF (dompdf), so plain tables and inline CSS only. --}}
@php
    $seller = $bill->seller_details ?? [];
    $currency = $seller['currency'] ?? '₹';
    $money = fn ($value) => $currency.number_format((float) $value, 2);
    $showGst = $bill->is_gst_bill;
    $showHsn = $showGst && $bill->shows('show_hsn');
    $showSku = $bill->shows('show_sku');
    $isPreview = $isPreview ?? false;
    $taxSummary = $showGst ? $bill->taxSummaryByRate() : [];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $bill->title() }} {{ $bill->bill_number }}</title>
    <style>
        @page { size: A4; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: 'DejaVu Sans', 'Segoe UI', Arial, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.4; }
        .page { max-width: 780px; margin: 0 auto; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        .muted { color: #64748b; }
        .right { text-align: right; }
        .center { text-align: center; }
        .bold { font-weight: bold; }
        .shop-name { font-size: 20px; font-weight: bold; color: #0f172a; }
        .title { font-size: 16px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #1d4ed8; }
        .box { border: 1px solid #cbd5e1; padding: 8px 10px; }
        .label { font-size: 9px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; color: #64748b; }
        .items th { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px; font-size: 10px; text-transform: uppercase; text-align: left; }
        .items td { border: 1px solid #e2e8f0; padding: 6px; }
        .items .num { text-align: right; white-space: nowrap; }
        .totals td { padding: 4px 8px; }
        .grand td { border-top: 2px solid #0f172a; font-size: 14px; font-weight: bold; padding-top: 6px; }
        .summary th, .summary td { border: 1px solid #e2e8f0; padding: 4px 6px; font-size: 10px; }
        .summary th { background: #f8fafc; }
        .cancelled { border: 2px solid #dc2626; color: #dc2626; padding: 6px; text-align: center; font-weight: bold; font-size: 14px; margin-bottom: 10px; }
        .preview-banner { background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; padding: 6px; text-align: center; margin-bottom: 10px; }
        .spacer { height: 10px; }
        .toolbar { max-width: 780px; margin: 0 auto 12px; padding: 10px; background: #f1f5f9; border-radius: 8px; text-align: center; }
        .toolbar a, .toolbar button { display: inline-block; margin: 3px; padding: 9px 16px; border-radius: 6px; border: 0; font-size: 14px; font-weight: bold; text-decoration: none; cursor: pointer; font-family: inherit; }
        .btn-print { background: #2563eb; color: #fff; }
        .btn-pdf { background: #0f172a; color: #fff; }
        .btn-back { background: #fff; color: #334155; border: 1px solid #cbd5e1 !important; }
        @media screen { body { background: #e2e8f0; padding: 12px; } .page { background: #fff; padding: 24px; box-shadow: 0 1px 4px rgba(0,0,0,.1); } }
        @media screen and (max-width: 600px) { body { padding: 0; } .page { padding: 12px; } .items { font-size: 10px; } }
        @media print { .toolbar { display: none; } body { background: #fff; padding: 0; } .page { box-shadow: none; padding: 0; } }
    </style>
</head>
<body>
    @unless($forPdf)
        <div class="toolbar">
            @if($isPreview)
                <a href="{{ route('bill-settings.edit') }}" class="btn-back">&larr; Back to Bill Settings</a>
                <button type="button" class="btn-print" onclick="window.print()">Print sample</button>
            @else
                <a href="{{ route('bills.show', $bill) }}" class="btn-back">&larr; Back</a>
                <button type="button" class="btn-print" onclick="window.print()">Print</button>
                <a href="{{ route('bills.pdf', $bill) }}" class="btn-pdf">Download PDF</a>
            @endif
        </div>
    @endunless

    <div class="page">
        @if($isPreview)
            <div class="preview-banner">Sample preview with your current Bill Settings. This is not a real bill.</div>
        @endif

        @if($bill->isCancelled())
            <div class="cancelled">CANCELLED BILL @if($bill->cancel_reason) &mdash; {{ $bill->cancel_reason }} @endif</div>
        @endif

        {{-- Shop and bill details --}}
        <table>
            <tr>
                <td style="width: 60%;">
                    <div class="shop-name">{{ $seller['name'] ?? '' }}</div>
                    @if(! empty($seller['tagline']))
                        <div class="muted">{{ $seller['tagline'] }}</div>
                    @endif
                    @if($bill->shows('show_shop_address') && ! empty($seller['address']))
                        <div>{{ $seller['address'] }}</div>
                    @endif
                    @if($bill->shows('show_shop_phone') && (! empty($seller['phone']) || ! empty($seller['email'])))
                        <div>
                            @if(! empty($seller['phone'])) Phone: {{ $seller['phone'] }} @endif
                            @if(! empty($seller['phone']) && ! empty($seller['email'])) &nbsp;|&nbsp; @endif
                            @if(! empty($seller['email'])) {{ $seller['email'] }} @endif
                        </div>
                    @endif
                    @if($bill->shows('show_shop_gstin') && ! empty($seller['gstin']))
                        <div class="bold">GSTIN: {{ $seller['gstin'] }}</div>
                    @endif
                    @if($showGst && ! empty($seller['state']))
                        <div class="muted">State: {{ $seller['state'] }}</div>
                    @endif
                </td>
                <td style="width: 40%;" class="right">
                    <div class="title">{{ $bill->title() }}</div>
                    <div style="margin-top: 6px;"><span class="muted">Bill No:</span> <span class="bold">{{ $bill->bill_number }}</span></div>
                    <div><span class="muted">Date:</span> <span class="bold">{{ $bill->bill_date?->format('d M Y') }}</span></div>
                    @if($showGst && $bill->is_inter_state)
                        <div class="muted">Inter-state supply (IGST)</div>
                    @endif
                </td>
            </tr>
        </table>

        <div class="spacer"></div>

        {{-- Customer and extra fields --}}
        @php
            $hasCustomer = $bill->shows('show_customer_details') && ($bill->customer_name || $bill->customer_phone || $bill->customer_address);
            $hasCustomerGstin = $bill->shows('show_customer_gstin') && $bill->customer_gstin;
            $customFields = $bill->shows('show_custom_fields') ? ($bill->custom_fields ?? []) : [];
        @endphp
        @if($hasCustomer || $hasCustomerGstin || count($customFields))
            <table>
                <tr>
                    <td class="box" style="width: {{ count($customFields) ? '60%' : '100%' }};">
                        <div class="label">Bill To</div>
                        @if($hasCustomer)
                            @if($bill->customer_name)<div class="bold" style="font-size: 12px;">{{ $bill->customer_name }}</div>@endif
                            @if($bill->customer_phone)<div>Phone: {{ $bill->customer_phone }}</div>@endif
                            @if($bill->customer_address)<div>{{ $bill->customer_address }}</div>@endif
                        @endif
                        @if($hasCustomerGstin)
                            <div class="bold">GSTIN: {{ $bill->customer_gstin }}</div>
                        @endif
                        @if(! $hasCustomer && ! $hasCustomerGstin)
                            <div class="muted">Cash customer</div>
                        @endif
                    </td>
                    @if(count($customFields))
                        <td style="width: 2%;"></td>
                        <td class="box" style="width: 38%;">
                            @foreach($customFields as $field)
                                <div><span class="muted">{{ $field['label'] }}:</span> <span class="bold">{{ $field['value'] }}</span></div>
                            @endforeach
                        </td>
                    @endif
                </tr>
            </table>
            <div class="spacer"></div>
        @endif

        {{-- Items --}}
        <table class="items">
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th>Item</th>
                    @if($showHsn)<th style="width: 10%;">HSN</th>@endif
                    <th class="num" style="width: 8%;">Qty</th>
                    <th class="num" style="width: 14%;">Rate</th>
                    @if($showGst)<th class="num" style="width: 8%;">GST</th>@endif
                    <th class="num" style="width: 16%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bill->items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>
                            {{ $item->product_name }}
                            @if($showSku && $item->sku)<div class="muted" style="font-size: 9px;">{{ $item->sku }}</div>@endif
                        </td>
                        @if($showHsn)<td>{{ $item->hsn_code ?? '—' }}</td>@endif
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">{{ $money($item->unit_price) }}</td>
                        @if($showGst)<td class="num">{{ (float) $item->gst_rate }}%</td>@endif
                        <td class="num">{{ $money($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{-- Totals --}}
        <table style="margin-top: 8px;">
            <tr>
                <td style="width: 55%; padding-right: 12px;">
                    @if($bill->shows('show_amount_in_words'))
                        <div class="label">Amount in words</div>
                        <div class="bold">{{ \App\Models\Bill::amountInWords((float) $bill->grand_total) }}</div>
                    @endif
                    @if($showGst && $bill->prices_include_gst)
                        <div class="muted" style="margin-top: 4px;">Rates include GST.</div>
                    @endif
                </td>
                <td style="width: 45%;">
                    <table class="totals">
                        @if($showGst)
                            <tr><td>Taxable amount</td><td class="right">{{ $money($bill->taxable_amount) }}</td></tr>
                            @if($bill->shows('show_tax_breakdown'))
                                @if($bill->is_inter_state)
                                    <tr><td>IGST</td><td class="right">{{ $money($bill->igst_amount) }}</td></tr>
                                @else
                                    <tr><td>CGST</td><td class="right">{{ $money($bill->cgst_amount) }}</td></tr>
                                    <tr><td>SGST</td><td class="right">{{ $money($bill->sgst_amount) }}</td></tr>
                                @endif
                            @else
                                <tr><td>GST</td><td class="right">{{ $money($bill->taxTotal()) }}</td></tr>
                            @endif
                        @endif
                        @if((float) $bill->round_off !== 0.0)
                            <tr><td>Round off</td><td class="right">{{ (float) $bill->round_off > 0 ? '+' : '' }}{{ number_format((float) $bill->round_off, 2) }}</td></tr>
                        @endif
                        <tr class="grand"><td>Total</td><td class="right">{{ $money($bill->grand_total) }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- GST summary by rate --}}
        @if($showGst && $bill->shows('show_tax_breakdown') && count($taxSummary))
            <div class="spacer"></div>
            <table class="summary">
                <thead>
                    <tr>
                        <th>GST rate</th>
                        <th class="right">Taxable amount</th>
                        @if($bill->is_inter_state)
                            <th class="right">IGST</th>
                        @else
                            <th class="right">CGST</th>
                            <th class="right">SGST</th>
                        @endif
                        <th class="right">Total GST</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($taxSummary as $row)
                        <tr>
                            <td>{{ $row['rate'] }}%</td>
                            <td class="right">{{ $money($row['taxable']) }}</td>
                            @if($bill->is_inter_state)
                                <td class="right">{{ $money($row['tax']) }}</td>
                            @else
                                <td class="right">{{ $money(floor($row['tax'] * 100 / 2) / 100) }}</td>
                                <td class="right">{{ $money($row['tax'] - floor($row['tax'] * 100 / 2) / 100) }}</td>
                            @endif
                            <td class="right">{{ $money($row['tax']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @if($bill->shows('show_notes') && $bill->notes)
            <div class="spacer"></div>
            <div class="label">Note</div>
            <div>{!! nl2br(e($bill->notes)) !!}</div>
        @endif

        @if($bill->shows('show_terms') && ! empty($seller['terms']))
            <div class="spacer"></div>
            <div class="label">Terms &amp; Conditions</div>
            <div class="muted">{!! nl2br(e($seller['terms'])) !!}</div>
        @endif

        <div class="spacer"></div>
        <table>
            <tr>
                <td style="width: 50%;" class="muted">
                    @if($bill->shows('show_staff_name') && $bill->user)
                        Bill made by: {{ $bill->user->name }}
                    @endif
                </td>
                <td style="width: 50%;" class="right">
                    @if($bill->shows('show_signature'))
                        <div>For <span class="bold">{{ $seller['name'] ?? '' }}</span></div>
                        <div style="height: 40px;"></div>
                        <div class="muted">Authorised Signatory</div>
                    @endif
                </td>
            </tr>
        </table>

        @if(! empty($seller['footer_note']))
            <div class="spacer"></div>
            <div class="center muted">{{ $seller['footer_note'] }}</div>
        @endif
    </div>

    @if(! $forPdf && $autoPrint)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
