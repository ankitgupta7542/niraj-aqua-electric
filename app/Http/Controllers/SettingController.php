<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = [
            'store_name' => Setting::get('store_name', 'Niraj Aqua Electric'),
            'store_tagline' => Setting::get('store_tagline', 'Electrical, Lights, Fans & Water Purifiers'),
            'store_address' => Setting::get('store_address', 'Shop No. 4, Main Market, Station Road'),
            'store_phone' => Setting::get('store_phone', '+91 98765 43210'),
            'currency_symbol' => Setting::get('currency_symbol', '₹'),
            'default_low_stock_threshold' => Setting::get('default_low_stock_threshold', '5'),
            'allow_storekeeper_adjust_stock' => Setting::get('allow_storekeeper_adjust_stock', '1'),
        ];

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'store_tagline' => ['nullable', 'string', 'max:255'],
            'store_address' => ['nullable', 'string', 'max:500'],
            'store_phone' => ['nullable', 'string', 'max:50'],
            'currency_symbol' => ['required', 'string', 'max:10'],
            'default_low_stock_threshold' => ['required', 'integer', 'min:0'],
            'allow_storekeeper_adjust_stock' => ['required', 'in:0,1'],
        ]);

        foreach ($validated as $key => $value) {
            Setting::set($key, (string) $value);
        }

        $user = Auth::user();
        ActivityLog::record(
            action: 'settings_updated',
            entityType: 'Setting',
            entityId: null,
            description: "Store settings updated by {$user->name}."
        );

        return back()->with('success', 'Store settings updated successfully.');
    }
}

