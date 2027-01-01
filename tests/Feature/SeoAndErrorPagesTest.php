<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_includes_seo_open_graph_and_twitter_meta_tags(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<meta name="description"', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta property="og:url"', false)
            ->assertSee('<meta property="og:title"', false)
            ->assertSee('<meta property="og:description"', false)
            ->assertSee('<meta property="og:image"', false)
            ->assertSee('icons/icon-512x512.png', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false);
    }

    public function test_authenticated_layout_renders_dynamic_title_and_meta_description(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<title>Dashboard · VITA</title>', false)
            ->assertSee('Pantau skor Digital Fatigue', false)
            ->assertSee('<meta property="og:title" content="Dashboard · VITA">', false);
    }

    public function test_missing_route_returns_custom_vita_404_page(): void
    {
        $this->get('/halaman-tidak-ditemukan-xyz')
            ->assertNotFound()
            ->assertSee('404')
            ->assertSee('keluar dari jadwal.')
            ->assertSee('Kembali ke Beranda');
    }
}
