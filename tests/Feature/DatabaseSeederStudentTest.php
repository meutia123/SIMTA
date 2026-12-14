<?php

namespace Tests\Feature;

use App\Models\TugasAkhir;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSeederStudentTest extends TestCase
{
    use RefreshDatabase;

    public function test_elva_fitri_is_seeded_with_the_other_demo_students(): void
    {
        $seeder = new \Database\Seeders\DatabaseSeeder();
        $seeder->run();
        $seeder->run();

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
