<?php

namespace Database\Seeders;

use App\Enums\SoftDeleteStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use RuntimeException;

class ProductSeeder extends Seeder
{
    /**
     * SKU prefix for each category, e.g. DRK-0001.
     */
    private const SKU_PREFIXES = [
        'Drinks' => 'DRK',
        'Coffee & Tea' => 'CFT',
        'Snacks' => 'SNK',
        'Instant Food' => 'INS',
        'Fresh Food' => 'FRS',
        'Frozen Food' => 'FRZ',
        'Dairy Products' => 'DAI',
        'Bakery' => 'BAK',
        'Cooking Ingredients' => 'COK',
        'Spices & Seasonings' => 'SPC',
        'Canned Food' => 'CAN',
        'Personal Care' => 'PRC',
        'Hair Care' => 'HAR',
        'Skin Care' => 'SKN',
        'Oral Care' => 'ORL',
        'Health & Wellness' => 'HLT',
        'Household Products' => 'HHD',
        'Cleaning Supplies' => 'CLN',
        'Kitchen Supplies' => 'KIT',
        'Laundry' => 'LDY',
        'Paper Products' => 'PAP',
        'Baby Products' => 'BBY',
        'Baby Food & Milk' => 'BBF',
        'Stationery' => 'STA',
        'Electronics & Accessories' => 'ELE',
        'Pet Supplies' => 'PET',
        'Miscellaneous' => 'MSC',
    ];

    /**
     * GS1 prefix used for generated barcodes.
     */
    private const BARCODE_PREFIX = '884';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categoryIdsByName = Category::query()->pluck('id', 'name');
        $unitIdsByAbbreviation = Unit::query()->pluck('id', 'abbreviation');

        $barcodeSequence = 0;

        foreach ($this->catalog() as $categoryName => $products) {
            $categoryId = $categoryIdsByName->get($categoryName);

            if ($categoryId === null) {
                throw new RuntimeException("Category [{$categoryName}] not found. Run CategorySeeder first.");
            }

            $skuPrefix = self::SKU_PREFIXES[$categoryName];

            foreach ($products as $position => $product) {
                $unitId = $unitIdsByAbbreviation->get($product['unit']);

                if ($unitId === null) {
                    throw new RuntimeException("Unit [{$product['unit']}] not found. Run UnitSeeder first.");
                }

                $barcodeSequence++;

                Product::updateOrCreate(
                    ['sku' => sprintf('%s-%04d', $skuPrefix, $position + 1)],
                    [
                        'category_id' => $categoryId,
                        'unit_id' => $unitId,
                        'name' => $product['name'],
                        'barcode' => $this->generateEan13($barcodeSequence),
                        'cost' => $product['cost'],
                        'price' => $product['price'],
                        'stock' => $product['stock'],
                        'min_stock' => $product['min_stock'],
                        'image' => null,
                        'status' => SoftDeleteStatus::Active->value,
                    ]
                );
            }
        }
    }

    /**
     * Product catalog grouped by category name.
     *
     * @return array<string, list<array{name: string, unit: string, cost: float, price: float, stock: float, min_stock: float}>>
     */
    private function catalog(): array
    {
        return [
            'Drinks' => [
                $this->product('Coca-Cola 330ml Can', 'pc', 0.45, 0.75, 120, 24),
                $this->product('Pepsi 330ml Can', 'pc', 0.45, 0.75, 96, 24),
                $this->product('Sprite 330ml Can', 'pc', 0.45, 0.75, 72, 24),
                $this->product('Mineral Water 500ml', 'btl', 0.15, 0.30, 200, 48),
                $this->product('Mineral Water 1.5L', 'btl', 0.30, 0.50, 150, 36),
                $this->product('Red Bull Energy Drink 250ml', 'pc', 0.60, 1.00, 60, 12),
                $this->product('Orange Juice 1L', 'pc', 1.10, 1.75, 30, 10),
                $this->product('Green Tea Bottle 500ml', 'pc', 0.55, 0.90, 5, 12),
            ],

            'Coffee & Tea' => [
                $this->product('Nescafé 3-in-1 Stick', 'pc', 0.08, 0.15, 400, 100),
                $this->product('Nescafé Classic Jar 200g', 'pc', 4.20, 5.90, 24, 6),
                $this->product('Lipton Yellow Label Tea 25 Bags', 'pk', 1.10, 1.75, 40, 10),
                $this->product('Green Tea Bags 20 Pack', 'pk', 0.95, 1.50, 35, 10),
                $this->product('Ground Coffee 250g', 'pk', 2.80, 4.25, 18, 6),
            ],

            'Snacks' => [
                $this->product("Lay's Classic Chips 52g", 'pk', 0.55, 0.90, 80, 20),
                $this->product('Pringles Original 107g', 'pc', 1.60, 2.40, 36, 12),
                $this->product('Oreo Biscuit Pack', 'pk', 0.45, 0.75, 90, 20),
                $this->product('Pocky Chocolate 47g', 'pk', 0.70, 1.15, 48, 12),
                $this->product('Roasted Peanuts 100g', 'pk', 0.40, 0.70, 60, 15),
                $this->product('Dried Mango 100g', 'pk', 1.00, 1.60, 0, 10),
            ],

            'Instant Food' => [
                $this->product('Mama Instant Noodles Pork', 'pk', 0.18, 0.30, 300, 60),
                $this->product('Mama Instant Noodles Tom Yum', 'pk', 0.18, 0.30, 280, 60),
                $this->product('Yum Yum Instant Noodles Chicken', 'pk', 0.20, 0.35, 240, 60),
                $this->product('Instant Cup Noodles', 'pc', 0.45, 0.75, 96, 24),
                $this->product('Instant Rice Porridge', 'pk', 0.35, 0.60, 50, 12),
            ],

            'Fresh Food' => [
                $this->product('Banana', 'kg', 0.60, 1.00, 25.5, 8),
                $this->product('Tomato', 'kg', 0.80, 1.40, 18.25, 6),
                $this->product('Cucumber', 'kg', 0.70, 1.20, 14.75, 5),
                $this->product('Fresh Eggs (Tray of 30)', 'pk', 3.20, 4.30, 20, 5),
                $this->product('Pork Belly', 'kg', 4.50, 6.25, 12.5, 4),
                $this->product('Chicken Breast', 'kg', 3.60, 5.00, 3.5, 5),
            ],

            'Frozen Food' => [
                $this->product('Chicken Nuggets 500g', 'pk', 2.60, 3.80, 24, 6),
                $this->product('Frozen Fish Balls 400g', 'pk', 1.80, 2.75, 30, 8),
                $this->product('Frozen Shrimp 500g', 'pk', 5.50, 7.50, 15, 5),
                $this->product('Frozen Mixed Vegetables 500g', 'pk', 1.40, 2.20, 20, 6),
            ],

            'Dairy Products' => [
                $this->product('Dutch Lady Fresh Milk 1L', 'pc', 1.30, 1.90, 40, 12),
                $this->product('Vinamilk Sweetened Condensed Milk', 'pc', 0.80, 1.25, 60, 15),
                $this->product('Plain Yogurt 100g', 'pc', 0.30, 0.55, 70, 20),
                $this->product('Cheddar Cheese Slices 200g', 'pk', 2.20, 3.30, 16, 5),
                $this->product('Salted Butter 200g', 'pc', 2.10, 3.10, 14, 5),
            ],

            'Bakery' => [
                $this->product('Sliced White Bread', 'pk', 0.85, 1.40, 30, 10),
                $this->product('Butter Croissant', 'pc', 0.60, 1.10, 24, 8),
                $this->product('Chocolate Cake Slice', 'pc', 1.00, 1.75, 12, 4),
                $this->product('Sweet Bun', 'pc', 0.25, 0.50, 40, 12),
            ],

            'Cooking Ingredients' => [
                $this->product('Jasmine Rice', 'kg', 0.85, 1.20, 250, 50),
                $this->product('Cooking Oil 1L', 'btl', 1.60, 2.30, 48, 12),
                $this->product('Fish Sauce 750ml', 'btl', 1.00, 1.60, 36, 10),
                $this->product('Soy Sauce 500ml', 'btl', 0.80, 1.30, 40, 10),
                $this->product('White Sugar', 'kg', 0.85, 1.25, 80.5, 20),
                $this->product('Table Salt 500g', 'pk', 0.15, 0.30, 90, 20),
                $this->product('Wheat Flour 1kg', 'pk', 0.75, 1.15, 45, 12),
            ],

            'Spices & Seasonings' => [
                $this->product('Ajinomoto Seasoning Powder 400g', 'pk', 1.50, 2.25, 40, 10),
                $this->product('Knorr Chicken Stock Cubes', 'box', 0.90, 1.40, 50, 12),
                $this->product('Black Pepper Powder 50g', 'pk', 0.60, 1.00, 35, 10),
                $this->product('Chili Powder 100g', 'pk', 0.50, 0.85, 28, 8),
            ],

            'Canned Food' => [
                $this->product('Canned Sardines in Tomato Sauce', 'pc', 0.75, 1.20, 72, 18),
                $this->product('Canned Tuna in Oil 185g', 'pc', 1.10, 1.70, 48, 12),
                $this->product('Canned Corn 340g', 'pc', 0.70, 1.15, 36, 10),
                $this->product('Canned Pineapple Slices 565g', 'pc', 1.00, 1.60, 24, 8),
            ],

            'Personal Care' => [
                $this->product('Dove Body Wash 500ml', 'btl', 3.20, 4.60, 20, 6),
                $this->product('Lux Soap Bar 85g', 'pc', 0.35, 0.60, 100, 24),
                $this->product('Rexona Deodorant Roll-On 50ml', 'pc', 1.60, 2.40, 24, 6),
                $this->product('Razor 3-Blade', 'pc', 0.90, 1.50, 30, 8),
            ],

            'Hair Care' => [
                $this->product('Sunsilk Shampoo 340ml', 'btl', 2.40, 3.50, 28, 8),
                $this->product('Clear Anti-Dandruff Shampoo 330ml', 'btl', 3.10, 4.40, 22, 6),
                $this->product('Pantene Conditioner 300ml', 'btl', 2.80, 4.00, 18, 6),
                $this->product('Hair Oil 100ml', 'btl', 1.20, 1.90, 25, 8),
            ],

            'Skin Care' => [
                $this->product('Facial Cleanser 100ml', 'pc', 2.50, 3.75, 20, 6),
                $this->product('Moisturizing Lotion 200ml', 'btl', 2.20, 3.30, 24, 6),
                $this->product('Sunscreen SPF50 50ml', 'pc', 4.00, 5.90, 15, 5),
                $this->product('Lip Balm', 'pc', 0.80, 1.40, 40, 10),
            ],

            'Oral Care' => [
                $this->product('Colgate Toothpaste 150g', 'pc', 1.40, 2.10, 48, 12),
                $this->product('Toothbrush Soft', 'pc', 0.45, 0.80, 60, 15),
                $this->product('Mouthwash 250ml', 'btl', 1.80, 2.70, 20, 6),
                $this->product('Dental Floss 50m', 'pc', 0.90, 1.50, 25, 8),
            ],

            'Health & Wellness' => [
                $this->product('Vitamin C Tablets 100 Count', 'btl', 2.50, 3.90, 18, 5),
                $this->product('Adhesive Bandages 20 Pack', 'box', 0.70, 1.20, 40, 10),
                $this->product('Hand Sanitizer 250ml', 'btl', 1.20, 1.90, 30, 8),
                $this->product('Face Masks 50 Pack', 'box', 1.60, 2.50, 25, 8),
            ],

            'Household Products' => [
                $this->product('Plastic Storage Box 10L', 'pc', 2.20, 3.40, 15, 5),
                $this->product('Light Bulb LED 9W', 'pc', 0.90, 1.50, 40, 10),
                $this->product('Broom', 'pc', 1.30, 2.10, 12, 4),
                $this->product('Mosquito Coil 10 Pack', 'box', 0.55, 0.95, 60, 15),
            ],

            'Cleaning Supplies' => [
                $this->product('Sunlight Dishwashing Liquid 750ml', 'btl', 1.50, 2.30, 36, 10),
                $this->product('Floor Cleaner 1L', 'btl', 1.70, 2.60, 24, 8),
                $this->product('Toilet Cleaner 500ml', 'btl', 1.20, 1.90, 28, 8),
                $this->product('Sponge Scrubber 3 Pack', 'pk', 0.50, 0.90, 50, 12),
            ],

            'Kitchen Supplies' => [
                $this->product('Non-Stick Frying Pan 26cm', 'pc', 6.00, 9.00, 8, 3),
                $this->product('Kitchen Knife 8 inch', 'pc', 2.50, 4.00, 14, 4),
                $this->product('Food Container Set 5 Pieces', 'box', 3.20, 4.90, 12, 4),
                $this->product('Aluminum Foil Roll 10m', 'pc', 1.00, 1.60, 30, 8),
            ],

            'Laundry' => [
                $this->product('Omo Laundry Powder 1kg', 'pk', 2.30, 3.40, 30, 8),
                $this->product('Comfort Fabric Softener 800ml', 'btl', 2.10, 3.10, 24, 6),
                $this->product('Liquid Laundry Detergent 1.8L', 'btl', 4.00, 5.80, 16, 5),
                $this->product('Clothes Pegs 20 Pack', 'pk', 0.60, 1.00, 35, 10),
            ],

            'Paper Products' => [
                $this->product('Toilet Paper 10 Rolls', 'pk', 2.30, 3.40, 40, 10),
                $this->product('Facial Tissue Box', 'box', 0.55, 0.95, 70, 18),
                $this->product('Kitchen Paper Towels 2 Rolls', 'pk', 1.10, 1.75, 30, 8),
                $this->product('Paper Napkins 100 Count', 'pk', 0.40, 0.70, 45, 12),
            ],

            'Baby Products' => [
                $this->product('Pampers Diapers Size M 40 Count', 'pk', 7.50, 10.50, 18, 6),
                $this->product('Baby Wipes 80 Count', 'pk', 1.20, 1.90, 40, 10),
                $this->product('Baby Shampoo 200ml', 'btl', 2.00, 3.00, 20, 6),
                $this->product('Baby Feeding Bottle 240ml', 'pc', 2.60, 4.00, 14, 4),
            ],

            'Baby Food & Milk' => [
                $this->product('Infant Formula Stage 1 400g', 'pc', 9.00, 12.50, 20, 6),
                $this->product('Infant Formula Stage 2 800g', 'pc', 15.50, 21.00, 12, 4),
                $this->product('Baby Rice Cereal 250g', 'pc', 2.60, 3.80, 24, 6),
                $this->product('Baby Fruit Puree Pouch', 'pc', 0.90, 1.50, 36, 10),
            ],

            'Stationery' => [
                $this->product('Ballpoint Pen Blue', 'pc', 0.12, 0.25, 200, 50),
                $this->product('Notebook A5 80 Pages', 'pc', 0.45, 0.80, 80, 20),
                $this->product('A4 Copy Paper 500 Sheets', 'pk', 3.40, 4.80, 25, 8),
                $this->product('Correction Tape', 'pc', 0.35, 0.65, 50, 12),
                $this->product('Permanent Marker Black', 'pc', 0.30, 0.55, 60, 15),
            ],

            'Electronics & Accessories' => [
                $this->product('AA Batteries 4 Pack', 'pk', 1.10, 1.80, 40, 10),
                $this->product('USB-C Charging Cable 1m', 'pc', 1.40, 2.50, 30, 8),
                $this->product('Phone Charger 20W', 'pc', 4.50, 7.00, 15, 5),
                $this->product('Earphones with Microphone', 'pc', 1.80, 3.20, 20, 6),
            ],

            'Pet Supplies' => [
                $this->product('Whiskas Cat Food 1kg', 'pk', 3.40, 4.90, 15, 5),
                $this->product('Pedigree Dog Food 1.5kg', 'pk', 4.60, 6.50, 12, 4),
                $this->product('Pet Shampoo 250ml', 'btl', 2.20, 3.40, 10, 3),
                $this->product('Cat Litter 5kg', 'pk', 3.00, 4.50, 14, 4),
            ],

            'Miscellaneous' => [
                $this->product('Plastic Shopping Bag', 'pc', 0.02, 0.05, 1000, 200),
                $this->product('Lighter', 'pc', 0.15, 0.30, 100, 25),
                $this->product('Umbrella Compact', 'pc', 2.00, 3.50, 12, 4),
                $this->product('Gift Wrapping Paper', 'pc', 0.30, 0.60, 40, 10),
            ],
        ];
    }

    /**
     * Build a single catalog row.
     *
     * @return array{name: string, unit: string, cost: float, price: float, stock: float, min_stock: float}
     */
    private function product(string $name, string $unit, float $cost, float $price, float $stock, float $minStock): array
    {
        return [
            'name' => $name,
            'unit' => $unit,
            'cost' => $cost,
            'price' => $price,
            'stock' => $stock,
            'min_stock' => $minStock,
        ];
    }

    /**
     * Generate a valid EAN-13 barcode (12 digits plus check digit) from a sequence number.
     */
    private function generateEan13(int $sequence): string
    {
        $body = self::BARCODE_PREFIX . str_pad((string) $sequence, 9, '0', STR_PAD_LEFT);

        $weightedSum = 0;

        foreach (str_split($body) as $index => $digit) {
            $weightedSum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        $checkDigit = (10 - ($weightedSum % 10)) % 10;

        return $body . $checkDigit;
    }
}
