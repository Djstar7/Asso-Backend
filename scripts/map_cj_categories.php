<?php

// Preview: php scripts/map_cj_categories.php ; apply: php scripts/map_cj_categories.php --apply
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Category;
use App\Models\Subcategory;
use App\Models\Supplier;
use App\Models\SupplierCategory;
use Illuminate\Support\Facades\DB;

$groups = [
    "Women's Clothing" => ['Fashion & Clothing', "Women's Clothing"],
    "Men's Clothing" => ['Fashion & Clothing', "Men's Clothing"],
    'Jewelry & Watches' => ['Fashion & Clothing', 'Jewelry & Watches'],
    'Pet Supplies' => ['Pet Supplies', null],
    'Automobiles & Motorcycles' => ['Automotive & Motorcycle', null],
    'Computer & Office' => ['Electronics', null],
    'Consumer Electronics' => ['Electronics', null],
    'Phones & Accessories' => ['Electronics', 'Electronic Accessories'],
    'Home Improvement' => ['Home & Garden', null],
    'Home, Garden & Furniture' => ['Home & Garden', null],
    'Health, Beauty & Hair' => ['Beauty & Health', null],
    'Sports & Outdoors' => ['Sports & Recreation', null],
    'Toys, Kids & Babies' => ['Toys & Kids', null],
    'Bags & Shoes' => ['Fashion & Clothing', 'Bags & Luggage'],
];
$overrides = [
    "Women's Clothing > Accessories" => ['Fashion & Clothing', 'Accessories'],
    "Women's Clothing > Couple&Parent-Child Clothing" => ['Fashion & Clothing', null],
    "Men's Clothing > Accessories" => ['Fashion & Clothing', 'Accessories'],
    "Men's Clothing > Hats & Caps" => ['Fashion & Clothing', 'Accessories'],
    "Bags & Shoes > Men's Shoes" => ['Fashion & Clothing', 'Shoes'],
    "Bags & Shoes > Women's Shoes" => ['Fashion & Clothing', 'Shoes'],
    'Automobiles & Motorcycles > Auto Replacement Parts' => ['Automotive & Motorcycle', 'Car Parts'],
    'Automobiles & Motorcycles > Car Electronics' => ['Automotive & Motorcycle', 'Car Electronics'],
    'Automobiles & Motorcycles > Exterior Accessories' => ['Automotive & Motorcycle', 'Car Accessories'],
    'Automobiles & Motorcycles > Interior Accessories' => ['Automotive & Motorcycle', 'Car Accessories'],
    'Automobiles & Motorcycles > Tools, Maintenance & Care' => ['Automotive & Motorcycle', 'Maintenance & Repair'],
    'Computer & Office > Laptop & Tablets' => ['Electronics', null],
    'Computer & Office > Office Electronics' => ['Office & Stationery', 'Office Equipment'],
    'Consumer Electronics > Accessories & Parts' => ['Electronics', 'Electronic Accessories'],
    'Consumer Electronics > Camera & Photo' => ['Electronics', 'Cameras & Photography'],
    'Consumer Electronics > Home Audio & Video' => ['Electronics', 'TVs & Audio'],
    'Consumer Electronics > Video Games' => ['Books & Media', 'Video Games'],
    'Phones & Accessories > Mobile Phones' => ['Electronics', 'Smartphones & Tablets'],
    'Home Improvement > Home Appliances' => ['Home Appliances', null],
    'Home Improvement > Indoor Lighting' => ['Home & Garden', 'Lighting'],
    'Home Improvement > Outdoor Lighting' => ['Home & Garden', 'Lighting'],
    'Home Improvement > LED Lighting' => ['Home & Garden', 'Lighting'],
    'Home Improvement > Tools' => ['Home & Garden', 'Tools & Hardware'],
    'Home, Garden & Furniture > Arts, Crafts & Sewing' => ['Arts & Crafts', null],
    'Home, Garden & Furniture > Musical Instruments' => ['Arts & Crafts', 'Musical Instruments'],
    'Home, Garden & Furniture > Kitchen, Dining & Bar' => ['Home & Garden', 'Kitchen & Dining'],
    'Home, Garden & Furniture > Home Textiles' => ['Home & Garden', null],
    'Health, Beauty & Hair > Makeup' => ['Beauty & Health', 'Makeup'],
    'Health, Beauty & Hair > Skin Care' => ['Beauty & Health', 'Skincare'],
    'Health, Beauty & Hair > Hair & Accessories' => ['Beauty & Health', 'Hair Care'],
    'Health, Beauty & Hair > Hair Weaves' => ['Beauty & Health', 'Hair Care'],
    'Health, Beauty & Hair > Wigs & Extensions' => ['Beauty & Health', 'Hair Care'],
    'Health, Beauty & Hair > Synthetic Hair' => ['Beauty & Health', 'Hair Care'],
    'Pet Supplies > Bird Supplies' => ['Pet Supplies', 'Birds'],
    'Pet Supplies > Fish & Aquatic Pets' => ['Pet Supplies', 'Fish & Aquariums'],
    'Sports & Outdoors > Cycling' => ['Sports & Recreation', 'Bikes & Cycling'],
    'Sports & Outdoors > Sneakers' => ['Fashion & Clothing', 'Shoes'],
    'Sports & Outdoors > Sportswear' => ['Fashion & Clothing', null],
    'Toys, Kids & Babies > Baby Clothing' => ['Baby & Childcare', 'Baby Clothing'],
    'Toys, Kids & Babies > Baby & Mother' => ['Baby & Childcare', null],
    'Toys, Kids & Babies > Boys Clothing' => ['Fashion & Clothing', "Kids' Clothing"],
    'Toys, Kids & Babies > Girls Clothing' => ['Fashion & Clothing', "Kids' Clothing"],
    'Toys, Kids & Babies > Shoes & Bags' => ['Fashion & Clothing', null],
];
$leaves = [
    'Consumer Electronics > Smart Electronics > Smart Watches' => ['Electronics', 'Smart Watches'],
    'Consumer Electronics > Portable Audio & Video > Earphones & Headphones' => ['Electronics', 'Headphones & Earbuds'],
    'Computer & Office > Office Electronics > Printers' => ['Office & Stationery', 'Printers & Scanners'],
    'Computer & Office > Office Electronics > Scanners' => ['Office & Stationery', 'Printers & Scanners'],
    'Computer & Office > Office Electronics > Office & School Supplies' => ['Office & Stationery', null],
    'Computer & Office > Office Electronics > Computer Tablet Accessories' => ['Electronics', 'Electronic Accessories'],
    'Home, Garden & Furniture > Home Storage > Adult Wellness' => ['Beauty & Health', 'Personal Care'],
    'Home, Garden & Furniture > Home Storage > First Aid Supplies' => ['Beauty & Health', 'Medical Equipment'],
    'Home, Garden & Furniture > Home Storage > Furniture' => ['Home & Garden', 'Furniture'],
    'Home, Garden & Furniture > Home Storage > Stationeries' => ['Office & Stationery', 'Stationery'],
    'Sports & Outdoors > Other Sports Equipment > Musical Instruments' => ['Arts & Crafts', 'Musical Instruments'],
    'Sports & Outdoors > Other Sports Equipment > Camping & Hiking' => ['Sports & Recreation', 'Camping & Hiking'],
    'Sports & Outdoors > Other Sports Equipment > Fitness & Bodybuilding' => ['Sports & Recreation', 'Fitness & Gym'],
    'Toys, Kids & Babies > Toys & Hobbies > Action & Toy Figures' => ['Toys & Kids', 'Dolls & Action Figures'],
    'Pet Supplies > Pet Furnitures > Cat Scratching Posts' => ['Pet Supplies', 'Cats'],
    'Pet Supplies > Pet Furnitures > Cat Trees & Condos' => ['Pet Supplies', 'Cats'],
    'Health, Beauty & Hair > Skin Care > Razor' => ['Beauty & Health', 'Personal Care'],
    'Home Improvement > Tools > Garden Tools' => ['Home & Garden', 'Gardening'],
];
$cj = Supplier::forCode(Supplier::CJ);
$changes = [];
$unmapped = [];
foreach (SupplierCategory::where('supplier_id', $cj->id)->whereNull('category_id')->orderBy('id')->get() as $row) {
    $parts = explode(' > ', $row->path);
    $target = $leaves[$row->path] ?? $overrides[implode(' > ', array_slice($parts, 0, 2))] ?? $groups[$parts[0]] ?? null;
    if (! $target) { $unmapped[] = $row->path; continue; }
    $category = Category::where('name_en', $target[0])->where(fn ($q) => $q->where('is_library', false)->orWhereNull('is_library'))->firstOrFail();
    $subcategory = $target[1] ? Subcategory::where('category_id', $category->id)->where('name_en', $target[1])->firstOrFail() : null;
    $changes[] = ['id' => $row->id, 'path' => $row->path, 'category_id' => $category->id, 'subcategory_id' => $subcategory?->id, 'target' => implode(' > ', array_filter($target))];
}
if (in_array('--apply', $argv, true)) {
    $backup = storage_path('app/private/cj-category-mapping-'.date('Ymd-His').'.json');
    file_put_contents($backup, json_encode(['supplier_id' => $cj->id, 'changes' => $changes], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX);
    $updated = DB::transaction(function () use ($changes, $cj) {
        $n = 0;
        foreach ($changes as $change) {
            $n += SupplierCategory::where('supplier_id', $cj->id)->whereKey($change['id'])->whereNull('category_id')->update(['category_id' => $change['category_id'], 'subcategory_id' => $change['subcategory_id']]);
        }
        return $n;
    });
    echo "Applied: {$updated}; audit: {$backup}\n";
} else {
    foreach ($changes as $change) { echo $change['path'].' => '.$change['target']."\n"; }
}
echo 'Candidates: '.count($changes).'; unmatched: '.count($unmapped)."\n";
foreach ($unmapped as $path) { echo "UNMATCHED: {$path}\n"; }
