<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Ordre du fil de l'accueil réglé en back-office : par défaut les plus récents,
 * sinon par prix (moins chers ou plus chers d'abord), toujours après les catégories mises en tête.
 */
class HomeFeedPriceOrderTest extends TestCase
{
    use RefreshDatabase;

    private Shop $shop;
    private Category $mode;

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
        $this->mode = Category::create(['name' => 'Mode', 'slug' => 'mode']);
    }

    private function product(string $name, float $price, string $createdAt, ?Category $cat = null): Product
    {
        $product = Product::create([
            'user_id' => $this->shop->user_id,
            'shop_id' => $this->shop->id,
            'category_id' => ($cat ?? $this->mode)->id,
            'name' => $name,
            'slug' => Str::slug($name) . '-' . uniqid(),
            'price' => $price,
            'stock' => 5,
            'status' => 'active',
        ]);
        $product->forceFill(['created_at' => $createdAt])->saveQuietly();

        return $product;
    }

    private function feed(string $query = 'sort_by=created_at&sort_order=desc'): array
    {
        return collect($this->getJson('/api/v1/products?' . $query)->assertOk()->json('products'))
            ->pluck('name')->all();
    }

    private function seedThree(): void
    {
        $this->product('Moyen récent', 5000, '2026-12-10 10:00:00');
        $this->product('Cher', 20000, '2026-12-01 10:00:00');
        $this->product('Pas cher ancien', 1000, '2026-10-01 10:00:00');
    }

    public function test_default_order_stays_most_recent_first(): void
    {
        $this->seedThree();

        $this->assertSame(['Moyen récent', 'Cher', 'Pas cher ancien'], $this->feed());
    }

    public function test_cheapest_first(): void
    {
        $this->seedThree();
        Setting::set('home_feed_order', 'price_asc', 'string', 'home');

        $this->assertSame(['Pas cher ancien', 'Moyen récent', 'Cher'], $this->feed());
    }

    public function test_most_expensive_first(): void
    {
        $this->seedThree();
        Setting::set('home_feed_order', 'price_desc', 'string', 'home');

        $this->assertSame(['Cher', 'Moyen récent', 'Pas cher ancien'], $this->feed());
    }

    public function test_pinned_categories_stay_first_and_are_sorted_by_price_inside(): void
    {
        $tech = Category::create(['name' => 'Tech', 'slug' => 'tech', 'home_position' => 1]);
        $this->product('Mode pas cher', 500, '2026-12-01 10:00:00');
        $this->product('Tech cher', 90000, '2026-12-01 10:00:00', $tech);
        $this->product('Tech moyen', 30000, '2026-12-01 10:00:00', $tech);
        Setting::set('home_feed_order', 'price_asc', 'string', 'home');

        $this->assertSame(['Tech moyen', 'Tech cher', 'Mode pas cher'], $this->feed());
    }

    public function test_search_and_category_pages_ignore_the_setting(): void
    {
        $this->seedThree();
        Setting::set('home_feed_order', 'price_asc', 'string', 'home');

        $this->assertSame(['Moyen récent', 'Cher', 'Pas cher ancien'],
            $this->feed("category_id={$this->mode->id}&sort_by=created_at&sort_order=desc"));
    }

    public function test_admin_saves_the_order_and_rejects_unknown_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put(route('admin.settings.categories.home-feed-order'), [
            'home_feed_order' => 'price_asc',
        ])->assertSessionHasNoErrors();
        $this->assertSame('price_asc', Setting::get('home_feed_order'));

        $this->actingAs($admin)->put(route('admin.settings.categories.home-feed-order'), [
            'home_feed_order' => 'random',
        ])->assertSessionHasErrors('home_feed_order');
        $this->assertSame('price_asc', Setting::get('home_feed_order'));

        $this->actingAs($admin)->get(route('admin.settings.categories'))
            ->assertOk()->assertSee('Ordre du fil de l\'accueil', false);
    }
}
