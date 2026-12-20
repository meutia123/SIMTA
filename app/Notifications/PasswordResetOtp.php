<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetOtp extends Notification
{
    use Queueable;

    public function __construct(private readonly string $otp)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode OTP Reset Password SIMTA')
            ->greeting('Halo, '.$notifiable->name)
            ->line('Gunakan kode berikut untuk memverifikasi permintaan reset password Anda:')
            ->line($this->otp)
            ->line('Kode ini berlaku selama 10 menit. Jika Anda tidak meminta reset password, abaikan email ini.');
    }
}
