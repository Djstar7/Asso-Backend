<?php

namespace Tests\Feature;

use App\Models\AssoProductReference;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProductSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Shop $shop;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->shop = Shop::create(['user_id' => $this->admin->id, 'name' => 'ASSO Tech', 'status' => 'active', 'verified_at' => now()]);
        $this->category = Category::create(['name' => 'Accessoires', 'slug' => 'accessoires']);
        $this->actingAs($this->admin);
    }

    private function product(string $name, array $attributes = []): Product
    {
        return Product::create($attributes + ['name' => $name, 'shop_id' => $this->shop->id,
            'user_id' => $this->admin->id, 'category_id' => $this->category->id,
            'price' => 1000, 'stock' => 5, 'status' => 'active']);
    }

    private function search(string $term, array $filters = [])
    {
        return $this->get('/admin/products?'.http_build_query(['search' => $term] + $filters))->assertOk();
    }

    public function test_keywords_ignore_case_and_rank_name_before_description_and_recency(): void
    {
        $target = $this->product('Chargeur rapide', ['created_at' => now()->subDays(2)]);
        $other = $this->product('Adaptateur', ['description' => 'Accessoire chargeur rapide']);
        $this->product('Chargeur lent');
        $this->search('  CHARGEUR rapide  ')->assertViewHas('products', fn ($p) => $p->pluck('id')->all() === [$target->id, $other->id]);
    }

    public function test_product_id_and_shared_link_resolve_directly(): void
    {
        $target = $this->product('Article cible');
        $this->product('Autre article');
        foreach ([(string) $target->id, '#'.$target->id, 'https://asso-dashboard.sbs/p/'.$target->id.'?lang=fr'] as $term) {
            $this->search($term)->assertViewHas('products', fn ($p) => $p->pluck('id')->all() === [$target->id]);
        }
    }

    public function test_reference_search_keeps_shop_sale_and_status_filters(): void
    {
        $ref = AssoProductReference::create(['name' => 'ASSO-FRN-TECH-001', 'is_active' => true]);
        $target = $this->product('Cible', ['asso_product_reference_id' => $ref->id, 'is_wholesale' => true]);
        $this->product('Détail', ['asso_product_reference_id' => $ref->id, 'is_wholesale' => false]);
        $this->product('Masqué', ['asso_product_reference_id' => $ref->id, 'is_wholesale' => true, 'status' => 'inactive']);
        $foreign = Shop::create(['user_id' => User::factory()->create()->id, 'name' => 'Autre boutique', 'status' => 'active']);
        $this->product('Autre boutique', ['shop_id' => $foreign->id, 'asso_product_reference_id' => $ref->id, 'is_wholesale' => true]);
        $this->search('asso-frn-tech-001', ['shop_id' => $this->shop->id, 'sale' => 'wholesale', 'status' => 'active'])
            ->assertViewHas('products', fn ($p) => $p->pluck('id')->all() === [$target->id]);
    }

    public function test_reference_and_id_search_cannot_bypass_the_product_manager_scope(): void
    {
        $manager = User::factory()->create(['role' => 'product_manager', 'roles' => ['product_manager']]);
        $ref = AssoProductReference::create(['name' => 'ASSO-FRN-TECH-001', 'is_active' => true]);
        $own = $this->product('Sa fiche', ['asso_product_reference_id' => $ref->id]);
        $own->forceFill(['created_by' => $manager->id])->save();
        $other = $this->product('Autre fiche', ['asso_product_reference_id' => $ref->id]);
        $other->forceFill(['created_by' => $this->admin->id])->save();
        $this->actingAs($manager);
        $this->search('asso-frn-tech-001')->assertViewHas('products', fn ($p) => $p->pluck('id')->all() === [$own->id]);
        $this->search('#'.$other->id)->assertViewHas('products', fn ($p) => $p->isEmpty());
    }

    public function test_wildcards_are_literal_and_search_input_is_bounded(): void
    {
        $target = $this->product('Coton 100%');
        $this->product('Coton simple');
        $this->search('%')->assertViewHas('products', fn ($p) => $p->pluck('id')->all() === [$target->id]);
        $this->get('/admin/products?search='.str_repeat('a', 151))->assertSessionHasErrors('search');
    }

    public function test_clearing_search_preserves_the_legacy_wholesale_filter(): void
    {
        $this->product('Chargeur', ['is_wholesale' => true]);
        $response = $this->search('Chargeur', ['wholesale_only' => 1, 'shop_id' => $this->shop->id, 'page' => 2]);
        $response->assertSee('name="wholesale_only" value="1"', false);
        preg_match('/id="clear-product-search" href="([^"]+)"/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches);
        parse_str(parse_url(html_entity_decode($matches[1]), PHP_URL_QUERY), $query);
        $this->assertSame('1', $query['wholesale_only']);
        $this->assertSame((string) $this->shop->id, $query['shop_id']);
        $this->assertArrayNotHasKey('search', $query);
        $this->assertArrayNotHasKey('page', $query);
    }
}
