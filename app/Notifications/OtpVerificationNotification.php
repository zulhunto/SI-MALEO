<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OtpVerificationNotification extends Notification
{
    use Queueable;

    public $otp;

    /**
     * Create a new notification instance.
     */
    public function __construct($otp)
    {
        $this->otp = $otp;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode Verifikasi Email - SI MALEO')
            ->greeting('Halo, ' . ($notifiable->name ?? 'Pengguna') . '!')
            ->line('Terima kasih telah menggunakan **SI MALEO** (Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional) SMK Negeri 1 Gorontalo.')
            ->line('Berikut adalah kode One-Time Password (OTP) untuk memverifikasi alamat email akun Anda:')
            ->line(new \Illuminate\Support\HtmlString('<div style="text-align: center; margin: 20px 0;"><div style="font-family: Consolas, monospace, sans-serif; font-size: 32px; font-weight: 800; letter-spacing: 8px; color: #499a13; background: #f3fbee; border: 2px dashed #499a13; border-radius: 12px; padding: 14px 28px; display: inline-block;">' . $this->otp . '</div></div>'))
            ->line('⏱️ **Batas Waktu:** Kode verifikasi ini bersifat rahasia dan hanya berlaku selama **10 menit**.')
            ->line('🔒 **Peringatan Keamanan:** Jangan pernah membagikan kode OTP ini kepada siapa pun, termasuk pihak yang mengatasnamakan sekolah atau administrator sistem.')
            ->line('Jika Anda tidak merasa mendaftar atau meminta kode ini, silakan abaikan pesan ini dengan aman.')
            ->salutation("Salam hangat,\nTim Pengelola SI MALEO\nSMK Negeri 1 Gorontalo");
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
