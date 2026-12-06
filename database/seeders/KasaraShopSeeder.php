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

class KasaraShopSeeder extends Seeder
{
    /**
     * Seed Rasara Uhana Food Shop (Uhana, Ampara) with its default Admin account, tables, and full menu.
     */
    public function run(): void
    {
        $adminRole = Role::firstOrCreate(
            ['name' => Role::ADMIN],
            ['label' => 'Shop Owner / Administrator']
        );

        $superAdminId = User::where('email', 'superadmin@rasaampara.local')->value('id');

        // Upgrade earlier 'kasara' record in-place if already seeded, avoiding duplicates.
        $existingShop = Shop::whereIn('slug', ['rasara-uhana', 'kasara'])->first();

        $shopData = [
            'name' => 'Rasara Uhana',
            'slug' => 'rasara-uhana',
            'owner_name' => 'Rasara Uhana Management',
            'phone' => '063 728 40 50',
            'address' => 'Uhana, Ampara',
            'description' => 'Rice, Biryani, Chopsuey Rice, Noodles, Nasigoreng, Mongolian Rice, Kottu, Devilled Dishes, Soups, Short Eats, Bakery Items & Rasara Special Set Menu. උත්සව අවස්ථා සඳහා කෑම ඕඩර් බාරගනු ලැබේ.',
            'vat_rate' => 0.00,
            'service_charge_rate' => 0.00,
            'max_cashier_discount' => 10.00,
            'status' => Shop::STATUS_ACTIVE,
            'status_reason' => null,
            'approved_at' => now(),
            'approved_by' => $superAdminId,
            'is_active' => true,
        ];

        if ($existingShop !== null) {
            $existingShop->update($shopData);
            $shop = $existingShop->fresh();
        } else {
            $shop = Shop::create($shopData);
        }

        $existingOwner = User::whereIn('email', ['rasara-uhana@rasaampara.local', 'kasara@rasaampara.local'])->first();
        $ownerData = [
            'shop_id' => $shop->id,
            'role_id' => $adminRole->id,
            'name' => 'Rasara Uhana (Shop Owner / Admin)',
            'email' => 'rasara-uhana@rasaampara.local',
            'password' => Hash::make('password'),
            'pin_code' => Hash::make('1234'),
            'is_active' => true,
        ];

        if ($existingOwner !== null) {
            $existingOwner->update($ownerData);
        } else {
            User::create($ownerData);
        }

        // Rename old Kasara Special Set Menu category/items if already seeded
        $shop->categories()->where('name', 'Kasara Special Set Menu')->update(['name' => 'Rasara Special Set Menu']);
        $shop->menuItems()->where('name', 'Kasara Special Set Menu (M)')->update(['name' => 'Rasara Special Set Menu (M)']);
        $shop->menuItems()->where('name', 'Kasara Special Set Menu (L)')->update(['name' => 'Rasara Special Set Menu (L)']);

        foreach (['ONLINE-TAKEAWAY', 'T-01', 'T-02', 'T-03', 'T-04'] as $tableNo) {
            RestaurantTable::firstOrCreate(
                ['shop_id' => $shop->id, 'table_number' => $tableNo],
                ['qr_token' => (string) Str::uuid(), 'status' => 'vacant']
            );
        }

        $menuText = <<<'MENU'
### රයිස් වර්ග (Rice Varieties)

| ආහාරය (Item) | M (Rs.) | L (Rs.) |
| --- | --- | --- |
| වෙජිටබල් රයිස් (Vegetable Rice) | 500 | 700 |
| බිත්තර රයිස් (Egg Rice) | 550 | 900 |
| චිකන් රයිස් (Chicken Rice) | 600 | 1000 |
| ඉස්සෝ රයිස් (Prawns Rice) | 850 | 1200 |
| දැල්ලෝ රයිස් (Cuttlefish Rice) | 850 | 1200 |
| මාළු රයිස් (Fish Rice) | 600 | 1000 |
| මික්ස් රයිස් (Mixed Rice) | 1000 | 1400 |
| සී ෆුඩ් රයිස් (Seafood Rice) | 950 | 1300 |
| සොසේජස් රයිස් (Sausages Rice) | 600 | 1000 |

---

### බිරියානි වර්ග (Biryani Varieties)

| ආහාරය (Item) | M (Rs.) | L (Rs.) |
| --- | --- | --- |
| චිකන් බිරියානි (Chicken Biryani) | 1000 | 1500 |
| ඉස්සෝ බිරියානි (Prawns Biryani) | 1200 | 1700 |
| දැල්ලෝ බිරියානි (Cuttlefish Biryani) | 1200 | 1700 |
| මික්ස් බිරියානි (Mixed Biryani) | 1500 | 2000 |
| සීෆුඩ් බිරියානි (Seafood Biryani) | 1400 | 1900 |

---

### චොප්සි රයිස් (Chopsuey Rice)

| ආහාරය (Item) | M (Rs.) | L (Rs.) |
| --- | --- | --- |
| වෙජිටබල් චොප්සි රයිස් (Vegetable Chopsuey Rice) | 900 | 1300 |
| බිත්තර චොප්සි රයිස් (Egg Chopsuey Rice) | 1100 | 1500 |
| චිකන් චොප්සි රයිස් (Chicken Chopsuey Rice) | 1250 | 1750 |
| මාළු චොප්සි රයිස් (Fish Chopsuey Rice) | 1250 | 1750 |
| දැල්ලෝ චොප්සි රයිස් (Cuttlefish Chopsuey Rice) | 1350 | 1850 |
| සී ෆුඩ් චොප්සි රයිස් (Seafood Chopsuey Rice) | 1550 | 2050 |
| ඉස්සෝ චොප්සි රයිස් (Prawns Chopsuey Rice) | 1350 | 1850 |
| සොසේජස් චොප්සි රයිස් (Sausages Chopsuey Rice) | 1250 | 1750 |
| මික්ස් චොප්සි රයිස් (Mixed Chopsuey Rice) | 1500 | 2200 |

---

### නූඩ්ල්ස් වර්ග (Noodles Varieties)

| ආහාරය (Item) | M (Rs.) | L (Rs.) |
| --- | --- | --- |
| වෙජිටබල් නූඩ්ල්ස් (Vegetable Noodles) | 500 | 700 |
| බිත්තර නූඩ්ල්ස් (Egg Noodles) | 550 | 900 |
| චිකන් නූඩ්ල්ස් (Chicken Noodles) | 600 | 1000 |
| මාළු නූඩ්ල්ස් (Fish Noodles) | 600 | 1000 |
| දැල්ලෝ නූඩ්ල්ස් (Cuttlefish Noodles) | 800 | 1150 |
| සී ෆුඩ් නූඩ්ල්ස් (Seafood Noodles) | 950 | 1300 |
| ඉස්සෝ නූඩ්ල්ස් (Prawns Noodles) | 850 | 1200 |
| සොසේජස් නූඩ්ල්ස් (Sausages Noodles) | 800 | 1100 |
| මික්ස් නූඩ්ල්ස් (Mixed Noodles) | 1100 | 1500 |

---

### නාසිගුරාන් වර්ග (Nasigoreng Varieties)

| ආහාරය (Item) | M (Rs.) | L (Rs.) |
| --- | --- | --- |
| වෙජිටබල් නාසිගුරාන් (Vegetable Nasigoreng) | 900 | 1300 |
| බිත්තර නාසිගුරාන් (Egg Nasigoreng) | 1000 | 1400 |
| චිකන් නාසිගුරාන් (Chicken Nasigoreng) | 1200 | 1600 |
| මාළු නාසිගුරාන් (Fish Nasigoreng) | 1200 | 1600 |
| දැල්ලෝ නාසිගුරාන් (Cuttlefish Nasigoreng) | 1300 | 1700 |
| සී ෆුඩ් නාසිගුරාන් (Seafood Nasigoreng) | 1400 | 1800 |
| ඉස්සෝ නාසිගුරාන් (Prawns Nasigoreng) | 1300 | 1700 |
| සොසේජස් නාසිගුරාන් (Sausages Nasigoreng) | 1200 | 1600 |
| මික්ස් නාසිගුරාන් (Mixed Nasigoreng) | 1500 | 2000 |

---

### මොන්ගෝලියන් රයිස් වර්ග (Mongolian Rice Varieties)

| ආහාරය (Item) | M (Rs.) | L (Rs.) |
| --- | --- | --- |
| වෙජිටබල් මොන්ගෝලියන් රයිස් (Vegetable Mongolian Rice) | 1000 | 1400 |
| බිත්තර මොන්ගෝලියන් රයිස් (Egg Mongolian Rice) | 1100 | 1500 |
| චිකන් මොන්ගෝලියන් රයිස් (Chicken Mongolian Rice) | 1300 | 1700 |
| මාළු මොන්ගෝලියන් රයිස් (Fish Mongolian Rice) | 1300 | 1700 |
| දැල්ලෝ මොන්ගෝලියන් රයිස් (Cuttlefish Mongolian Rice) | 1400 | 1800 |
| සී ෆුඩ් මොන්ගෝලියන් රයිස් (Seafood Mongolian Rice) | 1500 | 1900 |
| ඉස්සෝ මොන්ගෝලියන් රයිස් (Prawns Mongolian Rice) | 1400 | 1800 |
| සොසේජස් මොන්ගෝලියන් රයිස් (Sausages Mongolian Rice) | 1300 | 1700 |
| මික්ස් මොන්ගෝලියන් රයිස් (Mixed Mongolian Rice) | 1600 | 2100 |

---

### කොත්තු වර්ග (Kottu Varieties)

| ආහාරය (Item) | M (Rs.) | L (Rs.) |
| --- | --- | --- |
| වෙජිටබල් කොත්තු (Vegetable Kottu) | 500 | 700 |
| බිත්තර කොත්තු (Egg Kottu) | 550 | 900 |
| චිකන් කොත්තු (Chicken Kottu) | 600 | 1000 |
| මාළු කොත්තු (Fish Kottu) | 600 | 1000 |
| ඉස්සෝ කොත්තු (Prawns Kottu) | 850 | 1200 |
| දැල්ලෝ කොත්තු (Cuttlefish Kottu) | 850 | 1200 |
| මික්ස් කොත්තු (Mixed Kottu) | 1000 | 1400 |
| සී ෆුඩ් කොත්තු (Seafood Kottu) | 950 | 1300 |
| සොසේජස් කොත්තු (Sausages Kottu) | 600 | 1000 |
| පැණි මිරිස් කොත්තු (Pani Miris Kottu) | 650 | 1100 |
| පැස්ටා කොත්තු (Pasta Kottu) | 800 | 1300 |
| නූඩ්ල්ස් කොත්තු (Noodles Kottu) | 600 | 1000 |
| ඉඳි ආප්ප කොත්තු (String Hopper Kottu) | 600 | 1000 |
| රයිස් කොත්තු (Rice Kottu) | 700 | 1100 |
| චීස් කොත්තු (Cheese Kottu) | 1200 | 1600 |
| පැස්ටා චීස් කොත්තු (Pasta Cheese Kottu) | 1300 | 1700 |
| ඩොල්පින් කොත්තු (Dolphin Kottu) | 800 | 1300 |

---

### ඩෙවල් වර්ග (Devilled Varieties)

| ආහාරය (Item) | Price (Rs.) |
| --- | --- |
| චිකන් ඩෙවල් (Chicken Devilled) | 1300 |
| චිකන් සම්බෝල (Chicken Sambol) | 1000 |
| ඉස්සෝ ඩෙවල් (Prawns Devilled) | 1500 |
| දැල්ලෝ ඩෙවල් (Cuttlefish Devilled) | 1500 |
| ෆ්‍රයිඩ් චිකන් (Fried Chicken) | 1300 |
| ඉස්සෝ හොට් බටර් (Hot Butter Prawns) | 1600 |
| චිකන් හොට් බටර් (Hot Butter Chicken) | 1400 |
| සොසේජස් ඩෙවල් (Sausages Devilled) | 1000 |
| චිකන් legs (Chicken Legs) | 250 |
| මික්ස් ඩෙවල් (Mixed Devilled) | 2000 |

| ආහාරය (Item) | M (Rs.) | L (Rs.) |
| --- | --- | --- |
| වෙජිටබල් චොප්සි (Vegetable Chopsuey) | 800 | 1200 |
| මෂ්රූම් හොට් බටර් (Hot Butter Mushroom) | 800 | 1200 |

---

### සුප් වර්ග (Soup Varieties)

| ආහාරය (Item) | Price (Rs.) |
| --- | --- |
| වෙජිටබල් සුප් (Vegetable Soup) | 300 |
| බිත්තර සුප් (Egg Soup) | 400 |
| චිකන් සුප් (Chicken Soup) | 500 |
| මික්ස් සුප් (Mixed Soup) | 700 |
| සී ෆුඩ් සුප් (Seafood Soup) | 600 |

---

### ෂෝටීස් වර්ග (Short Eats Varieties)

| ආහාරය (Item) | Price (Rs.) |
| --- | --- |
| පරාටා (Paratha) | 70 |
| එළවළු රොටී (Vegetable Roti) | 80 |
| චිකන් රොටී (Chicken Roti) | 120 |
| බිත්තර රොටී (Egg Roti) | 130 |
| බිත්තර රෝල්ස් (Egg Rolls) | 100 |
| වඩේ (Wade) | 20 |
| උළුඳු වඩේ (Ulundu Wade) | 60 |
| කට්ලට් (Cutlet) | 50 |
| ප්ලේන්ටි (Plain Tea) | 50 |
| තේ ටී (Milk Tea) | 100 |

---

### බේකරි කෑම (Bakery Items)

| ආහාරය (Item) | Price (Rs.) |
| --- | --- |
| පාන් 225 g (Bread 225 g) | 130 |
| මාළු පාන් (Fish Bun) | 70 |
| බිත්තර බන් (Egg Bun) | 70 |
| ඔම්ලට් බන් (Omelette Bun) | 150 |
| ටී බනිස් (Tea Bun) | 60 |
| කිඹුලා බනිස් (Kimbula Bun) | 70 |
| ස්පන්චි (Sponge Cake) | 70 |
| කේක් කෑලි (Cake Piece) | 60 |
| ගල් බනිස් (Gal Bun) | 60 |
| සොසේජස් බන් (Sausage Bun) | 100 |
| සැමන් බන් (Salmon Bun) | 80 |
| චිකන් බන් (Chicken Bun) | 150 |
| සීනි සම්බෝල් බන් (Seeni Sambol Bun) | 80 |
| ජෑම් බන් (Jam Bun) | 70 |
| අඩ (Ada) | 70 |

---

### Rasara Special Set Menu

* **M:** Rs. 650/-
* **L:** Rs. 900/-
MENU;

        app(MenuTextParserService::class)->importIntoShop($shop, $menuText);
    }
}
