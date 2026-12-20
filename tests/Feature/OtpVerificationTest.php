<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordResetOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OtpVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_reset_otp_is_emailed_and_successfully_verifies(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'otp@example.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('verify-otp'));

        $otp = session('otp_debug');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $otp);
        Notification::assertSentTo($user, PasswordResetOtp::class, function (PasswordResetOtp $notification, array $channels) use ($user, $otp): bool {
            return in_array('mail', $channels, true)
                && in_array($otp, $notification->toMail($user)->introLines, true);
        });
        $wrongOtp = $otp === '000000' ? '000001' : '000000';

        $this->post(route('verify-otp.submit'), ['otp' => $wrongOtp])
            ->assertSessionHasErrors('otp');

        $this->post(route('verify-otp.submit'), ['otp' => $otp])
            ->assertRedirect(route('new-password'));

        $this->post(route('new-password.update'), [
            'password' => 'Otp-Pass-456!',
            'password_confirmation' => 'Otp-Pass-456!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('Otp-Pass-456!', $user->fresh()->password));
    }

    public function test_expired_otp_cannot_verify(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'expired-otp@example.test']);
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('verify-otp'));

        $otp = session('otp_debug');
        $this->travel(11)->minutes();

        $this->post(route('verify-otp.submit'), ['otp' => $otp])
            ->assertSessionHasErrors('otp');
    }
}
