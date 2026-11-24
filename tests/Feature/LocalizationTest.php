<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_switching_locale_to_id_sets_session(): void
    {
        $response = $this->get('/locale/id');

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'id');
    }

    public function test_switching_locale_to_en_sets_session(): void
    {
        $response = $this->withSession(['locale' => 'id'])->get('/locale/en');

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'en');
    }

    public function test_switching_to_unsupported_locale_is_rejected(): void
    {
        $response = $this->get('/locale/fr');

        $response->assertRedirect();
        $this->assertNotSame('fr', session('locale'));
    }

    public function test_ui_renders_indonesian_when_locale_is_id(): void
    {
        $response = $this->withSession(['locale' => 'id'])
            ->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Masuk ke');
        $response->assertSee('Alamat Email');
        $response->assertSee('Kata Sandi');
        $response->assertSee('Ingat sesi saya');
    }

    public function test_shipments_page_renders_indonesian_headers(): void
    {
        $operator = User::factory()->operator()->create();

        $response = $this->actingAs($operator)
            ->withSession(['locale' => 'id'])
            ->get('/shipments');

        $response->assertStatus(200);
        $response->assertSee('Daftar Pengiriman');
        $response->assertSee('Cari Konsinyasi');
        $response->assertSee('Operator Pengangkut');
    }
}
