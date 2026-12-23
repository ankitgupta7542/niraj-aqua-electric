<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClearInventoryRequest;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = [
            'store_name' => Setting::get('store_name', 'Niraj Aqua Electric'),
            'store_tagline' => Setting::get('store_tagline', ''),
            'store_address' => Setting::get('store_address', ''),
            'store_phone' => Setting::get('store_phone', ''),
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

    /**
     * Tables emptied by "Remove demo data", children first so foreign keys are never broken.
     *
     * @var list<string>
     */
    private const INVENTORY_TABLES = ['bill_items', 'bills', 'stock_histories', 'products', 'categories'];

    /**
     * Remove every product, category, bill and stock record so the owner can start with real data.
     * Users, store settings, bill settings and the activity log are kept.
     */
    public function clearInventory(ClearInventoryRequest $request): RedirectResponse
    {
        $admin = Auth::user();

        DB::transaction(function () use ($admin): void {
            foreach (self::INVENTORY_TABLES as $table) {
                DB::table($table)->delete();
            }

            ActivityLog::record(
                action: 'inventory_cleared',
                entityType: 'System',
                entityId: null,
                description: "All products, categories, bills and stock history were removed by {$admin->name}."
            );
        });

        $this->restartNumbering();

        return redirect()->route('settings.index')
            ->with('success', 'All products, categories, bills and stock history were removed. You can now add your real products. The next bill starts again from number 1.');
    }

    /**
     * Start ids (and so bill numbers) from 1 again. MySQL commits any open transaction on ALTER TABLE,
     * which would break the per-test rollback, so this is skipped while the test suite runs.
     */
    private function restartNumbering(): void
    {
        if (DB::getDriverName() !== 'mysql' || app()->runningUnitTests()) {
            return;
        }

        foreach (self::INVENTORY_TABLES as $table) {
            DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
        }
    }
}
