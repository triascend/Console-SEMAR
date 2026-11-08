<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_admin_routes(): void
    {
        $response = $this->get('/admin/dashboard');
        $response->assertRedirect('/login');

        $responsePenduduk = $this->get('/admin/penduduk');
        $responsePenduduk->assertRedirect('/login');

        $responseKeuangan = $this->get('/admin/keuangan');
        $responseKeuangan->assertRedirect('/login');

        $responsePengaduan = $this->get('/admin/pengaduan');
        $responsePengaduan->assertRedirect('/login');
    }

    public function test_authenticated_admin_can_access_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/admin/dashboard');

        $response->assertStatus(200);
    }
}
