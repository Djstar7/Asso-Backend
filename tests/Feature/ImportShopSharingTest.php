<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ImportCountry;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportShopSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_asso_catalog_and_detail_expose_the_real_public_shop(): void
    {
        ImportCountry::create(['code' => 'CN', 'name' => 'Chine', 'is_active' => true]);
        $owner = User::factory()->create();
        $shop = Shop::create(['user_id' => $owner->id, 'name' => 'ASSO Import Douala', 'city' => 'Douala', 'country' => 'Cameroun', 'status' => 'active', 'verified_at' => now()]);
        $category = Category::create(['name' => 'Mode', 'slug' => 'mode']);
        $product = Product::create(['user_id' => $owner->id, 'shop_id' => $shop->id, 'category_id' => $category->id,
            'name' => 'Article ASSO', 'price' => 1000, 'stock' => 10, 'status' => 'active', 'is_wholesale' => true, 'origin_country' => 'CN']);
        foreach ([['/api/v1/import/CN/products?page=1', 'products.0'], ["/api/v1/import/products/{$product->id}", 'product']] as [$url, $path]) {
            $this->getJson($url)->assertOk()->assertJsonPath("$path.shop.id", $shop->id)
                ->assertJsonPath("$path.shop.name", 'ASSO Import Douala');
        }
        $this->get("/p/{$product->id}")->assertOk()->assertSee(route('share.shop', $shop->id), false);
        $this->get("/b/{$shop->id}")->assertOk()->assertSee(route('share.product', $product->id), false);
        $shop->update(['status' => 'inactive']);
        $this->getJson('/api/v1/import/CN/products?page=1')->assertJsonCount(0, 'products');
        $this->getJson("/api/v1/import/products/{$product->id}")->assertNotFound();
    }
}
