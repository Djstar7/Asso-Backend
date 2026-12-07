<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\ProductVideo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Publicités : affiche ou vidéo, emplacement accueil / Immobilier, dates,
 * pop-up à l'ouverture, destination et compteurs.
 */
class BannerCampaignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function banner(array $attributes = []): Banner
    {
        return Banner::create($attributes + [
            'title' => 'Promo de Noël',
            'image_path' => 'banners/noel.jpg',
            'media_type' => 'image',
            'placement' => 'home_carousel',
            'target_type' => 'none',
            'position' => 1,
            'is_active' => true,
        ]);
    }

    private function readyVideo(?User $by = null): ProductVideo
    {
        Storage::disk('public')->put('products/videos/1/video.mp4', 'mp4');
        Storage::disk('public')->put('products/videos/1/poster.jpg', 'jpg');

        return ProductVideo::create([
            'upload_id' => (string) \Illuminate\Support\Str::uuid(),
            'uploaded_by' => $by?->id,
            'path' => 'products/videos/1/video.mp4',
            'poster_path' => 'products/videos/1/poster.jpg',
            'original_name' => 'noel.mp4',
            'size_bytes' => 3,
            'status' => ProductVideo::READY,
            'width' => 1280,
            'height' => 720,
        ]);
    }

    private function product(array $attributes = []): \App\Models\Product
    {
        $vendor = User::factory()->create(['role' => 'vendeur']);
        $shop = \App\Models\Shop::create(['user_id' => $vendor->id, 'name' => 'Boutique Wax', 'slug' => 'wax-'.uniqid(), 'status' => 'active', 'verified_at' => now()]);

        return \App\Models\Product::create($attributes + [
            'user_id' => $vendor->id,
            'shop_id' => $shop->id,
            'category_id' => \App\Models\Category::create(['name' => 'Mode', 'slug' => 'mode-'.uniqid()])->id,
            'name' => 'Robe wax',
            'slug' => 'robe-'.uniqid(),
            'price' => 15000,
            'currency' => 'XAF',
            'stock' => 3,
            'status' => 'active',
        ]);
    }

    private function form(array $overrides = []): array
    {
        return $overrides + [
            'media_type' => 'image',
            'title' => 'Promo de Noël',
            'placement' => 'home_carousel',
            'target_type' => 'none',
            'position' => 1,
            'is_active' => '1',
            'show_popup' => '1',
        ];
    }

    public function test_l_api_ne_sert_que_les_pubs_en_cours_de_l_emplacement_demande(): void
    {
        $live = $this->banner();
        $this->banner(['starts_at' => now()->addDay()]);
        $this->banner(['ends_at' => now()->subMinute()]);
        $this->banner(['is_active' => false]);
        $immo = $this->banner(['placement' => 'immo_top']);

        $this->getJson('/api/v1/banners')
            ->assertOk()
            ->assertJsonCount(1, 'banners')
            ->assertJsonPath('banners.0.id', $live->id);

        $this->getJson('/api/v1/banners?placement=immo_top')
            ->assertOk()
            ->assertJsonCount(1, 'banners')
            ->assertJsonPath('banners.0.id', $immo->id);
    }

    public function test_la_pop_up_renvoie_une_seule_pub_la_mieux_placee(): void
    {
        $this->banner(['show_popup' => true, 'position' => 2]);
        $first = $this->banner(['show_popup' => true, 'position' => 1, 'placement' => 'immo_feed']);
        $this->banner(['show_popup' => false, 'position' => 1]);

        $this->getJson('/api/v1/banners?popup=1')
            ->assertOk()
            ->assertJsonCount(1, 'banners')
            ->assertJsonPath('banners.0.id', $first->id);
    }

    public function test_une_pub_video_expose_sa_video_et_son_affiche_seulement_une_fois_prete(): void
    {
        $video = $this->readyVideo();
        $banner = $this->banner(['media_type' => 'video', 'image_path' => null, 'video_id' => $video->id]);

        $this->getJson('/api/v1/banners')
            ->assertJsonPath('banners.0.media_type', 'video')
            ->assertJsonPath('banners.0.video.id', $video->id)
            ->assertJsonPath('banners.0.image', url("/api/v1/import/videos/{$video->id}/poster"));

        // Le fichier de la vidéo est servi à l'app, comme pour un produit.
        $this->get("/api/v1/import/videos/{$video->id}/video")->assertOk();

        $video->update(['status' => ProductVideo::PROCESSING]);
        $this->getJson('/api/v1/banners')->assertJsonCount(0, 'banners');
        $this->assertSame('processing', $banner->fresh()->campaignStatus());
    }

    public function test_l_admin_cree_une_pub_affiche_avec_pop_up_et_destination_boutique(): void
    {
        $vendor = User::factory()->create(['role' => 'vendeur']);
        $shop = \App\Models\Shop::create(['user_id' => $vendor->id, 'name' => 'Boutique Noël', 'slug' => 'noel', 'status' => 'active', 'verified_at' => now()]);

        $this->actingAs($this->admin())
            ->post(route('admin.banners.store'), $this->form([
                'image' => UploadedFile::fake()->image('noel.jpg', 1200, 675),
                'target_type' => 'shop',
                'target_id' => $shop->id,
                'starts_at' => now()->format('Y-m-d\TH:i'),
                'ends_at' => '2026-12-31T23:59',
                'translations' => ['en' => ['title' => 'Christmas deals']],
            ]))
            ->assertRedirect(route('admin.banners.index'));

        $banner = Banner::sole();
        $this->assertTrue($banner->show_popup);
        $this->assertSame('shop', $banner->target_type);
        $this->assertSame($shop->id, $banner->target_id);
        $this->assertSame('2026-12-31 23:59', $banner->ends_at->format('Y-m-d H:i'));
        $this->assertSame('Christmas deals', $banner->getTranslation('title', 'en'));
        Storage::disk('public')->assertExists($banner->image_path);
    }

    public function test_une_destination_inexistante_ou_un_lien_manquant_est_refuse(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.banners.store'), $this->form([
                'image' => UploadedFile::fake()->image('a.jpg'),
                'target_type' => 'product',
                'target_id' => 999,
            ]))
            ->assertSessionHasErrors('target_id');

        $this->actingAs($admin)
            ->post(route('admin.banners.store'), $this->form([
                'image' => UploadedFile::fake()->image('a.jpg'),
                'target_type' => 'url',
            ]))
            ->assertSessionHasErrors('link');

        $this->assertSame(0, Banner::count());
    }

    public function test_une_pub_video_rattache_la_video_envoyee_et_la_remplace(): void
    {
        $admin = $this->admin();
        $first = $this->readyVideo($admin);

        $this->actingAs($admin)
            ->post(route('admin.banners.store'), $this->form(['media_type' => 'video', 'video_id' => $first->id]))
            ->assertRedirect(route('admin.banners.index'));

        $banner = Banner::sole();
        $this->assertSame($first->id, $banner->video_id);
        $this->assertNull($banner->image_path);

        $second = ProductVideo::create([
            'upload_id' => (string) \Illuminate\Support\Str::uuid(), 'uploaded_by' => $admin->id,
            'original_name' => 'b.mp4', 'size_bytes' => 1, 'status' => ProductVideo::READY,
            'path' => 'products/videos/2/video.mp4',
        ]);
        $this->actingAs($admin)
            ->put(route('admin.banners.update', $banner), $this->form(['media_type' => 'video', 'video_id' => $second->id]))
            ->assertRedirect(route('admin.banners.index'));

        $this->assertSame($second->id, $banner->fresh()->video_id);
        $this->assertModelMissing($first);

        // Une vidéo rattachée à une pub n'est pas purgée comme orpheline.
        $this->travel(2)->days();
        $this->artisan('product-videos:prune')->assertSuccessful();
        $this->assertModelExists($second);
    }

    public function test_la_liste_et_la_modification_d_une_pub_video_s_affichent(): void
    {
        $video = $this->readyVideo();
        $banner = $this->banner(['media_type' => 'video', 'image_path' => null, 'video_id' => $video->id, 'show_popup' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.banners.index'))
            ->assertOk()->assertSee('Vidéo')->assertSee('+ pop-up');
        $this->actingAs($admin)->get(route('admin.banners.edit', $banner))
            ->assertOk()->assertSee('Vidéo de la publicité')->assertSee('noel.mp4');
        $this->actingAs($admin)->get(route('admin.banners.show', $banner))
            ->assertRedirect(route('admin.banners.edit', $banner));
    }

    public function test_une_pub_video_sans_video_est_refusee(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.banners.store'), $this->form(['media_type' => 'video']))
            ->assertSessionHasErrors('video_id');
    }

    public function test_supprimer_la_pub_emporte_sa_video(): void
    {
        $video = $this->readyVideo();
        $banner = $this->banner(['media_type' => 'video', 'video_id' => $video->id]);

        $this->actingAs($this->admin())->delete(route('admin.banners.destroy', $banner))->assertRedirect();

        $this->assertModelMissing($banner);
        $this->assertModelMissing($video);
        Storage::disk('public')->assertMissing('products/videos/1/video.mp4');
    }

    public function test_un_gestionnaire_avec_l_acces_publicites_gere_les_pubs_et_envoie_la_video(): void
    {
        $manager = User::factory()->create([
            'role' => 'product_manager', 'roles' => ['product_manager'], 'admin_permissions' => ['banners'],
        ]);
        $other = User::factory()->create([
            'role' => 'product_manager', 'roles' => ['product_manager'], 'admin_permissions' => ['documents'],
        ]);

        $this->actingAs($manager)->get(route('admin.banners.index'))->assertOk();
        $this->actingAs($manager)->get(route('admin.banners.create'))->assertOk()->assertSee('Pop-up à l’ouverture', false);
        $this->assertTrue($manager->canAccessAdminRoute('admin.product-videos.chunk'));

        $this->actingAs($other)->get(route('admin.banners.index'))->assertForbidden();
    }

    public function test_les_vues_et_touchers_sont_comptes(): void
    {
        $banner = $this->banner();

        $this->postJson("/api/v1/banners/{$banner->id}/impression")->assertOk();
        $this->postJson("/api/v1/banners/{$banner->id}/impression")->assertOk();
        $this->postJson("/api/v1/banners/{$banner->id}/click")->assertOk();
        $this->postJson("/api/v1/banners/{$banner->id}/share")->assertNotFound();

        $banner->refresh();
        $this->assertSame(2, $banner->impressions_count);
        $this->assertSame(1, $banner->clicks_count);
        $this->assertSame(50.0, $banner->clickRate());
    }

    public function test_la_recherche_de_destination_trouve_par_nom_ou_numero(): void
    {
        $vendor = User::factory()->create(['role' => 'vendeur']);
        $shop = \App\Models\Shop::create(['user_id' => $vendor->id, 'name' => 'Marché de Noël', 'slug' => 'marche', 'status' => 'active', 'verified_at' => now()]);

        $this->actingAs($this->admin())
            ->getJson(route('admin.banners.targets', ['type' => 'shop', 'q' => 'noël']))
            ->assertOk()
            ->assertJsonPath('items.0.id', $shop->id);

        $this->actingAs($this->admin())
            ->getJson(route('admin.banners.targets', ['type' => 'shop', 'q' => (string) $shop->id]))
            ->assertJsonPath('items.0.id', $shop->id);
    }

    public function test_une_pub_produit_ouvre_le_produit_a_commander(): void
    {
        $product = $this->product();

        $this->actingAs($this->admin())
            ->getJson(route('admin.banners.targets', ['type' => 'product', 'q' => 'robe']))
            ->assertOk()
            ->assertJsonPath('items.0.id', $product->id)
            ->assertJsonPath('items.0.label', "#{$product->id} · Robe wax · Boutique Wax · 15 000 XAF");

        $this->actingAs($this->admin())
            ->post(route('admin.banners.store'), $this->form([
                'image' => UploadedFile::fake()->image('robe.jpg'),
                'target_type' => 'product',
                'target_id' => $product->id,
            ]))
            ->assertRedirect(route('admin.banners.index'));

        $this->getJson('/api/v1/banners?placement=home_carousel')
            ->assertJsonPath('banners.0.target_type', 'product')
            ->assertJsonPath('banners.0.target_id', $product->id);
    }

    public function test_un_produit_non_commandable_n_est_ni_propose_ni_accepte(): void
    {
        $inactive = $this->product(['name' => 'Robe retirée', 'status' => 'inactive']);
        $imported = $this->product(['name' => 'Robe importée', 'origin_country' => 'CN']);

        foreach ([$inactive, $imported] as $product) {
            $this->actingAs($this->admin())
                ->getJson(route('admin.banners.targets', ['type' => 'product', 'q' => (string) $product->id]))
                ->assertJsonCount(0, 'items');

            $this->actingAs($this->admin())
                ->post(route('admin.banners.store'), $this->form([
                    'image' => UploadedFile::fake()->image('robe.jpg'),
                    'target_type' => 'product',
                    'target_id' => $product->id,
                ]))
                ->assertSessionHasErrors('target_id');
        }

        $this->assertSame(0, Banner::count());
    }

    public function test_la_pub_disparait_quand_son_produit_n_est_plus_commandable(): void
    {
        $product = $this->product();
        $banner = $this->banner(['target_type' => 'product', 'target_id' => $product->id]);

        $this->getJson('/api/v1/banners')->assertJsonCount(1, 'banners');

        $product->update(['status' => 'inactive']);

        $this->getJson('/api/v1/banners')->assertJsonCount(0, 'banners');
        $this->assertSame('target_unavailable', $banner->fresh()->campaignStatus());
        $this->actingAs($this->admin())->get(route('admin.banners.index'))->assertOk()->assertSee('Destination indisponible');
    }

    public function test_une_pub_terrain_n_accepte_qu_une_annonce_publiee(): void
    {
        $draft = \App\Models\RealEstate\Listing::create(['type' => 'land', 'title' => 'Terrain Kribi', 'city' => 'Kribi', 'status' => 'draft']);
        $published = \App\Models\RealEstate\Listing::create(['type' => 'land', 'title' => 'Terrain Kribi bord de mer', 'city' => 'Kribi', 'status' => 'published']);

        $this->actingAs($this->admin())
            ->getJson(route('admin.banners.targets', ['type' => 'immo_listing', 'q' => 'kribi']))
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $published->id);

        $this->actingAs($this->admin())
            ->post(route('admin.banners.store'), $this->form([
                'image' => UploadedFile::fake()->image('terrain.jpg'),
                'placement' => 'immo_top',
                'target_type' => 'immo_listing',
                'target_id' => $draft->id,
            ]))
            ->assertSessionHasErrors('target_id');

        $this->actingAs($this->admin())
            ->post(route('admin.banners.store'), $this->form([
                'image' => UploadedFile::fake()->image('terrain.jpg'),
                'placement' => 'immo_top',
                'target_type' => 'immo_listing',
                'target_id' => $published->id,
            ]))
            ->assertRedirect(route('admin.banners.index'));
    }

    public function test_une_pub_peut_ouvrir_la_rubrique_immobilier_sans_choisir_d_annonce(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.banners.store'), $this->form([
                'image' => UploadedFile::fake()->image('immo.jpg'),
                'target_type' => 'immo_home',
                'target_id' => 42,
            ]))
            ->assertRedirect(route('admin.banners.index'));

        $this->assertNull(Banner::sole()->target_id);
        $this->getJson('/api/v1/banners')
            ->assertJsonPath('banners.0.target_type', 'immo_home')
            ->assertJsonPath('banners.0.target_id', null);
    }

    public function test_une_pub_peut_ouvrir_la_rubrique_diaspo(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.banners.store'), $this->form([
                'image' => UploadedFile::fake()->image('diaspo.jpg'),
                'target_type' => 'diaspo_home',
                'target_id' => 42,
                'link' => 'https://example.com',
            ]))
            ->assertRedirect(route('admin.banners.index'));

        $banner = Banner::sole();
        $this->assertNull($banner->target_id);
        $this->assertNull($banner->link);
        $this->getJson('/api/v1/banners')
            ->assertJsonPath('banners.0.target_type', 'diaspo_home')
            ->assertJsonPath('banners.0.target_id', null);
    }

    public function test_l_ancienne_route_sans_emplacement_reste_compatible(): void
    {
        $this->banner(['link' => 'https://asso.example/promo', 'target_type' => 'url']);

        $this->getJson('/api/v1/banners')
            ->assertJsonPath('banners.0.link', 'https://asso.example/promo')
            ->assertJsonStructure(['banners' => [['id', 'title', 'subtitle', 'image', 'link', 'position']]]);
    }
}
