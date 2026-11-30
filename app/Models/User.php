<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'google_id', 'password', 'otp_code', 'otp_expires_at', 'role', 'tipe_user_id', 'program_keahlian_id', 'mapel', 'no_hp', 'foto', 'is_active', 'email_verified_at', 'peringatan_peminjaman', 'suspend_until'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The table associated with the model.
     */
    protected $table = 'user';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'otp_expires_at'    => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    /**
     * Send email verification: OTP for Google accounts, standard signed link for manual accounts.
     */
    public function sendEmailVerificationNotification(): void
    {
        if ($this->google_id) {
            \App\Services\OtpService::generateAndSendOtp($this);
        } else {
            $this->notify(new \Illuminate\Auth\Notifications\VerifyEmail);
        }
    }

    /**
     * Send password reset notification with Indonesian template.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    /**
     * Tipe User (untuk role guru/operator).
     */
    public function tipeUser(): BelongsTo
    {
        return $this->belongsTo(TipeUser::class, 'tipe_user_id');
    }

    public function canAccessMenu(string $key): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->tipeUser) {
            return $this->tipeUser->hasPermission($key);
        }

        if ($this->isOperator()) {
            // Jika belum di-assign tipe operator spesifik, izinkan akses default
            return true;
        }

        return false;
    }

    /**
     * Program Keahlian yang diampu user (untuk role kaprog/guru).
     */
    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class, 'program_keahlian_id');
    }

    public function rkaSubmissions(): HasMany
    {
        return $this->hasMany(RkaSubmission::class, 'user_id');
    }

    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id')->latest();
    }

    public function isKaprog(): bool
    {
        return $this->role === 'kaprog';
    }

    public function isKoordinatorMapel(): bool
    {
        return ($this->role === 'koordinator_mapel')
            || ($this->role === 'guru' && $this->tipeUser && $this->tipeUser->nama_tipe === 'Koordinator Mapel')
            || ($this->role === 'guru' && !empty($this->mapel));
    }

    /**
     * Cek apakah TipeUser yang melekat merupakan tugas tambahan Waka bidang lainnya.
     */
    private function hasWakaTipe(): bool
    {
        if (!$this->tipeUser) {
            return false;
        }
        $nama = strtolower($this->tipeUser->nama_tipe);
        return str_contains($nama, 'waka') || str_contains($nama, 'wakil');
    }

    public function isWaka(): bool
    {
        return $this->role === 'waka' || $this->hasWakaTipe();
    }

    /**
     * Dapatkan nama unit / bidang tugas user untuk keperluan pengajuan & review RKA
     */
    public function getUnitName(): string
    {
        // 1. Role Waka Utama (Waka Sarpras)
        if ($this->role === 'waka') {
            return $this->tipeUser?->nama_tipe ?? 'Waka Sarpras';
        }

        // 2. Guru dengan tugas tambahan Waka Bidang Lainnya (misal: Waka Kurikulum, Waka Hubin, Waka Kesiswaan, Wakil Kepala Sekolah Bidang Lainnya)
        if ($this->hasWakaTipe()) {
            return $this->tipeUser->nama_tipe;
        }

        // 3. Kaprog (Kepala Program Keahlian)
        if ($this->isKaprog()) {
            return $this->programKeahlian?->nama_program_keahlian ?? 'Program Keahlian';
        }

        // 4. Koordinator Mapel (apabila memiliki field mapel terisi)
        if (!empty($this->mapel)) {
            $mapel = trim($this->mapel);
            if (str_starts_with($mapel, 'Koord') || str_starts_with($mapel, 'Koordinator')) {
                return $mapel;
            }
            return 'Koord. Mapel ' . $mapel;
        }

        // 5. Jika memiliki tipe_user lain (misal Koordinator Mapel tanpa mapel spesifik)
        if ($this->tipeUser) {
            return $this->tipeUser->nama_tipe;
        }

        if ($this->role === 'koordinator_mapel') {
            return 'Koordinator Mapel';
        }

        return 'Guru';
    }


    public function isKepsek(): bool
    {
        return $this->role === 'kepsek';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['admin', 'sarpras']);
    }

    public function isOperator(): bool
    {
        return $this->role === 'operator';
    }
}