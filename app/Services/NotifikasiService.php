<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\User;
use App\Notifications\NotifikasiSistem;
use Throwable;

class NotifikasiService
{
    /**
     * Kirim notifikasi ke satu pengguna (simpan di database + kirim email).
     */
    public static function kirim(
        User|int $user,
        string $judul,
        string $pesan,
        ?string $link = null,
        string $tipe = 'info',
        bool $kirimEmail = true
    ): ?Notifikasi {
        $userModel = $user instanceof User ? $user : User::find($user);

        if (!$userModel) {
            return null;
        }

        // 1. Simpan ke database untuk dropdown lonceng
        $notifikasi = Notifikasi::create([
            'user_id' => $userModel->id,
            'judul'   => $judul,
            'pesan'   => $pesan,
            'link'    => $link,
            'dibaca'  => false,
            'tipe'    => $tipe,
        ]);

        // 2. Kirim notifikasi via email jika diminta dan user memiliki email publik yang valid
        if ($kirimEmail && self::canSendMailFast() && self::isEmailKirimable($userModel->email)) {
            try {
                $userModel->notify(new NotifikasiSistem($judul, $pesan, $link));
            } catch (Throwable $e) {
                // Kegagalan SMTP tidak merusak flow aplikasi, dicatat ke log
                report($e);
            }
        }

        return $notifikasi;
    }

    /**
     * Kirim notifikasi ke banyak pengguna sekaligus (batch insert ke database + kirim email per penerima).
     *
     * @param array<int> $userIds
     */
    public static function kirimMassal(
        array $userIds,
        string $judul,
        string $pesan,
        ?string $link = null,
        string $tipe = 'info',
        bool $kirimEmail = true
    ): void {
        if (empty($userIds)) {
            return;
        }

        // 1. Simpan massal ke tabel notifikasi untuk lonceng aplikasi
        $now = now();
        $records = array_map(fn($uid) => [
            'user_id'    => $uid,
            'judul'      => $judul,
            'pesan'      => $pesan,
            'link'       => $link,
            'dibaca'     => false,
            'tipe'       => $tipe,
            'created_at' => $now,
            'updated_at' => $now,
        ], $userIds);

        Notifikasi::insert($records);

        // 2. Kirim notifikasi via email dengan try-catch per penerima (hanya jika koneksi mail tersedia)
        if ($kirimEmail && self::canSendMailFast()) {
            $users = User::whereIn('id', $userIds)->get();

            foreach ($users as $user) {
                if (!self::isEmailKirimable($user->email)) {
                    continue;
                }

                try {
                    $user->notify(new NotifikasiSistem($judul, $pesan, $link));
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
    }

    /**
     * Cek apakah alamat email valid dan bukan domain dummy/lokal
     * yang menyebabkan SMTP timeout/freeze.
     */
    private static function isEmailKirimable(?string $email): bool
    {
        if (empty($email)) {
            return false;
        }

        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        foreach (['.local', '.test', '.example', '.invalid', '.localhost'] as $invalidSuffix) {
            if (str_ends_with($email, $invalidSuffix)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Pengecekan cepat apakah host SMTP dapat dijangkau sebelum eksekusi
     * untuk mencegah timeout/freeze pada request pengguna.
     */
    private static function canSendMailFast(): bool
    {
        static $canSend = null;
        if ($canSend !== null) {
            return $canSend;
        }

        // Jika mode lokal dan queue masih sync, jangan pernah block request thread pengguna
        if (app()->isLocal() && config('queue.default') === 'sync' && !env('MAIL_ENABLE_SYNC_IN_LOCAL', false)) {
            return $canSend = false;
        }

        // Driver log atau array selalu aman dan instan
        if (config('mail.default') !== 'smtp') {
            return $canSend = true;
        }

        $host = config('mail.mailers.smtp.host', 'smtp.gmail.com');
        $port = (int) config('mail.mailers.smtp.port', 587);

        try {
            $ip = @gethostbyname($host);
            if ($ip === $host) {
                return $canSend = false;
            }
            $fp = @fsockopen($ip, $port, $errno, $errstr, 0.3);
            if ($fp) {
                fclose($fp);
                return $canSend = true;
            }
        } catch (\Throwable) {
            // Abaikan kesalahan koneksi
        }

        return $canSend = false;
    }
}
