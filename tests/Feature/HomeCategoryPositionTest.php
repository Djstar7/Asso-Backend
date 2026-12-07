<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Catégories mises en tête de l'accueil : leurs produits passent avant les autres
 * dans le fil, dans l'ordre choisi par l'admin, les plus récents d'abord dans chaque groupe.
 */
class HomeCategoryPositionTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create();
        $this->shop = Shop::create([
            'user_id' => $user->id,
            'name' => 'Boutique',
            'slug' => 'boutique-' . $user->id,
            'status' => 'active',
            'verified_at' => now(),
        ]);
    }

    private function product(Category $cat, string $name, string $createdAt): Product
    {
        $product = Product::create([
            'user_id' => $this->shop->user_id,
            'shop_id' => $this->shop->id,
            'category_id' => $cat->id,
            'name' => $name,
            'slug' => Str::slug($name) . '-' . uniqid(),
            'price' => 1000,
            'stock' => 5,
            'status' => 'active',
        ]);
        $product->forceFill(['created_at' => $createdAt])->saveQuietly();

        return $product;
    }

    public function test_feed_puts_pinned_categories_first_in_admin_order_then_by_date(): void
    {
        $mode = Category::create(['name' => 'Mode', 'slug' => 'mode']);
        $tech = Category::create(['name' => 'Tech', 'slug' => 'tech', 'home_position' => 2]);
        $food = Category::create(['name' => 'Alimentation', 'slug' => 'alimentation', 'home_position' => 1]);

        $this->product($mode, 'Mode récent', '2026-12-04 10:00:00');
        $this->product($tech, 'Tech ancien', '2026-11-01 10:00:00');
        $this->product($tech, 'Tech récent', '2026-12-01 10:00:00');
        $this->product($food, 'Alimentation ancien', '2026-10-01 10:00:00');
        $this->product($mode, 'Mode ancien', '2026-09-01 10:00:00');

        $names = collect($this->getJson('/api/v1/products?sort_by=created_at&sort_order=desc')
            ->assertOk()->json('products'))->pluck('name')->all();

        $this->assertSame(
            ['Alimentation ancien', 'Tech récent', 'Tech ancien', 'Mode récent', 'Mode ancien'],
            $names
        );
    }

    public function test_pagination_neither_repeats_nor_skips_products(): void
    {
        $pinned = Category::create(['name' => 'Tech', 'slug' => 'tech', 'home_position' => 1]);
        $other = Category::create(['name' => 'Mode', 'slug' => 'mode']);
        foreach (range(1, 7) as $i) {
            // Même date partout : seul le départage stable évite doublons et trous.
            $this->product($i % 2 ? $pinned : $other, "P$i", '2026-12-01 10:00:00');
        }

        $ids = [];
        foreach ([1, 2, 3] as $page) {
            $ids = array_merge($ids, array_column(
                $this->getJson("/api/v1/products?per_page=3&page=$page")->json('products'), 'id'));
        }

        $this->assertCount(7, $ids);
        $this->assertCount(7, array_unique($ids));
    }

    public function test_other_sorts_and_category_filter_ignore_pinning(): void
    {
        $pinned = Category::create(['name' => 'Tech', 'slug' => 'tech', 'home_position' => 1]);
        $other = Category::create(['name' => 'Mode', 'slug' => 'mode']);
        $this->product($pinned, 'Tech', '2026-11-01 10:00:00');
        $this->product($other, 'Mode', '2026-12-01 10:00:00');

        $byName = collect($this->getJson('/api/v1/products?sort_by=name&sort_order=asc')->json('products'))
            ->pluck('name')->all();
        $this->assertSame(['Mode', 'Tech'], $byName);

        $filtered = collect($this->getJson("/api/v1/products?category_id={$other->id}")->json('products'))
            ->pluck('name')->all();
        $this->assertSame(['Mode'], $filtered);
    }

    public function test_categories_api_lists_pinned_first_with_their_position(): void
    {
        Category::create(['name' => 'Alimentation', 'slug' => 'alimentation']);
        Category::create(['name' => 'Tech', 'slug' => 'tech', 'home_position' => 2]);
        Category::create(['name' => 'Mode', 'slug' => 'mode', 'home_position' => 1]);

        $categories = $this->getJson('/api/v1/categories')->assertOk()->json('categories');

        $this->assertSame(['Mode', 'Tech', 'Alimentation'], array_column($categories, 'name'));
        $this->assertSame([1, 2, null], array_column($categories, 'home_position'));
    }

    public function test_admin_sets_and_clears_home_position(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cat = Category::create(['name' => 'Tech', 'name_en' => 'Tech', 'slug' => 'tech']);

        $this->actingAs($admin)->put(route('admin.settings.categories.update', $cat), [
            'name' => 'Tech', 'name_en' => 'Tech', 'home_position' => 3,
        ])->assertSessionHasNoErrors();
        $this->assertSame(3, $cat->fresh()->home_position);

        $this->actingAs($admin)->put(route('admin.settings.categories.update', $cat), [
            'name' => 'Tech', 'name_en' => 'Tech', 'home_position' => '',
        ])->assertSessionHasNoErrors();
        $this->assertNull($cat->fresh()->home_position);

        $this->actingAs($admin)->put(route('admin.settings.categories.update', $cat), [
            'name' => 'Tech', 'name_en' => 'Tech', 'home_position' => 0,
        ])->assertSessionHasErrors('home_position');
    }
}
