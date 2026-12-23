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

        Notification::assertSentTo($user, PasswordResetOtp::class);

        // Get the sent OTP notification
        $sent = Notification::sent($user, PasswordResetOtp::class);
        $this->assertNotEmpty($sent);

        $otp = null;
        foreach ($sent as $notification) {
            $mail = $notification->toMail($user);
            foreach ($mail->introLines as $line) {
                if (preg_match('/^\d{6}$/', trim($line))) {
                    $otp = trim($line);
                    break 2;
                }
            }
        }
        $this->assertNotNull($otp, 'OTP should be found in notification');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);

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

        Notification::assertSentTo($user, PasswordResetOtp::class);

        // Get the sent OTP notification
        $sent = Notification::sent($user, PasswordResetOtp::class);
        $this->assertNotEmpty($sent);

        $otp = null;
        foreach ($sent as $notification) {
            $mail = $notification->toMail($user);
            foreach ($mail->introLines as $line) {
                if (preg_match('/^\d{6}$/', trim($line))) {
                    $otp = trim($line);
                    break 2;
                }
            }
        }
        $this->assertNotNull($otp, 'OTP should be found in notification');

        $this->travel(6)->minutes(); // OTP expires in 5 minutes

        $this->post(route('verify-otp.submit'), ['otp' => $otp])
            ->assertSessionHasErrors('otp');
    }
}