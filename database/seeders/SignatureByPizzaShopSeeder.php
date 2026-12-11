<?php

namespace Database\Seeders;

use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\Shop;
use App\Models\User;
use App\Services\MenuTextParserService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SignatureByPizzaShopSeeder extends Seeder
{
    /**
     * Seed Signature by Pizza Restaurant (Ampara) with its default Admin account, tables, and full pizza menu.
     */
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(
            ['name' => Role::ADMIN],
            ['label' => 'Shop Owner / Administrator']
        );

        $superAdminId = User::where('email', 'superadmin@rasaampara.local')->value('id');

        $shop = Shop::updateOrCreate(
            ['slug' => 'signature-by-pizza'],
            [
                'name' => 'Signature by Pizza Restaurant',
                'owner_name' => 'Signature by Pizza Management',
                'phone' => '0763971146 / 0704215087',
                'address' => 'Ampara',
                'description' => 'Taste the Real Pizza — L Size Only (8 Pieces). Chicken Pizza, Jumbo Sausages Pizza, Prawn Pizza, Vegetable Pizza & Special VIP / Cheese Pizza.',
                'vat_rate' => 0.00,
                'service_charge_rate' => 0.00,
                'max_cashier_discount' => 10.00,
                'status' => Shop::STATUS_ACTIVE,
                'status_reason' => null,
                'approved_at' => now(),
                'approved_by' => $superAdminId,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['shop_id' => $shop->id, 'role_id' => $adminRole->id],
            [
                'name' => 'Signature by Pizza (Shop Owner / Admin)',
                'email' => 'signature-pizza@amparafoodportal.local',
                'password' => Hash::make('Pizza@2026'),
                'pin_code' => Hash::make('1234'),
                'is_active' => true,
            ]
        );

        foreach (['ONLINE-TAKEAWAY', 'T-01', 'T-02', 'T-03', 'T-04'] as $tableNo) {
            RestaurantTable::firstOrCreate(
                ['shop_id' => $shop->id, 'table_number' => $tableNo],
                ['qr_token' => (string) Str::uuid(), 'status' => 'vacant']
            );
        }

        $menuText = <<<'MENU'
### Chicken Pizza (L Size - 8 Pieces)
| Item | Price (Rs.) |
| --- | --- |
| Chicken Pizza | 1300 |
| Devil Chicken Pizza | 1500 |
| Crispy Chicken Pizza | 1400 |
| Devil Crispy Chicken Pizza | 1600 |

### Sausages Pizza (Jumbo - L Size - 8 Pieces)
| Item | Price (Rs.) |
| --- | --- |
| Sausages Pizza | 1000 |
| Kochchi Sausages Pizza | 1300 |
| Cheese & Onion Sausages Pizza | 1400 |
| Sausages Devil Pizza | 1250 |
| Kochchi Devil Sausages Pizza | 1400 |

### Prawn Pizza (L Size - 8 Pieces)
| Item | Price (Rs.) |
| --- | --- |
| Prawns Devil Pizza | 1900 |
| Prawns Pizza | 1800 |

### Vegetable Pizza (L Size - 8 Pieces)
| Item | Price (Rs.) |
| --- | --- |
| Margharita Pizza | 800 |
| Butter Mushroom Pizza | 1300 |
| Vegetable Pizza | 1000 |

### Special Pizza (L Size Only - 8 Pieces)
| Item | Price (Rs.) |
| --- | --- |
| Vip Pizza | 2300 |
| Cheese Pizza | 1400 |
MENU;

        app(MenuTextParserService::class)->importIntoShop($shop, $menuText);
    }
}
