<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    use Queueable;

    public string $token;

    /**
     * Create a new notification instance.
     */
    public function __construct(string $token)
    {
        $this->token = $token;
    }

    /**
     * Get the notification's delivery channels.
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
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject('Permintaan Atur Ulang Kata Sandi - SI MALEO')
            ->greeting('Halo, ' . ($notifiable->name ?? 'Pengguna') . '!')
            ->line('Kami menerima permintaan untuk mengatur ulang (*reset*) kata sandi akun **SI MALEO** (Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional) SMK Negeri 1 Gorontalo yang terhubung dengan email: **' . $notifiable->getEmailForPasswordReset() . '**.')
            ->line('Untuk membuat kata sandi baru dan memulihkan akses ke akun Anda, silakan klik tombol di bawah ini:')
            ->action('Atur Ulang Kata Sandi Sekarang', $url)
            ->line('⏱️ **Batas Waktu Validitas:** Demi alasan keamanan, tautan atur ulang kata sandi ini hanya berlaku selama **60 menit** sejak email ini dikirimkan.')
            ->line('🔒 **Informasi Keamanan:** Jika Anda **tidak pernah meminta** pengaturan ulang kata sandi ini, abaikan email ini dengan aman. Kata sandi akun Anda tidak akan berubah dan tidak ada pihak yang dapat mengakses akun Anda.')
            ->line('Bila Anda membutuhkan bantuan atau kendala teknis, silakan hubungi Tim Sarpras / Administrator SI MALEO SMK Negeri 1 Gorontalo.')
            ->salutation("Salam hangat,\nTim Pengelola SI MALEO\nSMK Negeri 1 Gorontalo");
    }
}
