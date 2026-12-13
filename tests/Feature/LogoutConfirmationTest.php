<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_role_layout_requires_confirmation_before_logging_out(): void
    {
        foreach ([
            ['mahasiswa', 'dashboard'],
            ['dosen', 'dosen.dashboard'],
            ['prodi', 'prodi.dashboard'],
            ['tu', 'tu.dashboard'],
        ] as [$role, $route]) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route($route))
                ->assertOk()
                ->assertSee('id="btnLogout"', false)
                ->assertSee('id="modalLogout"', false)
                ->assertSee('Keluar dari SIMTA?')
                ->assertSee('id="btnBatalLogout"', false)
                ->assertSee('Ya, Logout');
        }
    }
}
