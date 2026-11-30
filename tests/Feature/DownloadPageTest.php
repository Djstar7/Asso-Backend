<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DownloadPageTest extends TestCase
{
    use RefreshDatabase;

    private const ANDROID = 'Mozilla/5.0 (Linux; Android 13)';

    private const IPHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)';

    public function test_la_page_presente_l_inscription_et_les_deux_magasins(): void
    {
        $this->get('/app')
            ->assertOk()
            ->assertSee('Votre compte ASSO en trois étapes.')
            ->assertSee(config('app.android_store_url'), false)
            ->assertSee(config('app.ios_store_url'), false)
            ->assertSee('<meta property="og:title" content="Rejoins-moi sur ASSO">', false)
            ->assertDontSee('Ouvrir ASSO')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_les_adresses_en_francais_menent_au_lien_d_invitation(): void
    {
        $this->get('/telecharger')->assertRedirect('/app')->assertStatus(301);
        $this->get('/inscription')->assertRedirect('/app')->assertStatus(301);
    }

    public function test_android_ouvre_l_application_par_son_paquet_sans_adresse(): void
    {
        $this->withHeader('User-Agent', self::ANDROID)
            ->get('/app')
            ->assertOk()
            ->assertSee('intent:#Intent;package='.config('app.android_package'), false)
            ->assertSee('Ouvrir ASSO');
    }

    public function test_iphone_recoit_la_banniere_app_store_et_le_schema_de_l_application(): void
    {
        $this->withHeader('User-Agent', self::IPHONE)
            ->get('/app')
            ->assertOk()
            ->assertSee('<meta name="apple-itunes-app" content="app-id='.config('app.ios_app_id').'">', false)
            ->assertSee(config('app.mobile_scheme').'://', false);
    }

    public function test_go_envoie_directement_au_magasin_du_telephone(): void
    {
        $this->withHeader('User-Agent', self::ANDROID)
            ->get('/app?go')
            ->assertRedirect(config('app.android_store_url'));

        $this->withHeader('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64)')
            ->get('/app?go')
            ->assertOk();
    }

    public function test_la_page_ne_cree_pas_de_session(): void
    {
        $this->get('/app')->assertCookieMissing(config('session.cookie'));
    }

    public function test_le_lien_d_invitation_est_remis_a_l_application_et_rien_d_autre(): void
    {
        Setting::set('app_links_association_enabled', true, 'boolean', 'links');

        $paths = $this->getJson('/.well-known/apple-app-site-association')->json('applinks.details.0.paths');

        // Aucun chemin du back-office (/admin, /vendor, /api) n'est confié à l'application.
        $this->assertSame(['/p/*', '/b/*', '/app'], $paths);
    }

    public function test_la_page_ne_montre_aucune_donnee_et_ne_mene_pas_au_back_office(): void
    {
        $this->get('/app')
            ->assertOk()
            ->assertDontSee('/admin', false)
            ->assertDontSee('/vendor', false)
            ->assertDontSee('csrf', false);
    }
}
