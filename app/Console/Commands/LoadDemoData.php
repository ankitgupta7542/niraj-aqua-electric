<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\DemoInventorySeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:load-demo-data')]
#[Description('Load sample categories and products once, on an empty database (safe on the live server: no users, no settings)')]
class LoadDemoData extends Command
{
    /**
     * Setting that remembers the demo data was loaded, so it never comes back after the owner removes it.
     */
    public const LOADED_FLAG = 'demo_data_loaded';

    public function handle(): int
    {
        if (Setting::get(self::LOADED_FLAG) === '1') {
            $this->info('Demo data was loaded before. Nothing to do.');

            return self::SUCCESS;
        }

        if (Product::withTrashed()->exists()) {
            $this->info('Products already exist. Demo data is only loaded into an empty shop.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--class' => DemoInventorySeeder::class, '--force' => true]);

        Setting::set(self::LOADED_FLAG, '1');

        ActivityLog::record(
            action: 'demo_data_loaded',
            entityType: 'System',
            entityId: null,
            description: 'Sample categories and products were loaded.',
        );

        $this->info('Demo data loaded.');

        return self::SUCCESS;
    }
}
