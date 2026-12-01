<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PublicMediaTest extends TestCase
{
    public function test_public_uploads_are_accessible_without_a_signature(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/example.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $this->get('/storage/products/example.svg')->assertOk();
        $this->get('/storage/products/missing.svg')->assertNotFound();
    }

    public function test_private_files_stay_protected_and_use_a_separate_url(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('local')->put('proof.txt', 'private proof');

        $this->get('/storage/proof.txt')->assertNotFound();
        $this->get('/private-storage/proof.txt')->assertForbidden();
        $url = URL::temporarySignedRoute('storage.local', now()->addMinutes(5), ['path' => 'proof.txt'], absolute: false);
        $this->get($url)->assertOk()->assertStreamedContent('private proof');
    }

    public function test_legacy_demo_images_resolve_to_the_bundled_asset(): void
    {
        $this->assertSame(asset('images/product-placeholder.svg'), media_url('products/demo/placeholder.jpg'));
        $this->assertSame(asset('images/product-placeholder.svg'), media_url('/storage/products/demo/placeholder.jpg'));
        $this->assertFileExists(public_path('images/product-placeholder.svg'));
    }
}
