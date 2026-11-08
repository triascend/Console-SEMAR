<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserSchemaUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_have_jabatan_and_no_hp(): void
    {
        $user = User::factory()->create([
            'name' => 'Pak Budi',
            'email' => 'bendahara@rt.local',
            'jabatan' => 'Bendahara RT',
            'no_hp' => '081234567890',
        ]);

        $this->assertDatabaseHas('users', [
            'email' => 'bendahara@rt.local',
            'jabatan' => 'Bendahara RT',
            'no_hp' => '081234567890',
        ]);
        $this->assertEquals('Bendahara RT', $user->jabatan);
        $this->assertEquals('081234567890', $user->no_hp);
    }
}
