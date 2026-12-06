<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with production-ready default roles, Ampara food shops, users, tables, categories, and menu items.
     */
    public function run(): void
    {
        // 1. Seed Roles
        $rolesData = [
            Role::SUPER_ADMIN => 'Portal Super Administrator',
            Role::ADMIN => 'Shop Owner / Administrator',
            Role::MANAGER => 'Shop Duty Manager',
            Role::STAFF => 'Sales Assistant / Waitstaff',
            Role::CASHIER => 'Cashier & Billing Officer',
            Role::KITCHEN => 'Kitchen / Food Maker (Chef)',
        ];

        $roles = [];
        foreach ($rolesData as $name => $label) {
            $roles[$name] = Role::updateOrCreate(
                ['name' => $name],
                ['label' => $label]
            );
        }

        // 1A. Seed Portal Super Admin (Approves, Activates, Deactivates, and Temporarily Blocks Shops)
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@rasaampara.local'],
            [
                'shop_id' => null,
                'role_id' => $roles[Role::SUPER_ADMIN]->id,
                'name' => 'RasaAmpara Super Admin',
                'password' => Hash::make('password'),
                'pin_code' => Hash::make('0000'),
                'is_active' => true,
            ]
        );

        // 1B. Seed Flagship Ampara Shop #1: Odara Food Pvt Limited
        $odaraShop = Shop::updateOrCreate(
            ['slug' => 'odara-food-ampara'],
            [
                'name' => 'Odara Food Pvt Limited (Ampara Flagship)',
                'owner_name' => 'Nuwan Wijesinghe',
                'phone' => '0771234567',
                'address' => 'No. 42, D.S. Senanayake Street, Ampara',
                'description' => 'Signature Rice & Curry, Lamprais, Lagoon Seafood, Mixed Rice & Artisanal Beverages in Ampara.',
                'vat_rate' => 18.00,
                'service_charge_rate' => 10.00,
                'max_cashier_discount' => 10.00,
                'status' => Shop::STATUS_ACTIVE,
                'status_reason' => null,
                'approved_at' => now(),
                'approved_by' => $superAdmin->id,
                'is_active' => true,
            ]
        );

        // 2. Seed Default Users (with hashed PIN codes for Admin & Manager)
        User::updateOrCreate(
            ['email' => 'admin@hotel.local'],
            [
                'shop_id' => $odaraShop->id,
                'role_id' => $roles[Role::ADMIN]->id,
                'name' => 'Nuwan Wijesinghe (Shop Owner / Admin)',
                'password' => Hash::make('password'),
                'pin_code' => Hash::make('9999'),
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'manager@hotel.local'],
            [
                'shop_id' => $odaraShop->id,
                'role_id' => $roles[Role::MANAGER]->id,
                'name' => 'Dilshan Fernando (Manager)',
                'password' => Hash::make('password'),
                'pin_code' => Hash::make('1234'),
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'staff@hotel.local'],
            [
                'shop_id' => $odaraShop->id,
                'role_id' => $roles[Role::STAFF]->id,
                'name' => 'Kavindu Silva (Sales Assistant)',
                'password' => Hash::make('password'),
                'pin_code' => null,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'cashier@hotel.local'],
            [
                'shop_id' => $odaraShop->id,
                'role_id' => $roles[Role::CASHIER]->id,
                'name' => 'Nadeesha Perera (Cashier)',
                'password' => Hash::make('password'),
                'pin_code' => null,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'kitchen@hotel.local'],
            [
                'shop_id' => $odaraShop->id,
                'role_id' => $roles[Role::KITCHEN]->id,
                'name' => 'Chef Rohan De Silva (Kitchen)',
                'password' => Hash::make('password'),
                'pin_code' => null,
                'is_active' => true,
            ]
        );

        // 3. Seed Restaurant Tables with UUID QR Tokens
        for ($i = 1; $i <= 8; $i++) {
            $tableNumber = sprintf('T-%02d', $i);
            RestaurantTable::firstOrCreate(
                [
                    'shop_id' => $odaraShop->id,
                    'table_number' => $tableNumber,
                ],
                [
                    'qr_token' => (string) Str::uuid(),
                    'status' => 'vacant',
                ]
            );
        }

        RestaurantTable::firstOrCreate(
            [
                'shop_id' => $odaraShop->id,
                'table_number' => 'ONLINE-TAKEAWAY',
            ],
            [
                'qr_token' => (string) Str::uuid(),
                'status' => 'vacant',
            ]
        );

        // 4. Seed Menu Categories (Starters, Mains, Desserts, Beverages)
        $categoriesConfig = [
            [
                'name' => 'Starters',
                'slug' => 'starters',
                'station' => 'kitchen',
                'display_order' => 1,
                'items' => [
                    [
                        'name' => 'Negombo Crispy Calamari Rings',
                        'description' => 'Golden fried lagoon calamari tossed with curry leaves, crushed black pepper, and lime aioli.',
                        'price' => 1850.00,
                        'cost_price' => 680.00,
                        'current_stock' => 40,
                        'is_vat_exempt' => false,
                    ],
                    [
                        'name' => 'Roasted Pumpkin & Coconut Veloute',
                        'description' => 'Silky heirloom pumpkin soup infused with toasted cumin and Ceylon cinnamon croutons.',
                        'price' => 1250.00,
                        'cost_price' => 390.00,
                        'current_stock' => -1,
                        'is_vat_exempt' => false,
                    ],
                    [
                        'name' => 'Mutton Rolls with Kochchi Dip (3 Pcs)',
                        'description' => 'Traditional spiced slow-cooked mutton and potato croquettes crumb-fried to perfection.',
                        'price' => 1450.00,
                        'cost_price' => 520.00,
                        'current_stock' => 25,
                        'is_vat_exempt' => false,
                    ],
                ],
            ],
            [
                'name' => 'Mains',
                'slug' => 'mains',
                'station' => 'kitchen',
                'display_order' => 2,
                'items' => [
                    [
                        'name' => 'Jaffna Lagoon Crab Curry & Roast Paan',
                        'description' => 'Signature mud crab simmered in roasted northern spices, drumstick leaves, and thick coconut milk.',
                        'price' => 4600.00,
                        'cost_price' => 1950.00,
                        'current_stock' => 15,
                        'is_vat_exempt' => false,
                    ],
                    [
                        'name' => 'Odara Signature Lamprais',
                        'description' => 'Dutch-Burgher banana-leaf baked samba rice with mixed meat curry, seeni sambol, frikkadels, and ash plantain.',
                        'price' => 2950.00,
                        'cost_price' => 1100.00,
                        'current_stock' => 30,
                        'is_vat_exempt' => false,
                    ],
                    [
                        'name' => 'Chargrilled Mahi-Mahi Fillet',
                        'description' => 'Southern coast mahi-mahi with garlic herb butter, whipped potato mash, and grilled asparagus.',
                        'price' => 3400.00,
                        'cost_price' => 1320.00,
                        'current_stock' => 20,
                        'is_vat_exempt' => false,
                    ],
                ],
            ],
            [
                'name' => 'Desserts',
                'slug' => 'desserts',
                'station' => 'bar',
                'display_order' => 3,
                'items' => [
                    [
                        'name' => 'Kithul Jaggery Watalappan',
                        'description' => 'Steamed spiced coconut custard sweetened with pure kithul jaggery and roasted cashews.',
                        'price' => 1150.00,
                        'cost_price' => 340.00,
                        'current_stock' => 35,
                        'is_vat_exempt' => false,
                    ],
                    [
                        'name' => 'Warm Dark Chocolate Lava Cake',
                        'description' => '70% single-origin chocolate fondant served with Madagascar vanilla bean gelato.',
                        'price' => 1550.00,
                        'cost_price' => 490.00,
                        'current_stock' => 20,
                        'is_vat_exempt' => false,
                    ],
                ],
            ],
            [
                'name' => 'Beverages',
                'slug' => 'beverages',
                'station' => 'bar',
                'display_order' => 4,
                'items' => [
                    [
                        'name' => 'Chilled King Coconut (Thambili)',
                        'description' => 'Freshly harvested golden Sri Lankan king coconut served chilled (VAT Exempt natural produce).',
                        'price' => 650.00,
                        'cost_price' => 180.00,
                        'current_stock' => -1,
                        'is_vat_exempt' => true,
                    ],
                    [
                        'name' => 'Ceylon Artisanal Iced Peach Tea',
                        'description' => 'Nuwara Eliya high-grown broken orange pekoe brewed cold with white peach and mint.',
                        'price' => 890.00,
                        'cost_price' => 210.00,
                        'current_stock' => -1,
                        'is_vat_exempt' => false,
                    ],
                    [
                        'name' => 'Knuckles Mountain Spring Water (750ml)',
                        'description' => 'Still natural mineral water bottled at the source.',
                        'price' => 450.00,
                        'cost_price' => 140.00,
                        'current_stock' => 100,
                        'is_vat_exempt' => true,
                    ],
                ],
            ],
        ];

        foreach ($categoriesConfig as $catData) {
            $category = Category::updateOrCreate(
                [
                    'shop_id' => $odaraShop->id,
                    'slug' => $catData['slug'],
                ],
                [
                    'name' => $catData['name'],
                    'station' => $catData['station'],
                    'display_order' => $catData['display_order'],
                    'is_active' => true,
                ]
            );

            foreach ($catData['items'] as $itemData) {
                MenuItem::updateOrCreate(
                    [
                        'shop_id' => $odaraShop->id,
                        'category_id' => $category->id,
                        'name' => $itemData['name'],
                    ],
                    [
                        'description' => $itemData['description'],
                        'price' => $itemData['price'],
                        'discount_percentage' => 0.00,
                        'cost_price' => $itemData['cost_price'],
                        'is_available' => true,
                        'is_vat_exempt' => $itemData['is_vat_exempt'],
                        'current_stock' => $itemData['current_stock'],
                    ]
                );
            }
        }

        // 5. Seed Ampara Food Shop #2: Ampara Rice & Mix Rice Hub
        $riceShop = Shop::updateOrCreate(
            ['slug' => 'ampara-rice-mix-rice-hub'],
            [
                'name' => 'Ampara Rice & Mix Rice Hub',
                'owner_name' => 'chaminda Bandara',
                'phone' => '0714567890',
                'address' => 'Clock Tower Junction, Ampara Town',
                'description' => 'Famous in Ampara for Special Chicken & Seafood Mix Rice, Basmati Fried Rice, Village Rice & Curry, and Devilled Dishes.',
                'vat_rate' => 0.00,
                'service_charge_rate' => 5.00,
                'max_cashier_discount' => 15.00,
                'status' => Shop::STATUS_ACTIVE,
                'status_reason' => null,
                'approved_at' => now(),
                'approved_by' => $superAdmin->id,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'owner.rice@ampara.local'],
            [
                'shop_id' => $riceShop->id,
                'role_id' => $roles[Role::ADMIN]->id,
                'name' => 'Chaminda Bandara (Ampara Mix Rice Owner)',
                'password' => Hash::make('password'),
                'pin_code' => Hash::make('1111'),
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'chef.rice@ampara.local'],
            [
                'shop_id' => $riceShop->id,
                'role_id' => $roles[Role::KITCHEN]->id,
                'name' => 'Kasun (Mix Rice Wok Chef)',
                'password' => Hash::make('password'),
                'pin_code' => null,
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'cashier.rice@ampara.local'],
            [
                'shop_id' => $riceShop->id,
                'role_id' => $roles[Role::CASHIER]->id,
                'name' => 'Sanduni (Mix Rice Cashier)',
                'password' => Hash::make('password'),
                'pin_code' => null,
                'is_active' => true,
            ]
        );

        foreach (['T-01', 'T-02', 'T-03', 'ONLINE-TAKEAWAY'] as $tblNo) {
            RestaurantTable::firstOrCreate(
                ['shop_id' => $riceShop->id, 'table_number' => $tblNo],
                ['qr_token' => (string) Str::uuid(), 'status' => 'vacant']
            );
        }

        $riceCat = Category::updateOrCreate(
            ['shop_id' => $riceShop->id, 'slug' => 'rice-and-mix-rice'],
            ['name' => 'Rice & Mixed Rice Specials', 'station' => 'kitchen', 'display_order' => 1, 'is_active' => true]
        );

        $riceBevCat = Category::updateOrCreate(
            ['shop_id' => $riceShop->id, 'slug' => 'fresh-juices-drinks'],
            ['name' => 'Fresh Juices & Cool Drinks', 'station' => 'bar', 'display_order' => 2, 'is_active' => true]
        );

        $riceItems = [
            [
                'category_id' => $riceCat->id,
                'name' => 'Ampara Special Mixed Rice (Chicken, Prawn, Cuttlefish & Egg)',
                'description' => 'Wok-tossed Keeri Samba basmati with roasted chicken, lagoon prawns, devilled cuttlefish, and bullseye egg.',
                'price' => 1650.00,
                'discount_percentage' => 10.00,
                'cost_price' => 750.00,
                'current_stock' => 60,
                'is_vat_exempt' => true,
            ],
            [
                'category_id' => $riceCat->id,
                'name' => 'Crispy Chicken Fried Rice & Chili Paste',
                'description' => 'Classic Sri Lankan street-style chicken fried rice served with chop suey gravy and homemade prawn chili paste.',
                'price' => 1250.00,
                'discount_percentage' => 0.00,
                'cost_price' => 520.00,
                'current_stock' => 80,
                'is_vat_exempt' => true,
            ],
            [
                'category_id' => $riceCat->id,
                'name' => 'Ampara Village Red Rice & 5 Traditional Curries',
                'description' => 'Organic Gal Oya red rice with country chicken curry, parippu, polos ambula, gotukola sambol, and papadam.',
                'price' => 850.00,
                'discount_percentage' => 5.00,
                'cost_price' => 360.00,
                'current_stock' => 100,
                'is_vat_exempt' => true,
            ],
            [
                'category_id' => $riceBevCat->id,
                'name' => 'Fresh Ampara Woodapple Juice',
                'description' => 'Chilled thick woodapple nectar blended with palm jaggery and a pinch of salt.',
                'price' => 450.00,
                'discount_percentage' => 0.00,
                'cost_price' => 140.00,
                'current_stock' => -1,
                'is_vat_exempt' => true,
            ],
        ];

        foreach ($riceItems as $rItem) {
            MenuItem::updateOrCreate(
                ['shop_id' => $riceShop->id, 'category_id' => $rItem['category_id'], 'name' => $rItem['name']],
                $rItem + ['is_available' => true]
            );
        }
    }
}
