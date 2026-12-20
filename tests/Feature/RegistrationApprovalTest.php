<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RegistrationApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_verification_email_and_tu_approval_activates_account(): void
    {
        Http::fake();
        Notification::fake();

        $this->post(route('register'), [
            'name' => 'Mahasiswa Baru',
            'nim' => '2417020001',
            'email' => 'baru@example.test',
            'password' => 'Strong-Pass-890!',
            'password_confirmation' => 'Strong-Pass-890!',
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertSame('pending', $user->account_status);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification, array $channels) use ($user): bool {
            $mail = $notification->toMail($user);

            return in_array('mail', $channels, true)
                && $mail->actionUrl !== null;
        });

        $this->post(route('login'), [
            'login' => $user->email,
            'password' => 'Strong-Pass-890!',
        ])->assertRedirect(route('verification.notice'));

        $tu = User::factory()->create(['role' => 'tu']);
        $this->actingAs($tu)
            ->get(route('tu.dashboard'))
            ->assertOk()
            ->assertSee('Persetujuan Akun Mahasiswa')
            ->assertSee('1 menunggu');

        $this->get(route('tu.akun-pendaftar'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('Belum diverifikasi');

        $this->patch(route('tu.akun-pendaftar.approve', $user))
            ->assertUnprocessable();
        $this->assertSame('pending', $user->fresh()->account_status);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Kirim Ulang Tautan Verifikasi');

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]
        );
        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('account.status'));
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->get(route('dashboard'))->assertRedirect(route('account.status'));

        $this->actingAs($tu)
            ->patch(route('tu.akun-pendaftar.approve', $user))
            ->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'account_status' => 'approved',
            'account_approved_by' => $tu->id,
        ]);

        $user->refresh();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_tu_can_reject_a_registration_and_pending_account_cannot_use_system_features(): void
    {
        $tu = User::factory()->create(['role' => 'tu']);
        $user = User::factory()->create([
            'role' => 'mahasiswa',
            'account_status' => 'pending',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($tu)->patch(route('tu.akun-pendaftar.reject', $user), [
                'alasan' => 'Data NIM tidak sesuai.',
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'account_status' => 'rejected',
            'account_rejection_reason' => 'Data NIM tidak sesuai.',
        ]);

        $user->refresh();
        $this->actingAs($user)
            ->get(route('tugas-akhir'))
            ->assertRedirect(route('account.status'));

        $this->get(route('account.status'))
            ->assertOk()
            ->assertSee('Data NIM tidak sesuai.');
    }
}
