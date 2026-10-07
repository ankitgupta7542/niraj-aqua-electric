<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;
use App\Models\StockHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

        // 3. Categories
        $categoriesData = [
            ['name' => 'Wires & Cables', 'description' => 'Single core, multi strand, industrial and flexible house wires.'],
            ['name' => 'LED Bulbs', 'description' => 'Energy efficient B22 and E27 standard & emergency LED bulbs.'],
            ['name' => 'LED Lights & Panels', 'description' => 'Downlights, batten lights, flood lights, and surface panels.'],
            ['name' => 'Switches & Sockets', 'description' => 'Modular switches, sockets, fan regulators, and cover plates.'],
            ['name' => 'MCB & Distribution', 'description' => 'Single pole, double pole MCBs, isolators, and distribution boxes.'],
            ['name' => 'Fans', 'description' => 'Ceiling fans, exhaust fans, table fans, and wall fans.'],
            ['name' => 'Water Filters & RO', 'description' => 'Domestic RO purifiers, UV purifiers, and gravity filters.'],
            ['name' => 'RO Spare Parts', 'description' => 'RO membranes, sediment filters, carbon filters, pumps, and SVs.'],
            ['name' => 'Electrical Tools', 'description' => 'Pliers, wire strippers, testers, multimeters, and soldering irons.'],
            ['name' => 'Plumbing', 'description' => 'CPVC pipes, fittings, valves, brass fittings, and solvent cements.'],
            ['name' => 'Other Accessories', 'description' => 'Insulation tapes, extension cords, fuses, and conduits.'],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['name']] = Category::firstOrCreate(
                ['slug' => Str::slug($cat['name'])],
                [
                    'name' => $cat['name'],
                    'description' => $cat['description'],
                    'status' => 'active',
                ]
            );
        }

        // Ensure directory exists for product placeholder images
        if (!Storage::disk('public')->exists('products')) {
            Storage::disk('public')->makeDirectory('products');
        }

        // Generate a helper SVG for mock images
        $generateSvg = function ($text, $color) {
            return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600">
  <rect width="600" height="600" fill="{$color}"/>
  <rect x="20" y="20" width="560" height="560" fill="none" stroke="#ffffff" stroke-width="4" stroke-opacity="0.3" rx="16"/>
  <circle cx="300" cy="240" r="80" fill="#ffffff" fill-opacity="0.15"/>
  <path d="M260 240 L340 240 M300 200 L300 280" stroke="#ffffff" stroke-width="8" stroke-linecap="round"/>
  <text x="300" y="380" font-family="system-ui, sans-serif" font-size="28" font-weight="bold" fill="#ffffff" text-anchor="middle">{$text}</text>
  <text x="300" y="420" font-family="system-ui, sans-serif" font-size="18" fill="#ffffff" fill-opacity="0.8" text-anchor="middle">Niraj Aqua Electric</text>
</svg>
SVG;
        };

        // 4. Products Sample Data
        $productsData = [
            [
                'name' => 'Polycab 1.5 Sqmm Copper Wire Red 90m',
                'sku' => 'WIR-PLY-15R',
                'category' => 'Wires & Cables',
                'brand' => 'Polycab',
                'model_number' => 'Optima Flame Retardant 1.5mm',
                'short_description' => '90-meter roll of 1.5 sqmm red flame retardant copper house wire.',
                'description' => 'Pure electrolytic grade copper multi-strand wire with high oxygen and temperature resistance.',
                'purchase_price' => 1250.00,
                'selling_price' => 1650.00,
                'minimum_selling_price' => 1500.00,
                'current_stock' => 45,
                'low_stock_threshold' => 10,
                'color' => '#dc2626',
            ],
            [
                'name' => 'Havells 2.5 Sqmm FR-LSH Copper Wire Blue 90m',
                'sku' => 'WIR-HAV-25B',
                'category' => 'Wires & Cables',
                'brand' => 'Havells',
                'model_number' => 'Life Line Plus S3',
                'short_description' => 'High insulation 2.5 sqmm blue wire for power circuits and AC points.',
                'description' => '100% conductivity copper conductors with dual insulation layers for heavy load appliances.',
                'purchase_price' => 2100.00,
                'selling_price' => 2650.00,
                'minimum_selling_price' => 2450.00,
                'current_stock' => 28,
                'low_stock_threshold' => 8,
                'color' => '#2563eb',
            ],
            [
                'name' => 'Finolex 4.0 Sqmm Industrial Cable Black 100m',
                'sku' => 'WIR-FIN-40B',
                'category' => 'Wires & Cables',
                'brand' => 'Finolex',
                'model_number' => 'Industrial FR 4.0mm',
                'short_description' => 'Heavy duty 4.0 sqmm black wire for mains and geysers.',
                'description' => 'Flame retardant flexible PVC insulated multi-strand copper cable.',
                'purchase_price' => 3400.00,
                'selling_price' => 4200.00,
                'minimum_selling_price' => 3900.00,
                'current_stock' => 4, // Low stock demo
                'low_stock_threshold' => 5,
                'color' => '#1e293b',
            ],
            [
                'name' => 'Philips LED Bulb 9W Cool Day White',
                'sku' => 'LED-PHI-09W',
                'category' => 'LED Bulbs',
                'brand' => 'Philips',
                'model_number' => 'Stellar 9W B22 6500K',
                'short_description' => 'High lumen 9 Watt cool white standard B22 base LED bulb.',
                'description' => 'Up to 900 lumens brightness with EyeComfort technology and wide voltage protection.',
                'purchase_price' => 68.00,
                'selling_price' => 120.00,
                'minimum_selling_price' => 100.00,
                'current_stock' => 120,
                'low_stock_threshold' => 20,
                'color' => '#0284c7',
            ],
            [
                'name' => 'Syska LED Bulb 12W Warm White B22',
                'sku' => 'LED-SYS-12W',
                'category' => 'LED Bulbs',
                'brand' => 'Syska',
                'model_number' => 'SSK-SRL-12W-WW',
                'short_description' => '12W warm yellow glow LED bulb for living and dining spaces.',
                'description' => 'Energy saving 3000K warm white bulb with 25000 hours rated life.',
                'purchase_price' => 95.00,
                'selling_price' => 160.00,
                'minimum_selling_price' => 140.00,
                'current_stock' => 3, // Low stock demo
                'low_stock_threshold' => 10,
                'color' => '#d97706',
            ],
            [
                'name' => 'Wipro Garnet 20W LED Batten Light 4ft',
                'sku' => 'LGT-WIP-20B',
                'category' => 'LED Lights & Panels',
                'brand' => 'Wipro',
                'model_number' => 'Garnet D612065',
                'short_description' => 'Slim 20W 4-foot LED tubelight with uniform glare-free light.',
                'description' => 'Polycarbonate body with inbuilt surge protection up to 4kV.',
                'purchase_price' => 160.00,
                'selling_price' => 260.00,
                'minimum_selling_price' => 220.00,
                'current_stock' => 50,
                'low_stock_threshold' => 15,
                'color' => '#059669',
            ],
            [
                'name' => 'Havells Adore 15W Slim Round LED Panel',
                'sku' => 'LGT-HAV-15P',
                'category' => 'LED Lights & Panels',
                'brand' => 'Havells',
                'model_number' => 'Adore 15W Round 6500K',
                'short_description' => 'Concealed ceiling downlight panel with edge-lit technology.',
                'description' => 'Sleek aluminum housing with high efficiency driver.',
                'purchase_price' => 290.00,
                'selling_price' => 480.00,
                'minimum_selling_price' => 420.00,
                'current_stock' => 25,
                'low_stock_threshold' => 8,
                'color' => '#7c3aed',
            ],
            [
                'name' => 'Anchor Roma 10A 1-Way Modular Switch White',
                'sku' => 'SWT-ANC-10W',
                'category' => 'Switches & Sockets',
                'brand' => 'Anchor by Panasonic',
                'model_number' => 'Roma Classic 21001',
                'short_description' => 'Standard 1-module 10 Amp single way rocker switch.',
                'description' => 'Silver cadmium contacts for spark-free performance and 100,000 click durability.',
                'purchase_price' => 24.00,
                'selling_price' => 45.00,
                'minimum_selling_price' => 38.00,
                'current_stock' => 200,
                'low_stock_threshold' => 30,
                'color' => '#475569',
            ],
            [
                'name' => 'Anchor Roma 16A 6-Pin Shuttered Socket',
                'sku' => 'SWT-ANC-16S',
                'category' => 'Switches & Sockets',
                'brand' => 'Anchor by Panasonic',
                'model_number' => 'Roma Classic 21102',
                'short_description' => '2-module heavy 16A/6A universal socket with safety shutter.',
                'description' => 'Child safety shutter mechanism with pure brass terminals.',
                'purchase_price' => 85.00,
                'selling_price' => 140.00,
                'minimum_selling_price' => 120.00,
                'current_stock' => 0, // Out of stock demo
                'low_stock_threshold' => 15,
                'color' => '#64748b',
            ],
            [
                'name' => 'Schneider Electric 16A Single Pole C-Curve MCB',
                'sku' => 'MCB-SCH-16C',
                'category' => 'MCB & Distribution',
                'brand' => 'Schneider Electric',
                'model_number' => 'Acti9 xC60 C16A 1P',
                'short_description' => '10kA breaking capacity single pole miniature circuit breaker.',
                'description' => 'Certified bi-connect terminals with fast closing mechanism for optimal protection.',
                'purchase_price' => 135.00,
                'selling_price' => 220.00,
                'minimum_selling_price' => 190.00,
                'current_stock' => 40,
                'low_stock_threshold' => 10,
                'color' => '#16a34a',
            ],
            [
                'name' => 'Legrand DX3 32A Double Pole Isolator MCB',
                'sku' => 'MCB-LEG-32D',
                'category' => 'MCB & Distribution',
                'brand' => 'Legrand',
                'model_number' => 'DX3 DP 32A 412002',
                'short_description' => 'Main switch isolator 32 Amp double pole 240V.',
                'description' => 'Rotary mechanism isolator for clean electrical isolation of residential circuits.',
                'purchase_price' => 310.00,
                'selling_price' => 490.00,
                'minimum_selling_price' => 430.00,
                'current_stock' => 14,
                'low_stock_threshold' => 6,
                'color' => '#ea580c',
            ],
            [
                'name' => 'Crompton Hill Briz 1200mm Ceiling Fan Opal White',
                'sku' => 'FAN-CRP-1200',
                'category' => 'Fans',
                'brand' => 'Crompton',
                'model_number' => 'Hill Briz 48 Inch',
                'short_description' => 'High speed 380 RPM 100% copper motor ceiling fan.',
                'description' => 'Double ball bearing mechanism with aluminum blades for rust-free operation.',
                'purchase_price' => 1450.00,
                'selling_price' => 1950.00,
                'minimum_selling_price' => 1800.00,
                'current_stock' => 18,
                'low_stock_threshold' => 5,
                'color' => '#0891b2',
            ],
            [
                'name' => 'Orient Electric Apex-FX 1200mm High Speed Fan Brown',
                'sku' => 'FAN-ORT-1200',
                'category' => 'Fans',
                'brand' => 'Orient Electric',
                'model_number' => 'Apex-FX 53W',
                'short_description' => 'High air delivery 210 CMM decorative ceiling fan.',
                'description' => 'Wider tip blades for maximum air throw and low noise operation.',
                'purchase_price' => 1380.00,
                'selling_price' => 1890.00,
                'minimum_selling_price' => 1750.00,
                'current_stock' => 22,
                'low_stock_threshold' => 5,
                'color' => '#78350f',
            ],
            [
                'name' => 'Kent Grand Plus RO Water Purifier 9L',
                'sku' => 'RO-KNT-GRND',
                'category' => 'Water Filters & RO',
                'brand' => 'Kent RO',
                'model_number' => 'Kent Grand Plus 11001',
                'short_description' => 'Wall mount RO+UV+UF+TDS control with mineral RO technology.',
                'description' => '20 liters per hour purification capacity with in-tank UV disinfection LED.',
                'purchase_price' => 12500.00,
                'selling_price' => 16500.00,
                'minimum_selling_price' => 15200.00,
                'current_stock' => 6,
                'low_stock_threshold' => 2,
                'color' => '#0369a1',
            ],
            [
                'name' => 'Aquaguard Sure Delight NXT RO Water Purifier',
                'sku' => 'RO-AQG-DLT',
                'category' => 'Water Filters & RO',
                'brand' => 'Aquaguard Eureka Forbes',
                'model_number' => 'Sure Delight NXT RO+UV',
                'short_description' => 'Compact 6-stage water purifier with Smart LED indication.',
                'description' => 'High recovery RO membrane suitable for borewell and municipal water up to 2000 TDS.',
                'purchase_price' => 7800.00,
                'selling_price' => 10999.00,
                'minimum_selling_price' => 9900.00,
                'current_stock' => 8,
                'low_stock_threshold' => 3,
                'color' => '#0284c7',
            ],
            [
                'name' => 'Dow Filmtec 75 GPD RO Membrane Original',
                'sku' => 'RO-SP-FLM75',
                'category' => 'RO Spare Parts',
                'brand' => 'DuPont FilmTec',
                'model_number' => 'BW60-1812-75',
                'short_description' => 'Authentic high rejection 75 Gallons per day thin film composite membrane.',
                'description' => 'High TDS reduction up to 98% with anti-scaling resistance.',
                'purchase_price' => 1100.00,
                'selling_price' => 1750.00,
                'minimum_selling_price' => 1550.00,
                'current_stock' => 35,
                'low_stock_threshold' => 8,
                'color' => '#0d9488',
            ],
            [
                'name' => 'Pre-Carbon Filter Cartridge 10 Inch Spun',
                'sku' => 'RO-SP-CRB10',
                'category' => 'RO Spare Parts',
                'brand' => 'Aqua Fresh',
                'model_number' => 'GAC Carbon 10"',
                'short_description' => 'Granular activated carbon inline pre-filter for chlorine removal.',
                'description' => 'Food grade high iodine coconut shell carbon with 1/4" push fit ports.',
                'purchase_price' => 120.00,
                'selling_price' => 250.00,
                'minimum_selling_price' => 200.00,
                'current_stock' => 60,
                'low_stock_threshold' => 15,
                'color' => '#334155',
            ],
            [
                'name' => 'Taparia 8 Inch Combination Plier Insulated',
                'sku' => 'TOL-TAP-PL8',
                'category' => 'Electrical Tools',
                'brand' => 'Taparia',
                'model_number' => '1621-8J',
                'short_description' => 'Drop forged high carbon steel combination plier with 1000V insulation.',
                'description' => 'Induction hardened cutting edges suitable for hard copper and aluminum wires.',
                'purchase_price' => 195.00,
                'selling_price' => 290.00,
                'minimum_selling_price' => 260.00,
                'current_stock' => 15,
                'low_stock_threshold' => 4,
                'color' => '#b91c1c',
            ],
            [
                'name' => 'Stanley Heavy Duty Digital Multimeter',
                'sku' => 'TOL-STN-MM1',
                'category' => 'Electrical Tools',
                'brand' => 'Stanley',
                'model_number' => 'STHT0-77364',
                'short_description' => 'Digital multimeter with backlit LCD for AC/DC voltage and continuity testing.',
                'description' => 'Features overload protection, data hold, and buzzer continuity function.',
                'purchase_price' => 850.00,
                'selling_price' => 1250.00,
                'minimum_selling_price' => 1150.00,
                'current_stock' => 2, // Low stock demo
                'low_stock_threshold' => 3,
                'color' => '#eab308',
            ],
            [
                'name' => 'Supreme 1 Inch CPVC Brass Elbow 90 Deg',
                'sku' => 'PLM-SUP-EL1',
                'category' => 'Plumbing',
                'brand' => 'Supreme Pipes',
                'model_number' => 'CPVC-FIB-25',
                'short_description' => '1 inch (25mm) CPVC elbow with heavy threaded brass female insert.',
                'description' => 'SDR 11 rated for hot and cold potable water distribution.',
                'purchase_price' => 65.00,
                'selling_price' => 110.00,
                'minimum_selling_price' => 95.00,
                'current_stock' => 85,
                'low_stock_threshold' => 20,
                'color' => '#ca8a04',
            ],
            [
                'name' => 'Astral 1 Inch CPVC Ball Valve Heavy Duty',
                'sku' => 'PLM-AST-BV1',
                'category' => 'Plumbing',
                'brand' => 'Astral Pipes',
                'model_number' => 'Aquasafe BV-1IN',
                'short_description' => 'Quarter-turn handle CPVC ball valve for tank and line shutoff.',
                'description' => 'High pressure leak-proof PTFE seat ball valve with ergonomic handle.',
                'purchase_price' => 140.00,
                'selling_price' => 230.00,
                'minimum_selling_price' => 200.00,
                'current_stock' => 30,
                'low_stock_threshold' => 8,
                'color' => '#0284c7',
            ],
        ];

        foreach ($productsData as $index => $item) {
            $cat = $categories[$item['category']];

            $product = Product::firstOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $cat->id,
                    'name' => $item['name'],
                    'brand' => $item['brand'],
                    'model_number' => $item['model_number'],
                    'short_description' => $item['short_description'],
                    'description' => $item['description'],
                    'notes' => 'Supplier standard packaging. Ready for retail shelf.',
                    'purchase_price' => $item['purchase_price'],
                    'selling_price' => $item['selling_price'],
                    'minimum_selling_price' => $item['minimum_selling_price'],
                    'current_stock' => $item['current_stock'],
                    'low_stock_threshold' => $item['low_stock_threshold'],
                    'status' => 'active',
                ]
            );

            // Generate 2 sample images for each product
            $image1File = 'products/' . $product->sku . '_primary.svg';
            $image2File = 'products/' . $product->sku . '_detail.svg';

            if (!Storage::disk('public')->exists($image1File)) {
                $svg1 = $generateSvg($product->brand . ' - ' . substr($product->name, 0, 20), $item['color']);
                Storage::disk('public')->put($image1File, $svg1);
            }

            if (!Storage::disk('public')->exists($image2File)) {
                $svg2 = $generateSvg('Box / Spec: ' . $product->sku, '#334155');
                Storage::disk('public')->put($image2File, $svg2);
            }

            ProductImage::firstOrCreate(
                ['product_id' => $product->id, 'image_path' => $image1File],
                ['sort_order' => 1, 'is_primary' => true]
            );

            ProductImage::firstOrCreate(
                ['product_id' => $product->id, 'image_path' => $image2File],
                ['sort_order' => 2, 'is_primary' => false]
            );

            // Create initial stock history
            StockHistory::firstOrCreate(
                ['product_id' => $product->id, 'reason' => 'Initial inventory opening stock'],
                [
                    'user_id' => $admin->id,
                    'previous_quantity' => 0,
                    'quantity_changed' => $item['current_stock'],
                    'new_quantity' => $item['current_stock'],
                    'type' => 'Stock Added',
                ]
            );
        }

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
