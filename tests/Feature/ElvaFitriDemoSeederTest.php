<?php

namespace Tests\Feature;

use App\Models\TugasAkhir;
use App\Models\User;
use Database\Seeders\ElvaFitriDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ElvaFitriDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_elva_fitri_is_added_as_an_idempotent_demo_student(): void
    {
        User::factory()->count(3)->create(['role' => 'dosen']);

        $this->seed(ElvaFitriDemoSeeder::class);
        $this->seed(ElvaFitriDemoSeeder::class);

        $student = User::where('email', 'elva@example.com')->firstOrFail();

        $this->assertSame('Elva Fitri', $student->name);
        $this->assertSame('2417020004', $student->nim);
        $this->assertSame('mahasiswa', $student->role);
        $this->assertTrue(Hash::check('mhs123', $student->password));
        $this->assertSame(1, User::where('email', 'elva@example.com')->count());

        $task = TugasAkhir::where('user_id', $student->id)->firstOrFail();
        $this->assertSame('Menunggu', $task->status);
        $this->assertSame(1, TugasAkhir::where('user_id', $student->id)->count());
    }
}
