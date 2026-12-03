<?php

namespace Tests\Feature;

use App\Models\RealEstate\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RealEstateListingBulkArchiveTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function land(string $title, string $status = Listing::STATUS_PUBLISHED): Listing
    {
        return Listing::create(['type' => 'land', 'title' => $title, 'city' => 'Yaoundé', 'status' => $status]);
    }

    public function test_admin_archives_selected_lands_together(): void
    {
        $first = $this->land('Terrain Nkoabang');
        $second = $this->land('Terrain Soa', Listing::STATUS_DRAFT);
        $other = $this->land('Terrain conservé');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.real-estate.listings.index'))
            ->assertOk()->assertSee('Archiver la sélection')->assertSee('Désarchiver la sélection')
            ->assertSee('Supprimer la sélection');

        $this->from(route('admin.real-estate.listings.index'))
            ->post(route('admin.real-estate.listings.bulk-archive'), ['mode' => 'archive', 'ids' => [$first->id, $second->id]])
            ->assertRedirect(route('admin.real-estate.listings.index'))
            ->assertSessionHas('success', "2 annonce(s) archivée(s). Elles ne sont plus visibles dans l'application.");

        $this->assertSame(Listing::STATUS_ARCHIVED, $first->fresh()->status);
        $this->assertSame(Listing::STATUS_ARCHIVED, $second->fresh()->status);
        $this->assertNull($first->fresh()->deleted_at);
        $this->assertSame(Listing::STATUS_PUBLISHED, $other->fresh()->status);
    }

    public function test_admin_restores_selected_archived_lands_as_drafts(): void
    {
        $archived = $this->land('Terrain archivé', Listing::STATUS_ARCHIVED);
        $published = $this->land('Terrain publié');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post(route('admin.real-estate.listings.bulk-archive'), ['mode' => 'restore', 'ids' => [$archived->id, $published->id]])
            ->assertSessionHas('success', '1 annonce(s) désarchivée(s) et remise(s) en brouillon.');

        $this->assertSame(Listing::STATUS_DRAFT, $archived->fresh()->status);
        $this->assertSame(Listing::STATUS_PUBLISHED, $published->fresh()->status);
    }

    public function test_bulk_archive_from_the_shared_form_still_allows_bulk_delete(): void
    {
        $listing = $this->land('Terrain à supprimer');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        // Le bouton « Supprimer la sélection » envoie _method=DELETE vers bulk-destroy.
        $this->post(route('admin.real-estate.listings.bulk-destroy'), ['_method' => 'DELETE', 'ids' => [$listing->id]])
            ->assertRedirect(route('admin.real-estate.listings.index'));
        $this->assertSoftDeleted($listing);
    }

    public function test_bulk_archive_rejects_invalid_input_without_partial_change(): void
    {
        $listing = $this->land('Terrain');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach ([
            ['mode' => 'archive', 'ids' => []],
            ['mode' => 'archive', 'ids' => [$listing->id, 999999]],
            ['mode' => 'archive', 'ids' => [$listing->id, $listing->id]],
            ['mode' => 'delete', 'ids' => [$listing->id]],
        ] as $payload) {
            $this->postJson(route('admin.real-estate.listings.bulk-archive'), $payload)->assertUnprocessable();
            $this->assertSame(Listing::STATUS_PUBLISHED, $listing->fresh()->status);
        }
    }

    public function test_customer_cannot_archive_listings_in_bulk(): void
    {
        $listing = $this->land('Terrain');
        $this->actingAs(User::factory()->create(['role' => 'client']))
            ->post(route('admin.real-estate.listings.bulk-archive'), ['mode' => 'archive', 'ids' => [$listing->id]])
            ->assertRedirect(route('admin.login'));
        $this->assertSame(Listing::STATUS_PUBLISHED, $listing->fresh()->status);
    }
}
