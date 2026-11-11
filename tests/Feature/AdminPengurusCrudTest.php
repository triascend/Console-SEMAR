<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPengurusCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'name' => 'Ketua RT',
            'jabatan' => 'Ketua RT',
            'email' => 'ketua@rt.local',
        ]);
    }

    public function test_admin_can_view_pengurus_list(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/pengurus');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Pengurus/Index')
            ->has('pengurus')
            ->has('availablePermissions')
            ->has('isSuperAdmin')
            ->where('isSuperAdmin', false)
        );
    }

    public function test_admin_can_create_new_pengurus(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/pengurus', [
            'name' => 'Siti Rahma',
            'jabatan' => 'Bendahara RT',
            'email' => 'bendahara@rt.local',
            'no_hp' => '081299991111',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', [
            'name' => 'Siti Rahma',
            'email' => 'bendahara@rt.local',
            'jabatan' => 'Bendahara RT',
        ]);

        $created = User::where('email', 'bendahara@rt.local')->first();
        $this->assertTrue(Hash::check('secret123', $created->password));
    }

    public function test_admin_can_update_pengurus_without_changing_password(): void
    {
        $target = User::factory()->create([
            'name' => 'Pak Joko',
            'jabatan' => 'Sekretaris',
            'email' => 'sekretaris@rt.local',
            'password' => Hash::make('oldpassword'),
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/pengurus/{$target->id}", [
            'name' => 'Pak Joko Widodo',
            'jabatan' => 'Sekretaris RT',
            'email' => 'sekretaris_baru@rt.local',
            'no_hp' => '081288882222',
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertRedirect();
        $target->refresh();
        $this->assertEquals('Pak Joko Widodo', $target->name);
        $this->assertEquals('sekretaris_baru@rt.local', $target->email);
        $this->assertTrue(Hash::check('oldpassword', $target->password));
    }

    public function test_admin_can_delete_other_pengurus(): void
    {
        $target = User::factory()->create([
            'email' => 'staf@rt.local',
        ]);

        $response = $this->actingAs($this->admin)->delete("/admin/pengurus/{$target->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $response = $this->actingAs($this->admin)->delete("/admin/pengurus/{$this->admin->id}");

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_can_create_pengurus_with_custom_permissions(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/pengurus', [
            'name' => 'Ahmad Bendahara',
            'jabatan' => 'Bendahara RT',
            'email' => 'ahmad_bendahara@rt.local',
            'no_hp' => '081299993333',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'permissions' => ['iuran', 'keuangan'],
        ]);

        $response->assertRedirect();
        $user = User::where('email', 'ahmad_bendahara@rt.local')->firstOrFail();
        $this->assertEquals(['iuran', 'keuangan'], $user->permissions);
        $this->assertTrue($user->hasPermission('iuran'));
        $this->assertFalse($user->hasPermission('penduduk'));
    }

    public function test_admin_cannot_delete_super_admin(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email' => 'super@root.local',
        ]);

        $response = $this->actingAs($this->admin)->delete("/admin/pengurus/{$superAdmin->id}");

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);
    }

    public function test_super_admin_views_pengurus_list_with_super_admin_flag(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email' => 'owner@platform.local',
        ]);

        $response = $this->actingAs($superAdmin)->get('/admin/pengurus');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Pengurus/Index')
            ->where('isSuperAdmin', true)
        );
    }
}
