<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PublicShopPaginationTest extends TestCase
{
    use RefreshDatabase;

    private function catalog(int $count = 125): Shop
    {
        $vendor = User::factory()->create();
        $shop = Shop::create(['user_id' => $vendor->id, 'name' => 'ASSO Import Douala', 'status' => 'active', 'verified_at' => now()]);
        $category = Category::create(['name' => 'Catalogue', 'slug' => 'catalogue']);
        $rows = [];
        for ($i = 1; $i <= $count; $i++) {
            $rows[] = ['user_id' => $vendor->id, 'shop_id' => $shop->id, 'category_id' => $category->id,
                'name' => "Article $i", 'slug' => "article-$i", 'price' => $i * 100,
                'price_xaf' => $i * 100, 'stock' => 5, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()];
        }
        DB::table('products')->insert($rows);

        return $shop;
    }

    public function test_large_catalog_loads_only_one_page_and_keeps_global_statistics(): void
    {
        $shop = $this->catalog();
        $firstProduct = $shop->products()->oldest('id')->first();
        ProductReview::create(['product_id' => $firstProduct->id, 'user_id' => $shop->user_id, 'rating' => 4]);
        $this->getJson("/api/v1/products/{$firstProduct->id}")
            ->assertOk()->assertJsonPath('product.shop.id', $shop->id);
        $retrieved = 0;
        Event::listen('eloquent.retrieved: '.Product::class, function () use (&$retrieved) {
            $retrieved++;
        });

        $response = $this->getJson("/api/v1/shops/{$shop->id}")->assertOk()
            ->assertJsonCount(20, 'shop.products')
            ->assertJsonPath('pagination.total', 125)
            ->assertJsonPath('pagination.has_more', true)
            ->assertJsonPath('stats.products_count', 125)
            ->assertJsonPath('stats.reviews_count', 1);
        $this->assertEquals(4, $response->json('stats.average_rating'));
        $this->assertSame(20, $retrieved, 'The complete catalog must not be hydrated.');
        $page2 = $this->getJson("/api/v1/shops/{$shop->id}?page=2")->assertOk()->json('shop.products');
        $this->assertEmpty(array_intersect(array_column($response->json('shop.products'), 'id'), array_column($page2, 'id')));
        $this->getJson("/api/v1/shops/{$shop->id}?per_page=10000")->assertOk()->assertJsonCount(50, 'shop.products');
    }

    public function test_search_sort_and_stock_filters_apply_to_the_complete_catalog(): void
    {
        $shop = $this->catalog(60);
        $target = $shop->products()->oldest('id')->first();
        $target->update(['name' => 'Rare chargeur', 'stock' => 0]);
        $target->variants()->create(['attributes' => ['Couleur' => 'Noir'], 'stock' => 2, 'is_active' => true]);
        $this->getJson("/api/v1/shops/{$shop->id}?q=Rare&in_stock=1")
            ->assertOk()->assertJsonCount(1, 'shop.products')
            ->assertJsonPath('shop.products.0.id', $target->id)
            ->assertJsonPath('stats.products_count', 60);
        $this->getJson("/api/v1/shops/{$shop->id}?sort=price_asc&per_page=1")
            ->assertOk()->assertJsonPath('shop.products.0.id', $target->id);
        $target->variants()->update(['stock' => 0]);
        $target->update(['stock' => 100]); // Active variants determine actual stock.
        $this->getJson("/api/v1/shops/{$shop->id}?q=Rare&in_stock=1")
            ->assertOk()->assertJsonCount(0, 'shop.products');
    }

    public function test_hidden_shops_and_invalid_pages_are_not_exposed(): void
    {
        $shop = $this->catalog(1);
        $this->getJson("/api/v1/shops/{$shop->id}?page=0")->assertUnprocessable();
        $shop->update(['status' => 'inactive']);
        $this->getJson("/api/v1/shops/{$shop->id}")->assertForbidden();
        $this->getJson('/api/v1/shops/999999')->assertNotFound();
    }
}
