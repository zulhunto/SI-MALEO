<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NotifikasiSistem extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $judul,
        public string $pesan,
        public ?string $url = null
    ) {}

    /**
     * Kanal pengiriman notifikasi.
     * Hanya 'mail' karena penyimpanan ke lonceng sudah ditangani tabel notifikasi.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Representasi email dari notifikasi.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->judul . ' - SI MALEO')
            ->greeting('Halo, ' . ($notifiable->name ?? 'Pengguna') . '!')
            ->line('Anda menerima pemberitahuan resmi terkait aktivitas akun Anda pada sistem **SI MALEO** (Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional) SMK Negeri 1 Gorontalo:')
            ->line('**' . $this->judul . '**')
            ->line($this->pesan);

        if ($this->url) {
            $targetUrl = (str_starts_with($this->url, 'http://') || str_starts_with($this->url, 'https://'))
                ? $this->url
                : url($this->url);

            $mail->action('Lihat Rincian di SI MALEO', $targetUrl);
        }

        $mail->line('Pemberitahuan ini dikirimkan secara otomatis oleh sistem. Anda dapat memantau seluruh status aktivitas dan riwayat sarana prasarana secara langsung melalui dashboard akun Anda.');
        $mail->salutation("Salam hangat,\nTim Pengelola SI MALEO\nSMK Negeri 1 Gorontalo");

        return $mail;
    }

    /**
     * Representasi array dari notifikasi (opsional/cadangan).
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'url'   => $this->url,
        ];
    }
}
