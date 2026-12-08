<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

class VerifyEmailNotification extends VerifyEmail
{
    /**
     * Build the branded mail representation of the email verification link.
     */
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Verifikasi Alamat Email - Aurora Baby Spa')
            ->view('emails.verify-email', [
                'name' => $notifiable->name ?? 'Pengguna',
                'verificationUrl' => $this->verificationUrl($notifiable),
            ]);
    }
}

