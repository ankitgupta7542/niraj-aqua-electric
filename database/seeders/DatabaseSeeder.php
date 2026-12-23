<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Settings
        $settings = [
            'store_name' => 'Niraj Aqua Electric',
            'store_tagline' => 'Electrical, Lights, Fans & Water Purifiers',
            'store_address' => 'Shop No. 4, Main Market, Station Road',
            'store_phone' => '+91 98765 43210',
            'currency_symbol' => '₹',
            'default_low_stock_threshold' => '5',
            'allow_storekeeper_adjust_stock' => '1',
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        // 2. Users
        $admin = User::firstOrCreate(
            ['email' => 'admin@store.com'],
            [
                'name' => 'Store Owner (Admin)',
                'phone' => '9876543210',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'status' => 'active',
            ]
        );

        $storekeeper = User::firstOrCreate(
            ['email' => 'storekeeper@store.com'],
            [
                'name' => 'Ramesh Storekeeper',
                'phone' => '9876543211',
                'password' => Hash::make('password'),
                'role' => 'storekeeper',
                'status' => 'active',
            ]
        );

        // 3. Categories, products and opening stock
        $this->call(DemoInventorySeeder::class);

        // Record seed activity log
        ActivityLog::firstOrCreate(
            ['action' => 'system_seeded'],
            [
                'user_id' => $admin->id,
                'entity_type' => 'System',
                'entity_id' => 1,
                'description' => 'Initial database seeded with categories, realistic electrical products, and admin credentials.',
                'ip_address' => '127.0.0.1',
            ]
        );
    }
}
