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
            'name' => 'Bambang Irawan',
            'jabatan' => 'Ketua RT',
            'email' => 'ketua@rt.local',
            'rt' => '14',
            'created_by' => null,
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
            ->where('currentRt', '14')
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
            'created_by' => $this->admin->id,
            'rt' => '14',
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
            'created_by' => $this->admin->id,
            'rt' => '14',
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

    public function test_admin_can_delete_other_pengurus_in_own_rt(): void
    {
        $target = User::factory()->create([
            'email' => 'staf@rt.local',
            'created_by' => $this->admin->id,
            'rt' => '14',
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
        $this->assertEquals($this->admin->id, $user->created_by);
        $this->assertTrue($user->hasPermission('iuran'));
        $this->assertFalse($user->hasPermission('penduduk'));
    }

    public function test_super_admin_is_never_shown_in_pengurus_list(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'name' => 'Super Admin Boss',
            'email' => 'super@root.local',
        ]);

        $staff = User::factory()->create([
            'name' => 'Staff RT 14',
            'email' => 'staff14@rt.local',
            'created_by' => $this->admin->id,
            'rt' => '14',
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/pengurus');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Pengurus/Index')
            ->has('pengurus', 2) // only $this->admin and $staff
            ->where('pengurus.0.email', fn ($email) => $email !== $superAdmin->email)
            ->where('pengurus.1.email', fn ($email) => $email !== $superAdmin->email)
        );
    }

    public function test_pengurus_list_only_shows_members_of_own_rt(): void
    {
        // Staff of RT 14
        $staff14 = User::factory()->create([
            'name' => 'Staff 14',
            'email' => 'staff14@test.local',
            'created_by' => $this->admin->id,
            'rt' => '14',
        ]);

        // Ketua RT 15 & Staff RT 15
        $ketua15 = User::factory()->create([
            'name' => 'Ketua RT 15',
            'jabatan' => 'Ketua RT',
            'email' => 'ketua15@test.local',
            'rt' => '15',
            'created_by' => null,
        ]);

        $staff15 = User::factory()->create([
            'name' => 'Staff RT 15',
            'email' => 'staff15@test.local',
            'created_by' => $ketua15->id,
            'rt' => '15',
        ]);

        // RT 14 admin should only see RT 14 members ($this->admin and $staff14)
        $response = $this->actingAs($this->admin)->get('/admin/pengurus');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Pengurus/Index')
            ->has('pengurus', 2)
            ->where('pengurus.0.id', fn ($id) => in_array($id, [$this->admin->id, $staff14->id]))
            ->where('pengurus.1.id', fn ($id) => in_array($id, [$this->admin->id, $staff14->id]))
        );

        // RT 15 admin should only see RT 15 members ($ketua15 and $staff15)
        $response15 = $this->actingAs($ketua15)->get('/admin/pengurus');
        $response15->assertStatus(200);
        $response15->assertInertia(fn ($page) => $page
            ->component('Admin/Pengurus/Index')
            ->has('pengurus', 2)
            ->where('pengurus.0.id', fn ($id) => in_array($id, [$ketua15->id, $staff15->id]))
            ->where('pengurus.1.id', fn ($id) => in_array($id, [$ketua15->id, $staff15->id]))
        );
    }

    public function test_admin_cannot_update_or_delete_pengurus_from_another_rt(): void
    {
        $ketua15 = User::factory()->create([
            'jabatan' => 'Ketua RT',
            'email' => 'ketua15@test.local',
            'rt' => '15',
        ]);

        $staff15 = User::factory()->create([
            'name' => 'Staff RT 15',
            'email' => 'staff15@test.local',
            'created_by' => $ketua15->id,
            'rt' => '15',
        ]);

        // RT 14 admin tries to update RT 15 staff -> 403
        $responseUpdate = $this->actingAs($this->admin)->put("/admin/pengurus/{$staff15->id}", [
            'name' => 'Hacker Name',
            'jabatan' => 'Sekretaris',
            'email' => 'staff15@test.local',
        ]);
        $responseUpdate->assertStatus(403);

        // RT 14 admin tries to delete RT 15 staff -> 403
        $responseDelete = $this->actingAs($this->admin)->delete("/admin/pengurus/{$staff15->id}");
        $responseDelete->assertStatus(403);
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

    public function test_admin_can_update_pengurus_keeping_same_email(): void
    {
        $staf = User::factory()->create([
            'name' => 'Odah Sekretaris',
            'jabatan' => 'Sekretaris',
            'email' => 'odah@rt.local',
            'created_by' => $this->admin->id,
            'rt' => '14',
            'rt_id' => $this->admin->rt_id,
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/pengurus/{$staf->id}", [
            'name' => 'Odah Sekretaris Updated',
            'jabatan' => 'Sekretaris',
            'email' => 'odah@rt.local', // SAME EMAIL
            'no_hp' => '08123456789',
            'password' => '',
            'password_confirmation' => '',
            'permissions' => ['penduduk'],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertEquals('Odah Sekretaris Updated', $staf->fresh()->name);
    }

    public function test_admin_can_update_seeded_user_with_null_created_by(): void
    {
        $siti = User::factory()->create([
            'name' => 'Siti Bendahara',
            'jabatan' => 'Bendahara RT',
            'email' => 'siti@rt.local',
            'rt' => '14',
            'rt_id' => $this->admin->rt_id,
            'created_by' => null,
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/pengurus/{$siti->id}", [
            'name' => 'Siti Bendahara Updated',
            'jabatan' => 'Bendahara RT',
            'email' => 'siti@rt.local',
            'no_hp' => '08123456789',
            'password' => '',
            'password_confirmation' => '',
            'permissions' => ['iuran', 'keuangan'],
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertEquals('Siti Bendahara Updated', $siti->fresh()->name);
    }
}
