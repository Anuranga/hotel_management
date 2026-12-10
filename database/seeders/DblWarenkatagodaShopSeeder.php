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

class DblWarenkatagodaShopSeeder extends Seeder
{
    /**
     * Seed DBL, Warenkatagoda (Ampara) with its default Admin account, tables, and full menu.
     */
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(
            ['name' => Role::ADMIN],
            ['label' => 'Shop Owner / Administrator']
        );

        $superAdminId = User::where('email', 'superadmin@rasaampara.local')->value('id');

        $shop = Shop::updateOrCreate(
            ['slug' => 'dbl-warenkatagoda'],
            [
                'name' => 'DBL Warenkatagoda',
                'owner_name' => 'DBL Management',
                'phone' => '0702152000',
                'address' => 'Warenkatagoda, Ampara',
                'description' => 'Chicken, Pork, Beef, Cuttlefish & Prawns Bites, Sausages Devilled, Omelettes, Chopsuey Rice, Special Sawan Packs, Soups, Noodles & Rice and Curry.',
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

        User::updateOrCreate(
            ['email' => 'dbl-warenkatagoda@amparafoodportal.local'],
            [
                'shop_id' => $shop->id,
                'role_id' => $adminRole->id,
                'name' => 'DBL Warenkatagoda (Shop Owner / Admin)',
                'password' => Hash::make('DBL@2026'),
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
### Chicken Bites
| Item | Price (Rs.) |
| --- | --- |
| චිකන් ඩෙවල් (Chicken Devilled 250g) | 1200 |
| චිකන් ෆ්‍රයිඩ් (Chicken Fried 300g) | 1450 |
| චිකන් ස්ටූ (Chicken Stew 250g) | 1690 |
| චිකන් කරි (Chicken Curry 250g) | 1200 |

### Pork Bites
| Item | Price (Rs.) |
| --- | --- |
| පෝර්ක් ඩෙවල් (Pork Devilled 250g) | 1490 |
| පෝර්ක් ෆ්‍රයිඩ් (Pork Fried 300g) | 1590 |
| පෝර්ක් ස්ටූ (Pork Stew 250g) | 1750 |
| පෝර්ක් කරි (Pork Curry 250g) | 1490 |

### Beef Bites
| Item | Price (Rs.) |
| --- | --- |
| බීෆ් ඩෙවල් (Beef Devilled 250g) | 1490 |
| බීෆ් ෆ්‍රයිඩ් (Beef Fried 300g) | 1590 |
| බීෆ් ස්ටූ (Beef Stew 250g) | 1750 |
| බීෆ් කරි (Beef Curry 250g) | 1490 |

### Cuttlefish Bites
| Item | Price (Rs.) |
| --- | --- |
| දැල්ලෝ ඩෙවල් (Cuttlefish Devilled 250g) | 1550 |
| හොට් බටර් දැල්ලෝ (Hot Butter Cuttlefish 250g) | 1850 |

### Sausages Devilled
| Item | Price (Rs.) |
| --- | --- |
| සොසේජස් ඩෙවල් (Sausages Devilled) | 850 |
| සොසේජස් ෆ්‍රයිඩ් (Sausages Fried) | 800 |
| ජම්බෝ සොසේජස් (Jumbo Sausages - 3 Pcs) | 650 |

### Vegetables Bites
| Item | Price (Rs.) |
| --- | --- |
| මෂ්රූම් (Mushroom) | 750 |
| අල චිප්ස් (Potato Chips 250g) | 1000 |
| බොයිල් වෙජිටබල් (Boiled Vegetable) | 750 |

### Prawns
| Item | Price (Rs.) |
| --- | --- |
| ඉස්සෝ ඩෙවල් (Prawns Devilled 250g) | 1390 |
| ෆ්‍රයිඩ් ඉස්සෝ (Fried Prawns 300g) | 1490 |
| මික්ස් සීෆුඩ් ඩෙවල් (Mixed Seafood Devilled 300g) | 1750 |

### Omelette
| Item | Price (Rs.) |
| --- | --- |
| ප්ලේන් ඔම්ලට් (Plain Omelette - Two Egg) | 300 |
| චිකන් ඔම්ලට් (Chicken Omelette - Two Egg) | 450 |
| චීස් ඔම්ලට් (Cheese Omelette - Two Egg) | 450 |
| බුල්ස්අයි (Bullseye - One Egg) | 150 |

### Chopsy Rice
| Item | Price (Rs.) |
| --- | --- |
| එළවළු චොප්සි රයිස් (Vegetable Chopsuey Rice) | 1100 |
| චිකන් චොප්සි රයිස් (Chicken Chopsuey Rice) | 1600 |
| සීෆුඩ් චොප්සි රයිස් (Seafood Chopsuey Rice) | 1950 |
| මික්ස් චොප්සි රයිස් (Mixed Chopsuey Rice) | 2490 |

### Special Sawan
| Item | Price (Rs.) |
| --- | --- |
| බිරියානි සවාන් (Biryani Sawan - One Person) | 990 |
| බිරියානි සවාන් (Biryani Sawan - Free: 5 Chicken Legs, 5 Eggs) | 3490 |
| සවාන් රයිස් (Sawan Rice - Free: Chicken Kottu, Chicken Rice, 4 Legs, 4 Bullseye, Pepsi 1L) | 4590 |
| චීස් කොත්තු සවාන් (Cheese Kottu Sawan - Free: 5 Chicken Legs) | 3290 |
| චිකන් චොප්සි සවාන් (Chicken Chopsuey Sawan - Free: Pepsi 1L) | 3490 |

### Soup
| Item | Price (Rs.) |
| --- | --- |
| එළවළු සුප් (Vegetable Soup) | 450 |
| චිකන් සුප් (Chicken Soup) | 590 |
| සීෆුඩ් සුප් (Seafood Soup) | 790 |

### Noodles
| Item | Half (Rs.) | Full (Rs.) |
| --- | --- | --- |
| එළවළු නූඩ්ල්ස් (Vegetable Noodles) | 500 | 700 |
| බිත්තර නූඩ්ල්ස් (Egg Noodles) | 550 | 800 |
| චිකන් නූඩ්ල්ස් (Chicken Noodles) | 600 | 1000 |
| සීෆුඩ් නූඩ්ල්ස් (Seafood Noodles) | 1000 | 1450 |
| මික්ස් නූඩ්ල්ස් (Mixed Noodles) | 1200 | 1550 |

### Rice & Curry
| Item | Kekulu (Rs.) | Samba (Rs.) |
| --- | --- | --- |
| එළවළු කෑම (Vegetable Rice & Curry) | 260 | 300 |
| බිත්තර කෑම (Egg Rice & Curry) | 320 | 360 |
| චිකන් කෑම (Chicken Rice & Curry) | 350 | 400 |
| වැව් කෑම (Lake Fish Rice & Curry) | 380 | 430 |

### Bites
| Item | Price (Rs.) |
| --- | --- |
| සොසේජස් බයිට් (Sausages Bite) | 350 |
| සාලයෝ බයිට් (Salaya Fish Bite) | 600 |
| බිත්තර බයිට් (Egg Bite) | 350 |
| ෆිෂ් ෆින්ගර් (Fish Finger 100g) | 500 |
| ෆිෂ් ෆින්ගර් (Fish Finger 250g) | 1500 |
| මාළු ප්ලේට් (Fish Plate) | 350 |
MENU;

        app(MenuTextParserService::class)->importIntoShop($shop, $menuText);
    }
}
