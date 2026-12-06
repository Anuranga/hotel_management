<?php

namespace App\Services;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Shop;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MenuTextParserService
{
    /**
     * Parse Markdown tables, bullet size lists, or plain "Item - Price" menu text into structured items.
     *
     * @return list<array{category: string, name: string, price: float, station: string}>
     */
    public function parse(string $rawText): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $rawText) ?: [];
        $currentCategory = 'Main Menu';
        $tableSizeColumns = [];
        $items = [];
        $seen = [];

        foreach ($lines as $rawLine) {
            $line = trim($rawLine);

            if ($line === '' || preg_match('/^[-*_]{3,}$/', $line)) {
                $tableSizeColumns = [];

                continue;
            }

            // Skip notes / phone footer lines like "**සටහන:** ..."
            if (preg_match('/^\*\*(සටහන|note|phone|tel|දුරකථන)/iu', $line)) {
                continue;
            }

            // 1. Markdown Heading (# / ## / ### Category Name)
            if (preg_match('/^#{1,6}\s+(.+)$/u', $line, $headingMatch)) {
                $heading = $this->cleanText($headingMatch[1]);
                if ($heading !== '') {
                    $currentCategory = Str::limit($heading, 90, '');
                }
                $tableSizeColumns = [];

                continue;
            }

            // 2. Markdown Table Row (| col1 | col2 | ... |)
            if (str_starts_with($line, '|') && substr_count($line, '|') >= 2) {
                $cells = array_values(array_map(
                    fn (string $cell): string => trim($cell),
                    explode('|', trim($line, '|'))
                ));

                if (count($cells) < 2) {
                    continue;
                }

                // Skip separator rows like | --- | --- |
                if ($this->isMarkdownSeparatorRow($cells)) {
                    continue;
                }

                // Detect table header row (e.g. | ආහාරය (Item) | M (Rs.) | L (Rs.) |)
                if ($this->isTableHeaderRow($cells)) {
                    $tableSizeColumns = [];
                    for ($i = 1; $i < count($cells); $i++) {
                        $tableSizeColumns[$i] = $this->extractSizeLabel($cells[$i]);
                    }

                    continue;
                }

                $itemName = $this->cleanText($cells[0]);
                if ($itemName === '') {
                    continue;
                }

                $priceColumnsCount = count($cells) - 1;
                for ($i = 1; $i < count($cells); $i++) {
                    $price = $this->parsePrice($cells[$i]);
                    if ($price === null) {
                        continue;
                    }

                    $sizeLabel = $tableSizeColumns[$i] ?? ($priceColumnsCount > 1 ? 'Option '.$i : '');
                    $fullName = $sizeLabel !== '' ? "{$itemName} ({$sizeLabel})" : $itemName;
                    $this->pushUniqueItem($items, $seen, $currentCategory, $fullName, $price);
                }

                continue;
            }

            // Reset table headers when leaving a table block
            $tableSizeColumns = [];

            // 3. Bullet Size / Portion Line under current heading (e.g. * **M:** Rs. 650/- or * **M**: Rs. 650/-)
            if (preg_match('/^[\*\-\•]\s*\*{0,2}([^:*\-–—]+?)\s*\*{0,2}\s*[:\-–—]\s*\*{0,2}\s*(.+)$/u', $line, $bulletMatch)) {
                $label = $this->cleanText($bulletMatch[1]);
                $price = $this->parsePrice($bulletMatch[2]);

                if ($label !== '' && $price !== null) {
                    $fullName = mb_strlen($label) <= 12
                        ? "{$currentCategory} ({$label})"
                        : $label;
                    $this->pushUniqueItem($items, $seen, $currentCategory, $fullName, $price);
                }

                continue;
            }

            // 4. Plain text line: "Item Name - 1200" / "Item Name : Rs. 1,200/=" / "Item Name, 1200" / "Item Name   1200"
            if (preg_match('/^(.+?)(?:\s*[-–—:,]\s*|\s{2,}|\t)(?:Rs\.?|LKR)?\s*([\d,]+(?:\.\d{1,2})?)\s*(?:\/=|\/-)?$/iu', $line, $plainMatch)) {
                $itemName = $this->cleanText($plainMatch[1]);
                $price = $this->parsePrice($plainMatch[2]);

                if ($itemName !== '' && $price !== null) {
                    $this->pushUniqueItem($items, $seen, $currentCategory, $itemName, $price);
                }
            }
        }

        return $items;
    }

    /**
     * Parse and import menu items into a Shop, automatically creating missing categories.
     *
     * @return array{categories_created: int, items_created: int, items_updated: int, total_parsed: int}
     */
    public function importIntoShop(Shop $shop, string $rawText): array
    {
        $parsedItems = $this->parse($rawText);

        if ($parsedItems === []) {
            return [
                'categories_created' => 0,
                'items_created' => 0,
                'items_updated' => 0,
                'total_parsed' => 0,
            ];
        }

        return DB::transaction(function () use ($shop, $parsedItems): array {
            $categoriesCreated = 0;
            $itemsCreated = 0;
            $itemsUpdated = 0;

            /** @var array<string, Category> $categoryCache */
            $categoryCache = [];
            $nextDisplayOrder = ((int) Category::where('shop_id', $shop->id)->max('display_order')) + 1;

            foreach ($parsedItems as $entry) {
                $catKey = mb_strtolower($entry['category']);

                if (! isset($categoryCache[$catKey])) {
                    $existingCat = Category::query()
                        ->where('shop_id', $shop->id)
                        ->where('name', $entry['category'])
                        ->first();

                    if ($existingCat !== null) {
                        $categoryCache[$catKey] = $existingCat;
                    } else {
                        $baseSlug = Str::slug($entry['category']);
                        if ($baseSlug === '') {
                            $baseSlug = 'category-'.substr(md5($entry['category']), 0, 8);
                        }
                        $slug = "{$baseSlug}-s{$shop->id}";
                        $suffix = 2;
                        while (Category::where('slug', $slug)->exists()) {
                            $slug = "{$baseSlug}-s{$shop->id}-{$suffix}";
                            $suffix++;
                        }

                        $categoryCache[$catKey] = Category::create([
                            'shop_id' => $shop->id,
                            'name' => $entry['category'],
                            'slug' => $slug,
                            'station' => $entry['station'],
                            'display_order' => $nextDisplayOrder++,
                            'is_active' => true,
                        ]);
                        $categoriesCreated++;
                    }
                }

                $category = $categoryCache[$catKey];

                $existingItem = MenuItem::query()
                    ->where('shop_id', $shop->id)
                    ->where('category_id', $category->id)
                    ->where('name', $entry['name'])
                    ->first();

                if ($existingItem !== null) {
                    $existingItem->update([
                        'price' => $entry['price'],
                        'is_available' => true,
                    ]);
                    $itemsUpdated++;
                } else {
                    MenuItem::create([
                        'shop_id' => $shop->id,
                        'category_id' => $category->id,
                        'name' => $entry['name'],
                        'description' => null,
                        'price' => $entry['price'],
                        'discount_percentage' => 0.00,
                        'cost_price' => round($entry['price'] * 0.45, 2),
                        'is_available' => true,
                        'is_vat_exempt' => true,
                        'current_stock' => -1,
                    ]);
                    $itemsCreated++;
                }
            }

            return [
                'categories_created' => $categoriesCreated,
                'items_created' => $itemsCreated,
                'items_updated' => $itemsUpdated,
                'total_parsed' => count($parsedItems),
            ];
        });
    }

    /**
     * @param  list<array{category: string, name: string, price: float, station: string}>  $items
     * @param  array<string, bool>  $seen
     */
    private function pushUniqueItem(array &$items, array &$seen, string $category, string $name, float $price): void
    {
        $cleanName = Str::limit($name, 140, '');
        $key = mb_strtolower($category.'|'.$cleanName);
        if (isset($seen[$key])) {
            return;
        }

        $seen[$key] = true;
        $items[] = [
            'category' => $category,
            'name' => $cleanName,
            'price' => round($price, 2),
            'station' => $this->inferStation($category, $cleanName),
        ];
    }

    /**
     * @param  list<string>  $cells
     */
    private function isMarkdownSeparatorRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== '' && ! preg_match('/^:?-{2,}:?$/', $cell)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<string>  $cells
     */
    private function isTableHeaderRow(array $cells): bool
    {
        // If none of the price columns (1..N) contain a standalone numeric price, it's a header row
        for ($i = 1; $i < count($cells); $i++) {
            if ($this->parsePrice($cells[$i]) !== null) {
                return false;
            }
        }

        return true;
    }

    private function extractSizeLabel(string $headerCell): string
    {
        $clean = preg_replace('/\((?:rs\.?|lkr|price)\)/iu', '', $headerCell) ?? $headerCell;
        $clean = preg_replace('/\b(?:rs\.?|lkr|price)\b/iu', '', $clean) ?? $clean;
        $clean = $this->cleanText($clean);

        return $clean;
    }

    private function parsePrice(string $raw): ?float
    {
        $clean = str_replace([',', 'Rs.', 'Rs', 'LKR', 'lkr', '/-', '/=', 'රු.', 'රු'], '', $raw);
        $clean = trim($clean);

        if ($clean === '' || ! preg_match('/^\d+(?:\.\d{1,2})?$/', $clean)) {
            return null;
        }

        $value = (float) $clean;

        return $value > 0 ? $value : null;
    }

    private function cleanText(string $value): string
    {
        $value = strip_tags($value);
        $value = preg_replace('/[\*_`]+/', '', $value) ?? $value;

        return trim(preg_replace('/\s+/', ' ', $value) ?? $value);
    }

    private function inferStation(string $category, string $itemName): string
    {
        $haystack = mb_strtolower($category.' '.$itemName);
        foreach (['beverage', 'drink', 'juice', 'tea', 'coffee', 'milkshake', 'lassi', 'faluda', 'ප්ලේන්ටි', 'තේ'] as $kw) {
            if (str_contains($haystack, $kw)) {
                return 'bar';
            }
        }

        return 'kitchen';
    }
}
